<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Licenses {

	public static function create( int $user_id, int $order_id, int $track_id, string $type ): ?int {
		global $wpdb;

		$key     = self::make_license_key( $track_id, $user_id );
		$expires = null;

		if ( $type === 'stream' ) {
			$days    = (int) get_option( 'sp_stream_days', SOUNDPASS_STREAM_DAYS );
			$expires = gmdate( 'Y-m-d H:i:s', strtotime( "+{$days} days" ) );
		}

		// Capture payment info from the order for audit columns
		$currency = 'EUR';
		$amount   = 0.00;
		$gateway  = null;

		if ( $order_id ) {
			$order    = wc_get_order( $order_id );
			$currency = $order ? $order->get_currency() : 'EUR';
			$amount   = $order ? (float) $order->get_total() : 0.00;
			$gateway  = $order ? $order->get_payment_method() : null;
		}

		$wpdb->insert(
			$wpdb->prefix . 'sp_licenses',
			[
				'user_id'      => $user_id,
				'order_id'     => $order_id,
				'track_id'     => $track_id,
				'license_type' => $type,
				'license_key'  => $key,
				'expires_at'   => $expires,
				'currency'     => $currency,
				'amount_paid'  => $amount,
				'gateway'      => $gateway,
			],
			[ '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%f', '%s' ]
		);

		$insert_id = $wpdb->insert_id ?: null;

		// Bust the user-level transient cache on new license
		if ( $insert_id ) {
			delete_transient( 'sp_lic_' . $user_id . '_' . $track_id . '_' . $type );
		}

		return $insert_id;
	}

	public static function get_user_license( int $user_id, int $track_id, string $type ): ?object {
		global $wpdb;

		$cache_key = 'sp_lic_' . $user_id . '_' . $track_id . '_' . $type;
		$cached    = get_transient( $cache_key );
		if ( $cached !== false ) {
			return $cached ?: null; // false = not found (stored as empty string)
		}

		$result = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}sp_licenses
			 WHERE user_id = %d AND track_id = %d AND license_type = %s
			   AND (expires_at IS NULL OR expires_at > NOW())
			 ORDER BY created_at DESC LIMIT 1",
			$user_id, $track_id, $type
		) );

		// Cache result for 5 minutes; store '' to distinguish "null" from "not yet fetched"
		set_transient( $cache_key, $result ?? '', 300 );

		return $result;
	}

	public static function get_by_key( string $key ): ?object {
		global $wpdb;

		$cache_key = 'sp_lic_key_' . substr( $key, 0, 32 );
		$cached    = get_transient( $cache_key );
		if ( $cached !== false ) {
			return $cached ?: null;
		}

		$result = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}sp_licenses WHERE license_key = %s",
			$key
		) );

		set_transient( $cache_key, $result ?? '', 300 );

		return $result;
	}

	public static function is_valid( object $license ): bool {
		if ( $license->expires_at === null ) {
			return true;
		}
		return strtotime( $license->expires_at ) > time();
	}

	public static function increment_stream( int $id ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->prefix}sp_licenses SET stream_count = stream_count + 1 WHERE id = %d",
			$id
		) );
		self::bust_cache_by_id( $id );
	}

	public static function increment_download( int $id ): bool {
		global $wpdb;
		$limit = (int) get_option( 'sp_download_limit', 3 );

		$current = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT download_count FROM {$wpdb->prefix}sp_licenses WHERE id = %d",
			$id
		) );

		if ( $current >= $limit ) {
			return false;
		}

		$wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->prefix}sp_licenses SET download_count = download_count + 1 WHERE id = %d",
			$id
		) );

		self::bust_cache_by_id( $id );
		return true;
	}

	public static function decrement_download( int $id ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->prefix}sp_licenses
			 SET download_count = GREATEST(download_count - 1, 0)
			 WHERE id = %d",
			$id
		) );
		self::bust_cache_by_id( $id );
	}

	/** Revoke a license and clear all related caches. */
	public static function revoke( int $id ): void {
		global $wpdb;

		$license = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}sp_licenses WHERE id = %d",
			$id
		) );

		if ( ! $license ) return;

		$wpdb->update(
			$wpdb->prefix . 'sp_licenses',
			[ 'expires_at' => gmdate( 'Y-m-d H:i:s', time() - 1 ) ],
			[ 'id' => $id ],
			[ '%s' ],
			[ '%d' ]
		);

		// Clear all caches for this license
		$cache_key = 'sp_lic_' . $license->user_id . '_' . $license->track_id . '_' . $license->license_type;
		delete_transient( $cache_key );
		delete_transient( 'sp_lic_key_' . substr( $license->license_key, 0, 32 ) );
	}

	/** Extend a stream license by $days from today (or from current expiry if still valid). */
	public static function extend( int $id, int $days ): void {
		global $wpdb;

		$license = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}sp_licenses WHERE id = %d",
			$id
		) );

		if ( ! $license || $license->license_type !== 'stream' ) return;

		$base = ( $license->expires_at && strtotime( $license->expires_at ) > time() )
			? strtotime( $license->expires_at )
			: time();

		$new_expires = gmdate( 'Y-m-d H:i:s', strtotime( "+{$days} days", $base ) );

		$wpdb->update(
			$wpdb->prefix . 'sp_licenses',
			[ 'expires_at' => $new_expires ],
			[ 'id' => $id ],
			[ '%s' ],
			[ '%d' ]
		);

		$cache_key = 'sp_lic_' . $license->user_id . '_' . $license->track_id . '_' . $license->license_type;
		delete_transient( $cache_key );
	}

	/**
	 * Generate a secure 64-char hex download token stored as a transient.
	 * The transient carries the license ID and file URL, expires in 1 hour.
	 */
	public static function generate_download_token( int $license_id, string $file_url ): string {
		$token = bin2hex( random_bytes( 32 ) ); // 64 hex chars
		set_transient( 'sp_dl_' . $token, [
			'license_id' => $license_id,
			'file_url'   => $file_url,
			'expires'    => time() + 3600,
			'hmac'       => hash_hmac( 'sha256', $file_url . $license_id, wp_salt( 'auth' ) ),
		], 3600 );
		return $token;
	}

	/**
	 * Verify a download token.
	 * Returns the payload array on success, null on failure.
	 */
	public static function verify_download_token( string $token ): ?array {
		if ( ! preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
			return null;
		}

		$cache_key = 'sp_dl_' . $token;
		$payload   = get_transient( $cache_key );

		if ( ! $payload || ! is_array( $payload ) ) {
			return null;
		}

		if ( time() > $payload['expires'] ) {
			delete_transient( $cache_key );
			return null;
		}

		$expected_hmac = hash_hmac( 'sha256', $payload['file_url'] . $payload['license_id'], wp_salt( 'auth' ) );
		if ( ! hash_equals( $expected_hmac, $payload['hmac'] ) ) {
			return null;
		}

		// Single-use: consume the token
		delete_transient( $cache_key );

		return $payload;
	}

	/**
	 * Resolve the audio file URL for a product, respecting the storage mode.
	 *
	 * In CDN mode the URL is built from sp_cdn_base_url + sp_cdn_prefix + _sp_audio_filename.
	 * In local mode the URL comes from the WooCommerce downloadable file attached to the product,
	 * or falls back to the _sp_audio_file meta set on the linked sp_track post.
	 *
	 * @param int $product_id  WooCommerce product ID (not the sp_track post ID).
	 * @return string|false    Absolute URL or false if not found.
	 */
	public static function get_audio_url( int $product_id ): string|false {
		$mode = get_option( 'sp_storage_mode', 'local' );

		if ( $mode === 'cdn' ) {
			$base     = trailingslashit( (string) get_option( 'sp_cdn_base_url', '' ) );
			$prefix   = (string) get_option( 'sp_cdn_prefix', '' );
			$filename = (string) get_post_meta( $product_id, '_sp_audio_filename', true );

			if ( ! $base || ! $filename ) {
				return false;
			}

			return $base . ltrim( $prefix, '/' ) . $filename;
		}

		// Local mode: prefer WooCommerce downloadable file attached to the product
		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				$files = $product->get_downloads();
				if ( ! empty( $files ) ) {
					$first = reset( $files );
					return $first->get_file();
				}
			}
		}

		// Final fallback: _sp_audio_file on the linked sp_track post
		$track_id = (int) get_post_meta( $product_id, '_sp_track_id', true );
		if ( $track_id ) {
			$url = (string) get_post_meta( $track_id, '_sp_audio_file', true );
			if ( $url ) return $url;
		}

		return false;
	}

	/**
	 * Resolve the preview audio URL for a product, respecting the storage mode.
	 *
	 * @param int $product_id  WooCommerce product ID.
	 * @return string|false
	 */
	public static function get_preview_url( int $product_id ): string|false {
		$mode = get_option( 'sp_storage_mode', 'local' );

		if ( $mode === 'cdn' ) {
			$preview_file = (string) get_post_meta( $product_id, '_sp_preview_filename', true );
			if ( $preview_file ) {
				$base   = trailingslashit( (string) get_option( 'sp_cdn_base_url', '' ) );
				$prefix = (string) get_option( 'sp_cdn_prefix', '' );
				return $base . ltrim( $prefix, '/' ) . $preview_file;
			}
			// No preview filename set: fall through to full-file CDN URL
			return self::get_audio_url( $product_id );
		}

		// Local mode: _sp_preview_file on the linked sp_track
		$track_id    = (int) get_post_meta( $product_id, '_sp_track_id', true );
		$preview_url = $track_id ? (string) get_post_meta( $track_id, '_sp_preview_file', true ) : '';

		if ( ! $preview_url && $track_id ) {
			$preview_url = (string) get_post_meta( $track_id, '_sp_audio_file', true );
		}

		return $preview_url ?: false;
	}

	public static function get_all_by_user( int $user_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT l.*, p.post_title AS track_title
			 FROM {$wpdb->prefix}sp_licenses l
			 LEFT JOIN {$wpdb->posts} p ON p.ID = l.track_id
			 WHERE l.user_id = %d
			 ORDER BY l.created_at DESC",
			$user_id
		) );
	}

	// ── Private helpers ───────────────────────────────────────────────────────

	private static function make_license_key( int $track_id, int $user_id ): string {
		return hash( 'sha256', wp_generate_password( 32, false ) . $track_id . $user_id . microtime() );
	}

	private static function bust_cache_by_id( int $id ): void {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT user_id, track_id, license_type, license_key FROM {$wpdb->prefix}sp_licenses WHERE id = %d",
			$id
		) );
		if ( ! $row ) return;

		delete_transient( 'sp_lic_' . $row->user_id . '_' . $row->track_id . '_' . $row->license_type );
		delete_transient( 'sp_lic_key_' . substr( $row->license_key, 0, 32 ) );
	}
}
