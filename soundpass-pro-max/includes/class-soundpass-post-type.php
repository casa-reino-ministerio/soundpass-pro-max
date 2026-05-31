<?php
defined( 'ABSPATH' ) || exit;

class SoundPass_Post_Type {

    public static function init() {
        add_action( 'init', [ __CLASS__, 'register' ] );
    }

    public static function register() {
        $labels = [
            'name'               => __( 'SP Tracks', 'soundpass-pro-max' ),
            'singular_name'      => __( 'SP Track', 'soundpass-pro-max' ),
            'menu_name'          => __( 'SoundPass', 'soundpass-pro-max' ),
            'add_new'            => __( 'Añadir nuevo', 'soundpass-pro-max' ),
            'add_new_item'       => __( 'Añadir nuevo track', 'soundpass-pro-max' ),
            'edit_item'          => __( 'Editar track', 'soundpass-pro-max' ),
            'new_item'           => __( 'Nuevo track', 'soundpass-pro-max' ),
            'view_item'          => __( 'Ver track', 'soundpass-pro-max' ),
            'search_items'       => __( 'Buscar tracks', 'soundpass-pro-max' ),
            'not_found'          => __( 'No se encontraron tracks', 'soundpass-pro-max' ),
            'not_found_in_trash' => __( 'No hay tracks en la papelera', 'soundpass-pro-max' ),
        ];

        register_post_type( 'sp_track', [
            'labels'             => $labels,
            'public'             => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'menu_icon'          => 'dashicons-format-audio',
            'supports'           => [ 'title', 'thumbnail', 'excerpt' ],
            'has_archive'        => true,
            'rewrite'            => [ 'slug' => 'tracks' ],
            'show_in_rest'       => true,
        ] );
    }
}
