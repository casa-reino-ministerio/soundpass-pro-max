<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Admin {

	public function enqueue_styles( string $hook ): void {
		wp_enqueue_style(
			'soundpass-admin',
			SOUNDPASS_PLUGIN_URL . 'admin/css/soundpass-admin.css',
			[],
			SOUNDPASS_VERSION
		);
	}

	public function enqueue_scripts( string $hook ): void {
		wp_enqueue_media();
		wp_enqueue_script(
			'soundpass-admin',
			SOUNDPASS_PLUGIN_URL . 'admin/js/soundpass-admin.js',
			[ 'jquery' ],
			SOUNDPASS_VERSION,
			true
		);
		wp_localize_script( 'soundpass-admin', 'spAdmin', [
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'sp_admin_nonce' ),
			'strings' => [
				'select_audio'   => __( 'Seleccionar archivo de audio', 'soundpass-pro-max' ),
				'select_preview' => __( 'Seleccionar preview', 'soundpass-pro-max' ),
				'use_file'       => __( 'Usar este archivo', 'soundpass-pro-max' ),
			],
		] );
	}

	public function add_admin_menu(): void {
		add_submenu_page(
			'edit.php?post_type=sp_track',
			__( 'Ajustes SoundPass', 'soundpass-pro-max' ),
			__( 'Ajustes', 'soundpass-pro-max' ),
			'manage_options',
			'soundpass-settings',
			[ $this, 'render_settings_page' ]
		);

		add_submenu_page(
			'edit.php?post_type=sp_track',
			__( 'Licencias', 'soundpass-pro-max' ),
			__( 'Licencias', 'soundpass-pro-max' ),
			'manage_options',
			'soundpass-licenses',
			[ $this, 'render_licenses_page' ]
		);
	}

	public function add_track_meta_boxes(): void {
		add_meta_box(
			'sp_track_audio',
			__( 'Archivos de Audio', 'soundpass-pro-max' ),
			[ $this, 'render_audio_meta_box' ],
			'sp_track',
			'normal',
			'high'
		);

		add_meta_box(
			'sp_track_details',
			__( 'Detalles del Track', 'soundpass-pro-max' ),
			[ $this, 'render_details_meta_box' ],
			'sp_track',
			'side'
		);

		add_meta_box(
			'sp_track_woo',
			__( 'Producto WooCommerce Vinculado', 'soundpass-pro-max' ),
			[ $this, 'render_woo_meta_box' ],
			'sp_track',
			'side'
		);
	}

	public function render_audio_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'sp_track_meta', 'sp_track_nonce' );
		$audio_file   = get_post_meta( $post->ID, '_sp_audio_file', true );
		$preview_file = get_post_meta( $post->ID, '_sp_preview_file', true );
		$bpm          = get_post_meta( $post->ID, '_sp_bpm', true );
		$key          = get_post_meta( $post->ID, '_sp_key', true );
		$duration     = get_post_meta( $post->ID, '_sp_duration', true );
		?>
		<table class="form-table sp-meta-table">
			<tr>
				<th><label for="sp_audio_file"><?php esc_html_e( 'Archivo MP3 Full', 'soundpass-pro-max' ); ?></label></th>
				<td>
					<input type="text" id="sp_audio_file" name="_sp_audio_file"
						value="<?php echo esc_attr( $audio_file ); ?>" class="regular-text">
					<button type="button" class="button sp-upload-btn" data-target="sp_audio_file">
						<?php esc_html_e( 'Seleccionar', 'soundpass-pro-max' ); ?>
					</button>
					<?php if ( $audio_file ) : ?>
						<audio controls src="<?php echo esc_url( $audio_file ); ?>" style="display:block;margin-top:8px;max-width:100%;"></audio>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><label for="sp_preview_file"><?php esc_html_e( 'Preview (extracto)', 'soundpass-pro-max' ); ?></label></th>
				<td>
					<input type="text" id="sp_preview_file" name="_sp_preview_file"
						value="<?php echo esc_attr( $preview_file ); ?>" class="regular-text">
					<button type="button" class="button sp-upload-btn" data-target="sp_preview_file">
						<?php esc_html_e( 'Seleccionar', 'soundpass-pro-max' ); ?>
					</button>
					<p class="description"><?php esc_html_e( 'Si está vacío se usará el archivo full.', 'soundpass-pro-max' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="sp_duration"><?php esc_html_e( 'Duración (mm:ss)', 'soundpass-pro-max' ); ?></label></th>
				<td><input type="text" id="sp_duration" name="_sp_duration" value="<?php echo esc_attr( $duration ); ?>" placeholder="3:45" class="small-text"></td>
			</tr>
			<tr>
				<th><label for="sp_bpm"><?php esc_html_e( 'BPM', 'soundpass-pro-max' ); ?></label></th>
				<td><input type="number" id="sp_bpm" name="_sp_bpm" value="<?php echo esc_attr( $bpm ); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th><label for="sp_key"><?php esc_html_e( 'Tonalidad', 'soundpass-pro-max' ); ?></label></th>
				<td>
					<select id="sp_key" name="_sp_key">
						<option value=""><?php esc_html_e( '— Seleccionar —', 'soundpass-pro-max' ); ?></option>
						<?php foreach ( $this->musical_keys() as $k ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $key, $k ); ?>><?php echo esc_html( $k ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	public function render_details_meta_box( WP_Post $post ): void {
		$price_stream   = get_post_meta( $post->ID, '_sp_price_stream', true );
		$price_download = get_post_meta( $post->ID, '_sp_price_download', true );
		$price_both     = get_post_meta( $post->ID, '_sp_price_both', true );
		?>
		<p><strong><?php esc_html_e( 'Precios (referencia)', 'soundpass-pro-max' ); ?></strong></p>
		<p>
			<label><?php esc_html_e( 'Stream 30 días', 'soundpass-pro-max' ); ?></label><br>
			<input type="number" step="0.01" name="_sp_price_stream"
				value="<?php echo esc_attr( $price_stream ); ?>" class="small-text"> <?php echo esc_html( get_option( 'woocommerce_currency_symbol', '$' ) ); ?>
		</p>
		<p>
			<label><?php esc_html_e( 'Descarga MP3', 'soundpass-pro-max' ); ?></label><br>
			<input type="number" step="0.01" name="_sp_price_download"
				value="<?php echo esc_attr( $price_download ); ?>" class="small-text"> <?php echo esc_html( get_option( 'woocommerce_currency_symbol', '$' ) ); ?>
		</p>
		<p>
			<label><?php esc_html_e( 'Stream + Descarga', 'soundpass-pro-max' ); ?></label><br>
			<input type="number" step="0.01" name="_sp_price_both"
				value="<?php echo esc_attr( $price_both ); ?>" class="small-text"> <?php echo esc_html( get_option( 'woocommerce_currency_symbol', '$' ) ); ?>
		</p>
		<?php
	}

	public function render_woo_meta_box( WP_Post $post ): void {
		$linked = get_post_meta( $post->ID, '_sp_woo_product_ids', true );
		?>
		<p><?php esc_html_e( 'Productos WooCommerce que venden este track:', 'soundpass-pro-max' ); ?></p>
		<?php
		if ( $linked ) {
			$ids = array_filter( array_map( 'absint', explode( ',', $linked ) ) );
			foreach ( $ids as $pid ) {
				$p = wc_get_product( $pid );
				if ( $p ) {
					echo '<p><a href="' . esc_url( get_edit_post_link( $pid ) ) . '">' . esc_html( $p->get_name() ) . '</a></p>';
				}
			}
		} else {
			echo '<p><em>' . esc_html__( 'Ninguno aún. Crea un producto WooCommerce tipo "SoundPass Track" e indica el ID de este track.', 'soundpass-pro-max' ) . '</em></p>';
		}
	}

	public function save_track_meta( int $post_id ): void {
		if ( ! isset( $_POST['sp_track_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sp_track_nonce'] ) ), 'sp_track_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;

		$fields = [
			'_sp_audio_file'    => 'esc_url_raw',
			'_sp_preview_file'  => 'esc_url_raw',
			'_sp_duration'      => 'sanitize_text_field',
			'_sp_bpm'           => 'absint',
			'_sp_key'           => 'sanitize_text_field',
			'_sp_price_stream'  => 'floatval',
			'_sp_price_download'=> 'floatval',
			'_sp_price_both'    => 'floatval',
		];

		foreach ( $fields as $meta_key => $sanitizer ) {
			if ( isset( $_POST[ $meta_key ] ) ) {
				$value = call_user_func( $sanitizer, wp_unslash( $_POST[ $meta_key ] ) );
				update_post_meta( $post_id, $meta_key, $value );
			}
		}
	}

	public function track_columns( array $columns ): array {
		unset( $columns['id'] );
		$new = [];
		foreach ( $columns as $key => $label ) {
			if ( $key === 'id' ) continue;
			$new[ $key ] = $label;
			if ( $key === 'title' ) {
				$new['sp_cover']    = __( 'Cover', 'soundpass-pro-max' );
				$new['sp_duration'] = __( 'Duración', 'soundpass-pro-max' );
				$new['sp_bpm']      = 'BPM';
				$new['sp_audio']    = __( 'Audio', 'soundpass-pro-max' );
			}
		}
		return $new;
	}

	public function track_column_data( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'sp_cover':
				echo get_the_post_thumbnail( $post_id, [ 50, 50 ] );
				break;
			case 'sp_duration':
				echo esc_html( get_post_meta( $post_id, '_sp_duration', true ) ?: '—' );
				break;
			case 'sp_bpm':
				echo esc_html( get_post_meta( $post_id, '_sp_bpm', true ) ?: '—' );
				break;
			case 'sp_audio':
				$url = get_post_meta( $post_id, '_sp_audio_file', true );
				if ( $url ) {
					echo '<audio controls src="' . esc_url( $url ) . '" style="height:28px;max-width:160px;"></audio>';
				} else {
					echo '<em>' . esc_html__( 'Sin archivo', 'soundpass-pro-max' ) . '</em>';
				}
				break;
		}
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;

		if ( isset( $_POST['sp_save_settings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'sp_settings' ) ) {
			$this->save_settings();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Ajustes guardados.', 'soundpass-pro-max' ) . '</p></div>';
		}

		include SOUNDPASS_PLUGIN_DIR . 'admin/partials/soundpass-admin-settings.php';
	}

	public function render_licenses_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		include SOUNDPASS_PLUGIN_DIR . 'admin/partials/soundpass-admin-licenses.php';
	}

	private function save_settings(): void {
		$fields = [
			'sp_accent_color'     => 'sanitize_hex_color',
			'sp_player_position'  => 'sanitize_text_field',
			'sp_preview_seconds'  => 'absint',
			'sp_stream_days'      => 'absint',
			'sp_download_limit'   => 'absint',
			'sp_checkout_page'    => 'absint',
			'sp_my_licenses_page' => 'absint',
			// CDN storage
			'sp_storage_mode'     => 'sanitize_text_field',
			'sp_cdn_base_url'     => 'esc_url_raw',
			'sp_cdn_prefix'       => 'sanitize_text_field',
		];
		foreach ( $fields as $key => $cb ) {
			if ( isset( $_POST[ $key ] ) ) {
				update_option( $key, call_user_func( $cb, wp_unslash( $_POST[ $key ] ) ) );
			}
		}
	}

	private function musical_keys(): array {
		return [ 'C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B',
				 'Cm', 'C#m', 'Dm', 'D#m', 'Em', 'Fm', 'F#m', 'Gm', 'G#m', 'Am', 'A#m', 'Bm' ];
	}
}
