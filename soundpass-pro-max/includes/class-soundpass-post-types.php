<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Post_Types {

	public function register(): void {
		// Track CPT
		register_post_type( 'sp_track', [
			'labels' => [
				'name'               => __( 'Tracks', 'soundpass-pro-max' ),
				'singular_name'      => __( 'Track', 'soundpass-pro-max' ),
				'add_new'            => __( 'Añadir Track', 'soundpass-pro-max' ),
				'add_new_item'       => __( 'Añadir Nuevo Track', 'soundpass-pro-max' ),
				'edit_item'          => __( 'Editar Track', 'soundpass-pro-max' ),
				'new_item'           => __( 'Nuevo Track', 'soundpass-pro-max' ),
				'view_item'          => __( 'Ver Track', 'soundpass-pro-max' ),
				'search_items'       => __( 'Buscar Tracks', 'soundpass-pro-max' ),
				'not_found'          => __( 'No se encontraron tracks', 'soundpass-pro-max' ),
				'menu_name'          => __( 'SoundPass', 'soundpass-pro-max' ),
			],
			'public'              => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-format-audio',
			'menu_position'       => 26,
			'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
			'has_archive'         => true,
			'rewrite'             => [ 'slug' => 'tracks' ],
			'show_in_rest'        => true,
		] );

		// Genre taxonomy
		register_taxonomy( 'sp_genre', 'sp_track', [
			'labels' => [
				'name'          => __( 'Géneros', 'soundpass-pro-max' ),
				'singular_name' => __( 'Género', 'soundpass-pro-max' ),
				'search_items'  => __( 'Buscar géneros', 'soundpass-pro-max' ),
				'all_items'     => __( 'Todos los géneros', 'soundpass-pro-max' ),
				'edit_item'     => __( 'Editar género', 'soundpass-pro-max' ),
				'update_item'   => __( 'Actualizar género', 'soundpass-pro-max' ),
				'add_new_item'  => __( 'Añadir género', 'soundpass-pro-max' ),
				'new_item_name' => __( 'Nuevo género', 'soundpass-pro-max' ),
				'menu_name'     => __( 'Géneros', 'soundpass-pro-max' ),
			],
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'rewrite'           => [ 'slug' => 'genero' ],
		] );

		// Artist taxonomy
		register_taxonomy( 'sp_artist', 'sp_track', [
			'labels' => [
				'name'          => __( 'Artistas', 'soundpass-pro-max' ),
				'singular_name' => __( 'Artista', 'soundpass-pro-max' ),
				'menu_name'     => __( 'Artistas', 'soundpass-pro-max' ),
			],
			'hierarchical'  => false,
			'show_in_rest'  => true,
			'rewrite'       => [ 'slug' => 'artista' ],
		] );
	}
}
