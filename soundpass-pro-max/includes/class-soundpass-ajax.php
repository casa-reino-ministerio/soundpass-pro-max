<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Ajax {

	// ── Cart ─────────────────────────────────────────────────────────────────

	public function add_to_cart(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'WooCommerce no está activo.', 'soundpass-pro-max' ) ] );
		}

		$product_id = absint( $_POST['product_id'] ?? 0 );
		if ( ! $product_id ) {
			wp_send_json_error( [ 'message' => __( 'Producto inválido.', 'soundpass-pro-max' ) ] );
		}

		$cart_item_data = [
			'sp_track_id' => absint( $_POST['track_id'] ?? 0 ),
		];

		$added = WC()->cart->add_to_cart( $product_id, 1, 0, [], $cart_item_data );

		if ( $added ) {
			WC()->cart->calculate_totals();
			wp_send_json_success( $this->cart_payload() );
		} else {
			wp_send_json_error( [ 'message' => __( 'No se pudo añadir al carrito.', 'soundpass-pro-max' ) ] );
		}
	}

	public function remove_from_cart(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );

		$key = sanitize_text_field( wp_unslash( $_POST['cart_key'] ?? '' ) );
		if ( ! $key ) {
			wp_send_json_error( [ 'message' => 'Clave inválida.' ] );
		}

		WC()->cart->remove_cart_item( $key );
		WC()->cart->calculate_totals();

		wp_send_json_success( $this->cart_payload() );
	}

	public function get_cart(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );
		wp_send_json_success( $this->cart_payload() );
	}

	private function cart_payload(): array {
		if ( ! class_exists( 'WooCommerce' ) ) return [];

		$cart  = WC()->cart;
		$items = [];

		foreach ( $cart->get_cart() as $key => $item ) {
			$product      = $item['data'];
			$license_type = $product->get_meta( '_sp_license_type' );
			$track_id     = (int) $product->get_meta( '_sp_track_id' );

			$items[] = [
				'cart_key'     => $key,
				'product_id'   => $item['product_id'],
				'track_id'     => $track_id,
				'name'         => $product->get_name(),
				'license_type' => $license_type,
				'price'        => wc_price( $product->get_price() ),
				'thumbnail'    => get_the_post_thumbnail_url( $track_id ?: $item['product_id'], 'thumbnail' ) ?: '',
			];
		}

		return [
			'items'      => $items,
			'count'      => $cart->get_cart_contents_count(),
			'total'      => $cart->get_cart_total(),
			'total_raw'  => $cart->get_cart_contents_total(),
			'checkout'   => wc_get_checkout_url(),
		];
	}

	// ── Streaming ─────────────────────────────────────────────────────────────

	public function stream_track(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );

		$track_id = absint( $_POST['track_id'] ?? 0 );
		$user_id  = get_current_user_id();

		if ( ! $track_id ) {
			wp_send_json_error( [ 'message' => 'Track inválido.' ] );
		}

		$license = SoundPass_Licenses::get_user_license( $user_id, $track_id, 'stream' );

		if ( ! $license || ! SoundPass_Licenses::is_valid( $license ) ) {
			wp_send_json_error( [
				'message'  => __( 'No tienes una licencia de stream activa para este track.', 'soundpass-pro-max' ),
				'buy_url'  => get_permalink( $track_id ),
			] );
		}

		$file_url = get_post_meta( $track_id, '_sp_audio_file', true );
		if ( ! $file_url ) {
			wp_send_json_error( [ 'message' => __( 'Archivo de audio no encontrado.', 'soundpass-pro-max' ) ] );
		}

		SoundPass_Licenses::increment_stream( (int) $license->id );

		wp_send_json_success( [
			'stream_url'  => $this->signed_stream_url( $file_url, $license->license_key ),
			'expires_at'  => $license->expires_at,
			'track_title' => get_the_title( $track_id ),
			'cover'       => get_the_post_thumbnail_url( $track_id, 'medium' ) ?: '',
			'artist'      => $this->get_artist( $track_id ),
			'duration'    => get_post_meta( $track_id, '_sp_duration', true ),
		] );
	}

	public function preview_track(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );

		// Accept either track_id (sp_track post) or product_id (WC product)
		$track_id   = absint( $_POST['track_id']   ?? 0 );
		$product_id = absint( $_POST['product_id'] ?? 0 );

		if ( ! $track_id && ! $product_id ) {
			wp_send_json_error( [ 'message' => 'Track inválido.' ] );
		}

		// Resolve product_id from track if only track_id was supplied
		if ( ! $product_id && $track_id ) {
			$linked     = (string) get_post_meta( $track_id, '_sp_woo_product_ids', true );
			$ids        = array_filter( array_map( 'absint', explode( ',', $linked ) ) );
			$product_id = $ids ? (int) reset( $ids ) : 0;
		}

		// ── Resolve preview URL (storage-mode aware) ──────────────────────
		$preview_url = $product_id
			? SoundPass_Licenses::get_preview_url( $product_id )
			: false;

		// Fallback: direct meta on sp_track post (local mode without a WC product)
		if ( ! $preview_url && $track_id ) {
			$preview_url = get_post_meta( $track_id, '_sp_preview_file', true )
				?: get_post_meta( $track_id, '_sp_audio_file', true );
		}

		if ( ! $preview_url ) {
			wp_send_json_error( [ 'message' => 'No hay preview disponible.' ] );
		}

		// Per-track preview duration: product meta → global option
		$preview_secs = $product_id
			? (int) ( get_post_meta( $product_id, '_sp_preview_seconds', true ) ?: 0 )
			: 0;
		if ( ! $preview_secs ) {
			$preview_secs = (int) get_option( 'sp_preview_seconds', 30 );
		}

		wp_send_json_success( [
			'url'          => $preview_url,
			'preview_secs' => $preview_secs,
			// Keep legacy keys so the JS player works without changes
			'preview_url'  => $preview_url,
			'preview_secs_legacy' => $preview_secs,
			'track_title'  => get_the_title( $track_id ?: $product_id ),
			'cover'        => get_the_post_thumbnail_url( $track_id ?: $product_id, 'medium' ) ?: '',
			'artist'       => $this->get_artist( $track_id ?: $product_id ),
			'duration'     => get_post_meta( $track_id, '_sp_duration', true ),
			'track_id'     => $track_id,
		] );
	}

	public function download_track(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( [ 'message' => __( 'Debes iniciar sesión para descargar.', 'soundpass-pro-max' ) ] );
		}

		$track_id = absint( $_POST['track_id'] ?? 0 );
		$user_id  = get_current_user_id();
		$license  = SoundPass_Licenses::get_user_license( $user_id, $track_id, 'download' );

		if ( ! $license ) {
			wp_send_json_error( [
				'message' => __( 'No tienes licencia de descarga para este track.', 'soundpass-pro-max' ),
				'buy_url' => get_permalink( $track_id ),
			] );
		}

		$can_download = SoundPass_Licenses::increment_download( (int) $license->id );
		if ( ! $can_download ) {
			wp_send_json_error( [ 'message' => __( 'Has alcanzado el límite de descargas para esta licencia.', 'soundpass-pro-max' ) ] );
		}

		$file_url = get_post_meta( $track_id, '_sp_audio_file', true );
		if ( ! $file_url ) {
			// Rollback the counter we just incremented
			SoundPass_Licenses::decrement_download( (int) $license->id );
			wp_send_json_error( [ 'message' => __( 'Archivo no encontrado.', 'soundpass-pro-max' ) ] );
		}

		// Generate a secure one-time download token (64-char hex) via the protected endpoint
		$token        = SoundPass_Licenses::generate_download_token( (int) $license->id, $file_url );
		$download_url = home_url( 'soundpass-download/' . $token );

		wp_send_json_success( [
			'download_url' => $download_url,
			'filename'     => sanitize_file_name( get_the_title( $track_id ) ) . '.mp3',
		] );
	}

	// ── Video license ─────────────────────────────────────────────────────────

	public function get_video_license(): void {
		check_ajax_referer( 'soundpass_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( [ 'message' => __( 'Debes iniciar sesión para ver el video.', 'soundpass-pro-max' ) ] );
		}

		$track_id = absint( $_POST['track_id'] ?? 0 );
		$user_id  = get_current_user_id();

		if ( ! $track_id ) {
			wp_send_json_error( [ 'message' => 'Track inválido.' ] );
		}

		$license = SoundPass_Licenses::get_user_license( $user_id, $track_id, 'stream' );

		if ( ! $license || ! SoundPass_Licenses::is_valid( $license ) ) {
			wp_send_json_error( [
				'message' => __( 'No tienes una licencia activa para ver este video.', 'soundpass-pro-max' ),
				'buy_url' => get_permalink( $track_id ),
			] );
		}

		// Fetch Vimeo ID from linked WC product
		$woo_products = get_posts( [
			'post_type'      => 'product',
			'posts_per_page' => 1,
			'meta_query'     => [
				[ 'key' => '_sp_track_id', 'value' => $track_id ],
				[ 'key' => '_sp_vimeo_id', 'compare' => 'EXISTS' ],
			],
		] );

		if ( ! $woo_products ) {
			wp_send_json_error( [ 'message' => __( 'Video no disponible.', 'soundpass-pro-max' ) ] );
		}

		$product  = wc_get_product( $woo_products[0]->ID );
		$vimeo_id = $product ? sanitize_text_field( $product->get_meta( '_sp_vimeo_id' ) ) : '';

		if ( ! $vimeo_id ) {
			wp_send_json_error( [ 'message' => __( 'Video no configurado.', 'soundpass-pro-max' ) ] );
		}

		SoundPass_Licenses::increment_stream( (int) $license->id );

		wp_send_json_success( [
			'vimeo_id'   => $vimeo_id,
			'embed_url'  => 'https://player.vimeo.com/video/' . rawurlencode( $vimeo_id ) . '?autoplay=1',
			'expires_at' => $license->expires_at,
		] );
	}

	// ── Helpers ───────────────────────────────────────────────────────────────

	/** Signed URL for stream (adds short-lived query-string token, URL stays private). */
	private function signed_stream_url( string $url, string $key ): string {
		$token = hash_hmac( 'sha256', $url . 'stream' . $key, wp_salt( 'auth' ) );
		return add_query_arg( [
			'sp_token' => substr( $token, 0, 16 ),
			'sp_mode'  => 'stream',
		], $url );
	}

	private function get_artist( int $track_id ): string {
		$terms = get_the_terms( $track_id, 'sp_artist' );
		if ( is_array( $terms ) && ! empty( $terms ) ) {
			return $terms[0]->name;
		}
		return get_bloginfo( 'name' );
	}
}
