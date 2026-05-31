<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Public {

	public function enqueue_styles(): void {
		wp_enqueue_style(
			'soundpass-public',
			SOUNDPASS_PLUGIN_URL . 'public/css/soundpass-public.css',
			[],
			SOUNDPASS_VERSION
		);

		// Dynamic CSS variables from settings
		$accent = sanitize_hex_color( get_option( 'sp_accent_color', '#e63946' ) );
		wp_add_inline_style( 'soundpass-public', ":root { --sp-accent: {$accent}; }" );
	}

	public function enqueue_scripts(): void {
		wp_enqueue_script(
			'wavesurfer',
			'https://unpkg.com/wavesurfer.js@7/dist/wavesurfer.min.js',
			[],
			'7.0.0',
			true
		);

		wp_enqueue_script(
			'soundpass-player',
			SOUNDPASS_PLUGIN_URL . 'public/js/soundpass-player.js',
			[ 'wavesurfer' ],
			SOUNDPASS_VERSION,
			true
		);

		wp_enqueue_script(
			'soundpass-cart',
			SOUNDPASS_PLUGIN_URL . 'public/js/soundpass-cart.js',
			[ 'soundpass-player' ],
			SOUNDPASS_VERSION,
			true
		);

		$position = get_option( 'sp_player_position', 'bottom' );

		wp_localize_script( 'soundpass-player', 'spConfig', [
			'ajaxurl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'soundpass_nonce' ),
			'isLoggedIn'     => is_user_logged_in(),
			'position'       => $position,
			'previewSecs'    => (int) get_option( 'sp_preview_seconds', 30 ),
			'checkoutUrl'    => class_exists( 'WooCommerce' ) ? wc_get_checkout_url() : '',
			'loginUrl'       => wp_login_url( get_permalink() ),
			'strings'        => [
				'preview_label'  => __( 'PREVIEW', 'soundpass-pro-max' ),
				'no_license'     => __( 'Necesitas una licencia para escuchar completo.', 'soundpass-pro-max' ),
				'login_required' => __( 'Inicia sesión para descargar.', 'soundpass-pro-max' ),
				'download_limit' => __( 'Límite de descargas alcanzado.', 'soundpass-pro-max' ),
				'added_to_cart'  => __( 'Añadido al carrito', 'soundpass-pro-max' ),
				'loading'        => __( 'Cargando…', 'soundpass-pro-max' ),
				'play'           => __( 'Reproducir', 'soundpass-pro-max' ),
				'pause'          => __( 'Pausar', 'soundpass-pro-max' ),
				'cart_empty'     => __( 'Tu carrito está vacío', 'soundpass-pro-max' ),
			],
		] );
	}

	public function render_sticky_player(): void {
		include SOUNDPASS_PLUGIN_DIR . 'public/partials/soundpass-sticky-player.php';
	}

	public function render_cart_drawer(): void {
		include SOUNDPASS_PLUGIN_DIR . 'public/partials/soundpass-cart-drawer.php';
	}

	public function single_product_audio_player(): void {
		if ( ! class_exists( 'WooCommerce' ) ) return;

		global $product;
		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( get_the_ID() );
		}
		if ( ! $product || $product->get_type() !== 'soundpass_track' ) return;

		$track_id    = (int) $product->get_meta( '_sp_track_id' );
		$preview_en  = $product->get_meta( '_sp_preview_enabled' ) === 'yes';
		$user_id     = get_current_user_id();
		$has_stream  = $user_id && $track_id && SoundPass_Licenses::get_user_license( $user_id, $track_id, 'stream' );
		$has_dl      = $user_id && $track_id && SoundPass_Licenses::get_user_license( $user_id, $track_id, 'download' );
		?>
		<div class="sp-product-player">
			<?php if ( $preview_en && $track_id ) : ?>
				<button class="sp-play-preview"
					data-sp-preview="<?php echo esc_attr( $track_id ); ?>"
					aria-label="<?php esc_attr_e( 'Escuchar preview', 'soundpass-pro-max' ); ?>">
					<svg viewBox="0 0 24 24" width="16" height="16"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
					<?php esc_html_e( 'Preview', 'soundpass-pro-max' ); ?>
				</button>
			<?php endif; ?>

			<?php if ( $has_stream && $track_id ) : ?>
				<button class="sp-play-preview sp-btn-stream"
					data-sp-stream="<?php echo esc_attr( $track_id ); ?>"
					aria-label="<?php esc_attr_e( 'Escuchar completo', 'soundpass-pro-max' ); ?>">
					<svg viewBox="0 0 24 24" width="16" height="16"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
					<?php esc_html_e( 'Escuchar completo', 'soundpass-pro-max' ); ?>
				</button>
			<?php endif; ?>

			<?php if ( $has_dl && $track_id ) : ?>
				<button class="sp-add-to-cart sp-btn-download"
					data-sp-download="<?php echo esc_attr( $track_id ); ?>"
					aria-label="<?php esc_attr_e( 'Descargar MP3', 'soundpass-pro-max' ); ?>">
					<svg viewBox="0 0 24 24" width="16" height="16"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor"/></svg>
					<?php esc_html_e( 'Descargar MP3', 'soundpass-pro-max' ); ?>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}
}
