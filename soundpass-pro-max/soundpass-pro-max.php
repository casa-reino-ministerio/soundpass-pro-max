<?php
/**
 * Plugin Name:       SoundPass Pro Max
 * Plugin URI:        https://casareino.com/soundpass
 * Description:       Reproductor sticky, carrito drawer AJAX, licencias stream 30 días y descarga MP3, integración WooCommerce completa.
 * Version:           1.3.1
 * Requires at least: 6.4
 * Tested up to:      6.8
 * Requires PHP:      8.0
 * Author:            Casa Reino Ministerio
 * Author URI:        https://casareino.com
 * License:           GPL v2 or later
 * Text Domain:       soundpass-pro-max
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SOUNDPASS_VERSION',     '1.3.1' );
define( 'SOUNDPASS_PLUGIN_FILE', __FILE__ );
define( 'SOUNDPASS_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'SOUNDPASS_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'SOUNDPASS_STREAM_DAYS', 30 );
define( 'SOUNDPASS_MIN_WC_VERSION', '8.0' );

require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-activator.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-deactivator.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-loader.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-post-types.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-licenses.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-woocommerce.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-ajax.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-shortcodes.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-download.php';
require_once SOUNDPASS_PLUGIN_DIR . 'includes/class-soundpass-membership.php';
require_once SOUNDPASS_PLUGIN_DIR . 'admin/class-soundpass-admin.php';
require_once SOUNDPASS_PLUGIN_DIR . 'public/class-soundpass-public.php';

register_activation_hook( __FILE__, [ 'SoundPass_Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'SoundPass_Deactivator', 'deactivate' ] );

// ── WooCommerce HPOS compatibility declaration ──────────────────────────────
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			SOUNDPASS_PLUGIN_FILE,
			true
		);
	}
} );

function soundpass_run(): void {
	// ── WooCommerce minimum version check ──────────────────────────────────
	if ( class_exists( 'WooCommerce' ) &&
		version_compare( WC()->version, SOUNDPASS_MIN_WC_VERSION, '<' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'SoundPass Pro Max requiere WooCommerce 8.0 o superior.', 'soundpass-pro-max' )
				. '</p></div>';
		} );
		return;
	}

	$loader = new SoundPass_Loader();

	// ── Admin hooks ────────────────────────────────────────────────────────
	$admin = new SoundPass_Admin();
	$loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_styles' );
	$loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_scripts' );
	$loader->add_action( 'admin_menu', $admin, 'add_admin_menu' );
	$loader->add_action( 'add_meta_boxes', $admin, 'add_track_meta_boxes' );
	$loader->add_action( 'save_post_sp_track', $admin, 'save_track_meta' );
	$loader->add_filter( 'manage_sp_track_posts_columns', $admin, 'track_columns' );
	$loader->add_action( 'manage_sp_track_posts_custom_column', $admin, 'track_column_data', 10, 2 );

	// ── Public hooks ───────────────────────────────────────────────────────
	$public = new SoundPass_Public();
	$loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_styles' );
	$loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_scripts' );
	$loader->add_action( 'wp_footer', $public, 'render_sticky_player' );
	$loader->add_action( 'wp_footer', $public, 'render_cart_drawer' );
	$loader->add_action( 'woocommerce_single_product_summary', $public, 'single_product_audio_player', 25 );

	// ── Post types ─────────────────────────────────────────────────────────
	$post_types = new SoundPass_Post_Types();
	$loader->add_action( 'init', $post_types, 'register' );

	// ── Shortcodes via loader ──────────────────────────────────────────────
	$shortcodes = new SoundPass_Shortcodes();
	$loader->add_action( 'init', $shortcodes, 'register' );

	// ── WooCommerce ────────────────────────────────────────────────────────
	$woo = new SoundPass_WooCommerce();
	$loader->add_filter( 'woocommerce_product_class', $woo, 'register_product_type', 10, 2 );
	$loader->add_filter( 'product_type_selector', $woo, 'add_product_type' );
	$loader->add_filter( 'woocommerce_product_data_tabs', $woo, 'product_data_tabs' );
	$loader->add_action( 'woocommerce_product_data_panels', $woo, 'product_data_panels' );
	$loader->add_action( 'woocommerce_process_product_meta', $woo, 'save_product_meta', 20 );
	// Cover all payment flows (replaces woocommerce_checkout_order_created)
	$loader->add_action( 'woocommerce_payment_complete', $woo, 'create_licenses_on_order' );
	$loader->add_action( 'woocommerce_order_status_completed', $woo, 'create_licenses_on_order' );
	$loader->add_filter( 'woocommerce_add_to_cart_fragments', $woo, 'cart_fragments' );
	$loader->add_filter( 'woocommerce_cart_item_name', $woo, 'cart_item_name', 10, 3 );

	// ── AJAX ───────────────────────────────────────────────────────────────
	$ajax = new SoundPass_Ajax();
	$loader->add_action( 'wp_ajax_sp_add_to_cart',           $ajax, 'add_to_cart' );
	$loader->add_action( 'wp_ajax_nopriv_sp_add_to_cart',    $ajax, 'add_to_cart' );
	$loader->add_action( 'wp_ajax_sp_remove_from_cart',      $ajax, 'remove_from_cart' );
	$loader->add_action( 'wp_ajax_nopriv_sp_remove_from_cart', $ajax, 'remove_from_cart' );
	$loader->add_action( 'wp_ajax_sp_get_cart',              $ajax, 'get_cart' );
	$loader->add_action( 'wp_ajax_nopriv_sp_get_cart',       $ajax, 'get_cart' );
	$loader->add_action( 'wp_ajax_sp_stream_track',          $ajax, 'stream_track' );
	$loader->add_action( 'wp_ajax_nopriv_sp_stream_track',   $ajax, 'stream_track' );
	$loader->add_action( 'wp_ajax_sp_download_track',        $ajax, 'download_track' );
	$loader->add_action( 'wp_ajax_sp_preview_track',         $ajax, 'preview_track' );
	$loader->add_action( 'wp_ajax_nopriv_sp_preview_track',  $ajax, 'preview_track' );
	$loader->add_action( 'wp_ajax_sp_get_video_license',     $ajax, 'get_video_license' );

	// ── Secure download endpoint ───────────────────────────────────────────
	$download = new SoundPass_Download();
	$loader->add_action( 'template_redirect', $download, 'handle_secure_download' );

	// ── WC Subscriptions membership (optional) ─────────────────────────────
	if ( class_exists( 'WC_Subscriptions' ) ) {
		$membership = new SoundPass_Membership();
		$loader->add_action(
			'woocommerce_subscription_renewal_payment_complete',
			$membership,
			'extend_user_licenses'
		);
	}

	$loader->run();
}

soundpass_run();
