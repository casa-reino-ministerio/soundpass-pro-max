<?php
/**
 * Plugin Name:       SoundPass Pro Max
 * Plugin URI:        https://github.com/casa-reino-ministerio/soundpass-pro-max
 * Description:       Reproductor de audio con integración WooCommerce para tracks de adoración.
 * Version:           1.3.1
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Casa Reino Ministerio
 * Author URI:        https://casareino.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       soundpass-pro-max
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'SOUNDPASS_VERSION', '1.3.1' );
define( 'SOUNDPASS_FILE',    __FILE__ );
define( 'SOUNDPASS_DIR',     plugin_dir_path( __FILE__ ) );
define( 'SOUNDPASS_URL',     plugin_dir_url( __FILE__ ) );

require_once SOUNDPASS_DIR . 'includes/class-soundpass-post-type.php';
require_once SOUNDPASS_DIR . 'includes/class-soundpass-woocommerce.php';
require_once SOUNDPASS_DIR . 'includes/class-soundpass-shortcodes.php';
require_once SOUNDPASS_DIR . 'admin/class-soundpass-admin.php';
require_once SOUNDPASS_DIR . 'public/class-soundpass-public.php';

function soundpass_init() {
    SoundPass_Post_Type::init();
    SoundPass_WooCommerce::init();
    SoundPass_Shortcodes::init();
    SoundPass_Admin::init();
    SoundPass_Public::init();
}
add_action( 'plugins_loaded', 'soundpass_init' );

register_activation_hook( __FILE__, 'soundpass_activate' );
function soundpass_activate() {
    SoundPass_Post_Type::register();
    flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'soundpass_deactivate' );
function soundpass_deactivate() {
    flush_rewrite_rules();
}
