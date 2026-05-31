<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the protected MP3 download endpoint.
 *
 * URL pattern: /soundpass-download/{64-char-hex-token}/
 * Registered in SoundPass_Activator::activate() via add_rewrite_rule().
 *
 * The token is a single-use transient created by
 * SoundPass_Licenses::generate_download_token(). It carries:
 *   - license_id  → verify the purchase
 *   - file_url    → real path/URL of the MP3 (never exposed to the browser)
 *   - hmac        → HMAC-SHA256 over file_url + license_id
 *   - expires     → Unix timestamp (1-hour window)
 *
 * The real file URL is NEVER sent to the client.
 */
class SoundPass_Download {

	public function handle_secure_download(): void {
		$token = get_query_var( 'sp_download_token', '' );

		if ( ! $token ) {
			return; // Not our request — let WordPress continue normally
		}

		// ── 1. Validate token format ───────────────────────────────────────
		if ( ! preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
			wp_die( esc_html__( 'Enlace de descarga inválido.', 'soundpass-pro-max' ), 403 );
		}

		// ── 2. Verify token & HMAC (single-use: token is consumed here) ────
		$payload = SoundPass_Licenses::verify_download_token( $token );

		if ( ! $payload ) {
			wp_die(
				esc_html__( 'El enlace de descarga ha expirado o ya fue utilizado. Vuelve a tu biblioteca para generar uno nuevo.', 'soundpass-pro-max' ),
				esc_html__( 'Acceso denegado', 'soundpass-pro-max' ),
				[ 'response' => 403 ]
			);
		}

		// ── 3. Verify the license still belongs to the current user ────────
		$license = SoundPass_Licenses::get_by_key(
			// get_by_key expects the license_key; we stored license_id instead,
			// so look up directly by ID
			$this->get_license_key_by_id( (int) $payload['license_id'] )
		);

		if ( ! $license || ! SoundPass_Licenses::is_valid( $license ) ) {
			wp_die(
				esc_html__( 'Licencia no válida o expirada.', 'soundpass-pro-max' ),
				esc_html__( 'Acceso denegado', 'soundpass-pro-max' ),
				[ 'response' => 403 ]
			);
		}

		// Logged-in check: download licenses always require authentication
		if ( ! is_user_logged_in() || (int) $license->user_id !== get_current_user_id() ) {
			wp_die(
				esc_html__( 'Debes iniciar sesión con la cuenta propietaria de la licencia.', 'soundpass-pro-max' ),
				esc_html__( 'Acceso denegado', 'soundpass-pro-max' ),
				[ 'response' => 403 ]
			);
		}

		// ── 4. Resolve the audio URL via storage-mode-aware helper ───────────
		$product_id = (int) get_post_meta( (int) $license->track_id, '_sp_woo_product_id', true );
		$audio_url  = $product_id
			? SoundPass_Licenses::get_audio_url( $product_id )
			: $payload['file_url']; // fallback: URL stored at token-creation time

		if ( ! $audio_url ) {
			wp_die(
				esc_html__( 'Archivo no encontrado.', 'soundpass-pro-max' ),
				esc_html__( 'Error', 'soundpass-pro-max' ),
				[ 'response' => 404 ]
			);
		}

		$mode     = get_option( 'sp_storage_mode', 'local' );
		$filename = sanitize_file_name( get_the_title( (int) $license->track_id ) ) . '.mp3';

		// ── 5. Serve the file ──────────────────────────────────────────────
		if ( $mode === 'cdn' ) {
			// CDN mode: redirect the browser directly to the CDN URL.
			// The real URL is sent here intentionally — CDN assets are public
			// by design; security is enforced by the license + token check above.
			header( 'X-Robots-Tag: noindex, nofollow' );
			wp_redirect( $audio_url );
			exit;
		}

		// Local mode: serve file without exposing the real URL
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Content-Type: audio/mpeg' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate' );
		header( 'Pragma: no-cache' );

		$file_path = $this->url_to_path( $audio_url );

		if ( $file_path && file_exists( $file_path ) ) {
			// Nginx X-Accel-Redirect (offload to web server)
			if ( $this->is_nginx() ) {
				$internal = $this->path_to_nginx_internal( $file_path );
				if ( $internal ) {
					header( 'X-Accel-Redirect: ' . $internal );
					header( 'Content-Length: ' . filesize( $file_path ) );
					exit;
				}
			}
			// Apache / fallback: PHP readfile
			header( 'Content-Length: ' . filesize( $file_path ) );
			$this->clean_output_buffers();
			readfile( $file_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			exit;
		}

		// Remote local-mode URL (uncommon) — proxy without revealing the URL
		$this->proxy_remote_file( $audio_url, $filename );
	}

	// ── Helpers ───────────────────────────────────────────────────────────────

	private function get_license_key_by_id( int $id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare(
			"SELECT license_key FROM {$wpdb->prefix}sp_licenses WHERE id = %d",
			$id
		) );
	}

	private function url_to_path( string $url ): string {
		$upload_dir  = wp_upload_dir();
		$upload_url  = trailingslashit( $upload_dir['baseurl'] );
		$upload_path = trailingslashit( $upload_dir['basedir'] );

		if ( str_starts_with( $url, $upload_url ) ) {
			return $upload_path . ltrim( substr( $url, strlen( $upload_url ) ), '/' );
		}

		// Try ABSPATH-based paths
		$site_url = trailingslashit( site_url() );
		if ( str_starts_with( $url, $site_url ) ) {
			return ABSPATH . ltrim( substr( $url, strlen( $site_url ) ), '/' );
		}

		return '';
	}

	private function path_to_nginx_internal( string $path ): string {
		// Nginx internal alias must be configured separately in server block.
		// Assumes /sp-protected/ maps to the uploads folder.
		$upload_dir  = wp_upload_dir();
		$upload_base = trailingslashit( $upload_dir['basedir'] );

		if ( str_starts_with( $path, $upload_base ) ) {
			return '/sp-protected/' . ltrim( substr( $path, strlen( $upload_base ) ), '/' );
		}

		return '';
	}

	private function is_nginx(): bool {
		return isset( $_SERVER['SERVER_SOFTWARE'] ) &&
			stripos( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ), 'nginx' ) !== false;
	}

	private function proxy_remote_file( string $url, string $filename ): void {
		$response = wp_remote_get( $url, [
			'timeout'   => 30,
			'stream'    => true,
			'filename'  => get_temp_dir() . $filename,
		] );

		if ( is_wp_error( $response ) ) {
			wp_die( esc_html__( 'No se pudo descargar el archivo.', 'soundpass-pro-max' ), 500 );
		}

		$tmp = $response['filename'] ?? '';
		if ( $tmp && file_exists( $tmp ) ) {
			header( 'Content-Length: ' . filesize( $tmp ) );
			$this->clean_output_buffers();
			readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			unlink( $tmp );   // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		exit;
	}

	private function clean_output_buffers(): void {
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
	}
}
