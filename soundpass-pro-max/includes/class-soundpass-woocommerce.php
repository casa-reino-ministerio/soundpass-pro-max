<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_WooCommerce {

	public function register_product_type( string $classname, string $product_type ): string {
		if ( $product_type === 'soundpass_track' ) {
			return 'WC_Product_SoundPass_Track';
		}
		return $classname;
	}

	public function add_product_type( array $types ): array {
		$types['soundpass_track'] = __( 'SoundPass Track', 'soundpass-pro-max' );
		return $types;
	}

	public function product_data_tabs( array $tabs ): array {
		$tabs['soundpass'] = [
			'label'    => __( 'SoundPass', 'soundpass-pro-max' ),
			'target'   => 'soundpass_product_data',
			'class'    => [ 'show_if_soundpass_track' ],
			'priority' => 62,
		];
		return $tabs;
	}

	public function product_data_panels(): void {
		?>
		<div id="soundpass_product_data" class="panel woocommerce_options_panel hidden">

			<div class="options_group">
				<p class="form-field"><strong><?php esc_html_e( 'Licencia y Vinculación', 'soundpass-pro-max' ); ?></strong></p>
				<?php
				woocommerce_wp_select( [
					'id'          => '_sp_license_type',
					'label'       => __( 'Tipo de Licencia', 'soundpass-pro-max' ),
					'options'     => [
						'stream'   => __( 'Stream (30 días)', 'soundpass-pro-max' ),
						'download' => __( 'Descarga MP3', 'soundpass-pro-max' ),
						'both'     => __( 'Stream + Descarga', 'soundpass-pro-max' ),
					],
					'desc_tip'    => true,
					'description' => __( 'Tipo de acceso que otorga la compra.', 'soundpass-pro-max' ),
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_track_id',
					'label'       => __( 'ID del Track (sp_track)', 'soundpass-pro-max' ),
					'desc_tip'    => true,
					'description' => __( 'ID del post tipo sp_track asociado.', 'soundpass-pro-max' ),
					'type'        => 'number',
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_stream_price',
					'label'       => __( 'Precio Stream (mín. €0.99)', 'soundpass-pro-max' ),
					'desc_tip'    => true,
					'description' => __( 'Precio mínimo €0.99.', 'soundpass-pro-max' ),
					'type'        => 'number',
					'custom_attributes' => [ 'step' => '0.01', 'min' => '0' ],
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_download_price',
					'label'       => __( 'Precio Descarga (mín. €2.99)', 'soundpass-pro-max' ),
					'desc_tip'    => true,
					'description' => __( 'Precio mínimo €2.99.', 'soundpass-pro-max' ),
					'type'        => 'number',
					'custom_attributes' => [ 'step' => '0.01', 'min' => '0' ],
				] );

				woocommerce_wp_checkbox( [
					'id'          => '_sp_preview_enabled',
					'label'       => __( 'Habilitar preview', 'soundpass-pro-max' ),
					'description' => __( 'Permite escuchar los primeros segundos gratis.', 'soundpass-pro-max' ),
				] );
				?>
			</div>

			<div class="options_group">
				<p class="form-field"><strong><?php esc_html_e( 'Metadatos del Track', 'soundpass-pro-max' ); ?></strong></p>
				<?php
				woocommerce_wp_text_input( [
					'id'          => '_sp_bpm',
					'label'       => 'BPM',
					'type'        => 'number',
					'custom_attributes' => [ 'min' => '1', 'max' => '999' ],
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_duration',
					'label'       => __( 'Duración', 'soundpass-pro-max' ),
					'placeholder' => '3:45',
					'desc_tip'    => true,
					'description' => __( 'Formato mm:ss', 'soundpass-pro-max' ),
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_mood',
					'label'       => __( 'Estado de ánimo', 'soundpass-pro-max' ),
					'placeholder' => __( 'Energético, Relajante, Melancólico…', 'soundpass-pro-max' ),
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_instrument',
					'label'       => __( 'Instrumento principal', 'soundpass-pro-max' ),
					'placeholder' => 'Guitarra, Piano, Electrónica…',
				] );
				?>
			</div>

			<div class="options_group">
				<p class="form-field"><strong><?php esc_html_e( 'Vimeo / Video', 'soundpass-pro-max' ); ?></strong></p>
				<?php
				woocommerce_wp_text_input( [
					'id'          => '_sp_vimeo_id',
					'label'       => __( 'Vimeo ID', 'soundpass-pro-max' ),
					'placeholder' => '123456789',
					'desc_tip'    => true,
					'description' => __( 'ID numérico del video en Vimeo.', 'soundpass-pro-max' ),
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_vimeo_gif',
					'label'       => __( 'Vimeo GIF preview URL', 'soundpass-pro-max' ),
					'placeholder' => 'https://i.vimeocdn.com/video/…gif',
					'desc_tip'    => true,
					'description' => __( 'GIF animado de Vimeo para mostrar como preview.', 'soundpass-pro-max' ),
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_video_stream_price',
					'label'       => __( 'Precio ver video', 'soundpass-pro-max' ),
					'type'        => 'number',
					'custom_attributes' => [ 'step' => '0.01', 'min' => '0' ],
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_video_dl_price',
					'label'       => __( 'Precio descargar video', 'soundpass-pro-max' ),
					'type'        => 'number',
					'custom_attributes' => [ 'step' => '0.01', 'min' => '0' ],
				] );
				?>
			</div>

			<div class="options_group">
				<p class="form-field"><strong><?php esc_html_e( 'Archivos CDN', 'soundpass-pro-max' ); ?></strong></p>
				<?php
				woocommerce_wp_text_input( [
					'id'          => '_sp_audio_filename',
					'label'       => __( 'Archivo audio en CDN', 'soundpass-pro-max' ),
					'placeholder' => 'mi-cancion.mp3',
					'desc_tip'    => true,
					'description' => __( 'Solo en modo CDN.', 'soundpass-pro-max' ),
				] );

				woocommerce_wp_text_input( [
					'id'          => '_sp_preview_filename',
					'label'       => __( 'Preview en CDN', 'soundpass-pro-max' ),
					'placeholder' => 'mi-cancion-preview.mp3',
					'desc_tip'    => true,
					'description' => __( 'Solo en modo CDN.', 'soundpass-pro-max' ),
				] );
				?>
			</div>

		</div>
		<?php
	}

	public function save_product_meta( int $post_id ): void {
		// Persist product type — prevents WooCommerce from reverting to 'simple'
		if ( isset( $_POST['product-type'] ) &&
			sanitize_text_field( wp_unslash( $_POST['product-type'] ) ) === 'soundpass_track' ) {
			wp_set_object_terms( $post_id, 'soundpass_track', 'product_type' );
		}

		$valid_types  = [ 'stream', 'download', 'both' ];
		$license_type = isset( $_POST['_sp_license_type'] ) ? sanitize_text_field( wp_unslash( $_POST['_sp_license_type'] ) ) : 'stream';
		if ( ! in_array( $license_type, $valid_types, true ) ) {
			$license_type = 'stream';
		}
		$track_id        = isset( $_POST['_sp_track_id'] ) ? absint( $_POST['_sp_track_id'] ) : 0;
		$preview_enabled = isset( $_POST['_sp_preview_enabled'] ) ? 'yes' : 'no';

		// ── Minimum price validation ───────────────────────────────────────
		$stream_price = isset( $_POST['_sp_stream_price'] ) ? floatval( $_POST['_sp_stream_price'] ) : 0;
		$dl_price     = isset( $_POST['_sp_download_price'] ) ? floatval( $_POST['_sp_download_price'] ) : 0;

		if ( $stream_price > 0 && $stream_price < 0.99 ) {
			$stream_price = 0.99;
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-warning is-dismissible"><p>'
					. esc_html__( 'SoundPass: el precio de stream ha sido ajustado al mínimo de €0.99.', 'soundpass-pro-max' )
					. '</p></div>';
			} );
		}

		if ( $dl_price > 0 && $dl_price < 2.99 ) {
			$dl_price = 2.99;
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-warning is-dismissible"><p>'
					. esc_html__( 'SoundPass: el precio de descarga ha sido ajustado al mínimo de €2.99.', 'soundpass-pro-max' )
					. '</p></div>';
			} );
		}

		$audio_filename      = isset( $_POST['_sp_audio_filename'] )    ? sanitize_file_name( wp_unslash( $_POST['_sp_audio_filename'] ) )    : '';
		$preview_filename    = isset( $_POST['_sp_preview_filename'] )  ? sanitize_file_name( wp_unslash( $_POST['_sp_preview_filename'] ) )  : '';
		$bpm                 = isset( $_POST['_sp_bpm'] )               ? absint( $_POST['_sp_bpm'] )                                          : 0;
		$duration            = isset( $_POST['_sp_duration'] )          ? sanitize_text_field( wp_unslash( $_POST['_sp_duration'] ) )          : '';
		$mood                = isset( $_POST['_sp_mood'] )              ? sanitize_text_field( wp_unslash( $_POST['_sp_mood'] ) )              : '';
		$instrument          = isset( $_POST['_sp_instrument'] )        ? sanitize_text_field( wp_unslash( $_POST['_sp_instrument'] ) )        : '';
		$vimeo_id            = isset( $_POST['_sp_vimeo_id'] )          ? sanitize_text_field( wp_unslash( $_POST['_sp_vimeo_id'] ) )          : '';
		$vimeo_gif           = isset( $_POST['_sp_vimeo_gif'] )         ? esc_url_raw( wp_unslash( $_POST['_sp_vimeo_gif'] ) )                 : '';
		$video_stream_price  = isset( $_POST['_sp_video_stream_price'] ) ? floatval( $_POST['_sp_video_stream_price'] )                        : 0;
		$video_dl_price      = isset( $_POST['_sp_video_dl_price'] )    ? floatval( $_POST['_sp_video_dl_price'] )                             : 0;

		update_post_meta( $post_id, '_sp_license_type',       $license_type );
		update_post_meta( $post_id, '_sp_track_id',           $track_id );
		update_post_meta( $post_id, '_sp_preview_enabled',    $preview_enabled );
		update_post_meta( $post_id, '_sp_stream_price',       $stream_price );
		update_post_meta( $post_id, '_sp_download_price',     $dl_price );
		update_post_meta( $post_id, '_sp_audio_filename',     $audio_filename );
		update_post_meta( $post_id, '_sp_preview_filename',   $preview_filename );
		update_post_meta( $post_id, '_sp_bpm',                $bpm );
		update_post_meta( $post_id, '_sp_duration',           $duration );
		update_post_meta( $post_id, '_sp_mood',               $mood );
		update_post_meta( $post_id, '_sp_instrument',         $instrument );
		update_post_meta( $post_id, '_sp_vimeo_id',           $vimeo_id );
		update_post_meta( $post_id, '_sp_vimeo_gif',          $vimeo_gif );
		update_post_meta( $post_id, '_sp_video_stream_price', $video_stream_price );
		update_post_meta( $post_id, '_sp_video_dl_price',     $video_dl_price );
	}

	public function create_licenses_on_order( $order ): void {
		if ( is_int( $order ) || is_string( $order ) ) {
			$order = wc_get_order( (int) $order );
		}
		if ( ! $order ) return;

		$order_id = $order->get_id();

		// Prevent duplicate license creation across both hooks
		if ( $order->get_meta( '_sp_licenses_created' ) ) return;

		$user_id = $order->get_user_id();

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) continue;

			$track_id     = (int) $product->get_meta( '_sp_track_id' );
			$license_type = $product->get_meta( '_sp_license_type' );

			if ( ! $track_id || ! $license_type ) continue;

			if ( $license_type === 'both' ) {
				SoundPass_Licenses::create( $user_id, $order_id, $track_id, 'stream' );
				SoundPass_Licenses::create( $user_id, $order_id, $track_id, 'download' );
			} else {
				SoundPass_Licenses::create( $user_id, $order_id, $track_id, $license_type );
			}
		}

		$order->update_meta_data( '_sp_licenses_created', '1' );
		$order->save();
	}

	public function cart_fragments( array $fragments ): array {
		ob_start();
		?>
		<span class="sp-cart-count"><?php echo esc_html( WC()->cart->get_cart_contents_count() ); ?></span>
		<?php
		$fragments['.sp-cart-count'] = ob_get_clean();

		ob_start();
		include SOUNDPASS_PLUGIN_DIR . 'public/partials/soundpass-cart-items.php';
		$fragments['#sp-cart-items'] = ob_get_clean();

		return $fragments;
	}

	public function cart_item_name( string $name, array $cart_item, string $cart_item_key ): string {
		$product = $cart_item['data'];
		$type    = $product->get_meta( '_sp_license_type' );
		if ( $type ) {
			$labels = [
				'stream'   => __( 'Stream 30 días', 'soundpass-pro-max' ),
				'download' => __( 'Descarga MP3', 'soundpass-pro-max' ),
				'both'     => __( 'Stream + Descarga', 'soundpass-pro-max' ),
			];
			$badge = '<span class="sp-license-badge sp-badge-' . esc_attr( $type ) . '">'
				. esc_html( $labels[ $type ] ?? $type )
				. '</span>';
			$name .= ' ' . $badge;
		}
		return $name;
	}
}

// WC Product class — must exist at hook time
if ( class_exists( 'WC_Product' ) && ! class_exists( 'WC_Product_SoundPass_Track' ) ) {
	class WC_Product_SoundPass_Track extends WC_Product {
		public function get_type(): string { return 'soundpass_track'; }
	}
}
