<?php
defined( 'ABSPATH' ) || exit;

class SoundPass_Public {

    public static function init() {
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
    }

    public static function enqueue_assets() {
        if ( ! self::should_load() ) {
            return;
        }

        wp_enqueue_style(
            'soundpass-public',
            SOUNDPASS_URL . 'public/css/soundpass-public.css',
            [],
            SOUNDPASS_VERSION
        );

        wp_enqueue_script(
            'soundpass-public',
            SOUNDPASS_URL . 'public/js/soundpass-public.js',
            [],
            SOUNDPASS_VERSION,
            true
        );

        wp_localize_script( 'soundpass-public', 'soundpassData', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'soundpass_nonce' ),
            'i18n'    => [
                'play'  => __( 'Reproducir', 'soundpass-pro-max' ),
                'pause' => __( 'Pausar', 'soundpass-pro-max' ),
                'share' => __( 'Enlace copiado', 'soundpass-pro-max' ),
            ],
        ] );
    }

    private static function should_load(): bool {
        if ( is_singular( 'sp_track' ) ) {
            return true;
        }
        if ( is_singular( 'product' ) ) {
            global $post;
            return $post && 'yes' === get_post_meta( $post->ID, '_is_soundpass_track', true );
        }
        // Cargar también si la página contiene shortcodes soundpass.
        global $post;
        if ( $post && has_shortcode( $post->post_content, 'soundpass_player' ) ) {
            return true;
        }
        if ( $post && has_shortcode( $post->post_content, 'soundpass_featured' ) ) {
            return true;
        }
        return false;
    }
}
