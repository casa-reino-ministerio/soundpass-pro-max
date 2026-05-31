<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Activator {

	public static function activate(): void {
		global $wpdb;

		$charset = $wpdb->get_charset_collate();

		// Licenses table — includes audit columns (currency, amount_paid, gateway)
		$sql_licenses = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sp_licenses (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id       BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			order_id      BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			track_id      BIGINT(20) UNSIGNED NOT NULL,
			license_type  ENUM('stream','download') NOT NULL DEFAULT 'stream',
			license_key   VARCHAR(64) NOT NULL,
			expires_at    DATETIME DEFAULT NULL,
			download_count INT UNSIGNED NOT NULL DEFAULT 0,
			stream_count  INT UNSIGNED NOT NULL DEFAULT 0,
			currency      VARCHAR(3)    NOT NULL DEFAULT 'EUR',
			amount_paid   DECIMAL(10,2) NOT NULL DEFAULT 0,
			gateway       VARCHAR(50)   DEFAULT NULL,
			license_number VARCHAR(30)  DEFAULT NULL,
			media_type    VARCHAR(10)   NOT NULL DEFAULT 'audio',
			pdf_path      VARCHAR(500)  DEFAULT NULL,
			created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY license_key (license_key),
			KEY user_id (user_id),
			KEY track_id (track_id),
			KEY order_id (order_id)
		) $charset;";

		// Stream sessions table
		$sql_sessions = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sp_stream_sessions (
			id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			license_id   BIGINT(20) UNSIGNED NOT NULL,
			user_id      BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			ip_address   VARCHAR(45) NOT NULL DEFAULT '',
			started_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			last_ping    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY license_id (license_id)
		) $charset;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_licenses );
		dbDelta( $sql_sessions );

		// Rewrite rule for protected download endpoint
		add_rewrite_rule(
			'^soundpass-download/([a-f0-9]{64})/?$',
			'index.php?sp_download_token=$matches[1]',
			'top'
		);
		add_rewrite_tag( '%sp_download_token%', '([a-f0-9]{64})' );

		// Default options
		$defaults = [
			'sp_accent_color'       => '#e63946',
			'sp_player_position'    => 'bottom',
			'sp_preview_seconds'    => 30,
			'sp_stream_days'        => SOUNDPASS_STREAM_DAYS,
			'sp_download_limit'     => 3,
			'sp_currency_symbol'    => '€',
			'sp_checkout_page'      => '',
			'sp_my_licenses_page'   => '',
			// CDN storage defaults
			'sp_storage_mode'       => 'local',
			'sp_cdn_base_url'       => '',
			'sp_cdn_prefix'         => '',
		];

		foreach ( $defaults as $key => $value ) {
			add_option( $key, $value );
		}

		flush_rewrite_rules();
	}
}
