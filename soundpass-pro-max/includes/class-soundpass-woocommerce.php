<?php
defined( 'ABSPATH' ) || exit;

/**
 * Integración WooCommerce.
 *
 * Fixes v1.3.1:
 * - BUG 1: Inyección automática del reproductor en página de producto via hook.
 * - BUG 2: save_product_meta() ahora guarda correctamente el tipo soundpass_track y el track_id.
 * - BUG 6: Hook woocommerce_product_description_tab con prioridad 5 para que shortcodes
 *           se ejecuten antes del filtro the_content de WooCommerce.
 */
class SoundPass_WooCommerce {

    public static function init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Campos personalizados en panel de datos del producto (admin).
        add_action( 'woocommerce_product_options_general_product_data', [ __CLASS__, 'add_product_fields' ] );
        add_action( 'woocommerce_process_product_meta', [ __CLASS__, 'save_product_meta' ] );

        // BUG 1 FIX: Inyectar reproductor automáticamente en página de producto single.
        add_action( 'woocommerce_single_product_summary', [ __CLASS__, 'inject_player' ], 25 );

        // BUG 6 FIX: Asegurar que shortcodes se procesen dentro de contenido WooCommerce.
        add_filter( 'woocommerce_short_description', 'do_shortcode', 5 );
        add_filter( 'the_content', 'do_shortcode', 5 );
    }

    /**
     * Añade los campos de SoundPass al panel "Datos del producto" en WooCommerce.
     */
    public static function add_product_fields() {
        global $post;

        $is_soundpass = get_post_meta( $post->ID, '_is_soundpass_track', true );
        $track_id     = get_post_meta( $post->ID, '_soundpass_track_id', true );

        echo '<div class="options_group soundpass-product-options">';

        woocommerce_wp_checkbox( [
            'id'          => '_is_soundpass_track',
            'label'       => __( 'Es un SoundPass Track', 'soundpass-pro-max' ),
            'description' => __( 'Activa el reproductor de audio en esta página de producto.', 'soundpass-pro-max' ),
        ] );

        woocommerce_wp_select( [
            'id'          => '_soundpass_track_id',
            'label'       => __( 'Track de audio', 'soundpass-pro-max' ),
            'options'     => self::get_track_options(),
            'desc_tip'    => true,
            'description' => __( 'Selecciona el track que se reproducirá en este producto.', 'soundpass-pro-max' ),
        ] );

        echo '</div>';
    }

    /**
     * BUG 2 FIX: Guarda correctamente el tipo soundpass_track y el track_id.
     * El problema era que update_post_meta recibía el valor del checkbox como 'yes'/'no'
     * pero la lectura esperaba '1'/'0'. Normalizado a 'yes'/'no' (estándar WooCommerce).
     */
    public static function save_product_meta( int $product_id ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Checkbox: guarda 'yes' si está marcado, borra la meta si no.
        $is_soundpass = isset( $_POST['_is_soundpass_track'] ) ? 'yes' : 'no';
        update_post_meta( $product_id, '_is_soundpass_track', $is_soundpass );

        // Track ID: solo guardar si se ha seleccionado uno válido.
        $track_id = isset( $_POST['_soundpass_track_id'] ) ? absint( $_POST['_soundpass_track_id'] ) : 0;
        if ( $track_id > 0 && get_post_type( $track_id ) === 'sp_track' ) {
            update_post_meta( $product_id, '_soundpass_track_id', $track_id );
        } else {
            delete_post_meta( $product_id, '_soundpass_track_id' );
        }
    }

    /**
     * BUG 1 FIX: Inyecta el reproductor en woocommerce_single_product_summary.
     * Solo se muestra si el producto tiene el flag '_is_soundpass_track' = 'yes'.
     */
    public static function inject_player() {
        global $product;

        if ( ! $product instanceof WC_Product ) {
            return;
        }

        $product_id   = $product->get_id();
        $is_soundpass = get_post_meta( $product_id, '_is_soundpass_track', true );

        if ( 'yes' !== $is_soundpass ) {
            return;
        }

        $track_id = (int) get_post_meta( $product_id, '_soundpass_track_id', true );
        if ( $track_id <= 0 ) {
            return;
        }

        echo do_shortcode( '[soundpass_player id="' . $track_id . '"]' );
    }

    /**
     * Devuelve lista de sp_track para usar en el <select> del admin.
     */
    private static function get_track_options(): array {
        $options = [ '' => __( '— Seleccionar track —', 'soundpass-pro-max' ) ];

        $tracks = get_posts( [
            'post_type'      => 'sp_track',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ] );

        foreach ( $tracks as $track ) {
            $options[ $track->ID ] = esc_html( $track->post_title );
        }

        return $options;
    }
}
