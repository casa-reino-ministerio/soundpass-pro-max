<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap sp-admin-wrap">
	<h1 class="sp-admin-title">
		<span class="dashicons dashicons-format-audio"></span>
		<?php esc_html_e( 'SoundPass Pro Max — Ajustes', 'soundpass-pro-max' ); ?>
	</h1>

	<form method="post" action="">
		<?php wp_nonce_field( 'sp_settings' ); ?>

		<div class="sp-settings-grid">
			<script>
			(function(){
				function toggleCdnRows(){
					var mode = document.getElementById('sp_storage_mode').value;
					document.querySelectorAll('.sp-cdn-row').forEach(function(r){
						r.style.display = mode === 'cdn' ? '' : 'none';
					});
				}
				document.addEventListener('DOMContentLoaded', function(){
					toggleCdnRows();
					document.getElementById('sp_storage_mode').addEventListener('change', toggleCdnRows);
				});
			})();
			</script>

			<!-- Player -->
			<div class="sp-card">
				<h2><?php esc_html_e( 'Reproductor', 'soundpass-pro-max' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Color de acento', 'soundpass-pro-max' ); ?></th>
						<td>
							<input type="color" name="sp_accent_color"
								value="<?php echo esc_attr( get_option( 'sp_accent_color', '#e63946' ) ); ?>">
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Posición del player', 'soundpass-pro-max' ); ?></th>
						<td>
							<select name="sp_player_position">
								<option value="bottom" <?php selected( get_option( 'sp_player_position' ), 'bottom' ); ?>>
									<?php esc_html_e( 'Abajo (sticky)', 'soundpass-pro-max' ); ?>
								</option>
								<option value="top" <?php selected( get_option( 'sp_player_position' ), 'top' ); ?>>
									<?php esc_html_e( 'Arriba (sticky)', 'soundpass-pro-max' ); ?>
								</option>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Duración del preview (seg)', 'soundpass-pro-max' ); ?></th>
						<td>
							<input type="number" name="sp_preview_seconds" min="10" max="120"
								value="<?php echo esc_attr( get_option( 'sp_preview_seconds', 30 ) ); ?>"
								class="small-text">
						</td>
					</tr>
				</table>
			</div>

			<!-- Licencias -->
			<div class="sp-card">
				<h2><?php esc_html_e( 'Licencias', 'soundpass-pro-max' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Días de acceso stream', 'soundpass-pro-max' ); ?></th>
						<td>
							<input type="number" name="sp_stream_days" min="1" max="365"
								value="<?php echo esc_attr( get_option( 'sp_stream_days', 30 ) ); ?>"
								class="small-text">
							<p class="description"><?php esc_html_e( 'Días de validez de las licencias de stream.', 'soundpass-pro-max' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Límite de descargas', 'soundpass-pro-max' ); ?></th>
						<td>
							<input type="number" name="sp_download_limit" min="1" max="99"
								value="<?php echo esc_attr( get_option( 'sp_download_limit', 3 ) ); ?>"
								class="small-text">
							<p class="description"><?php esc_html_e( 'Número máximo de veces que se puede descargar el MP3 por licencia.', 'soundpass-pro-max' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<!-- Páginas -->
			<div class="sp-card">
				<h2><?php esc_html_e( 'Páginas', 'soundpass-pro-max' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Página Mis Licencias', 'soundpass-pro-max' ); ?></th>
						<td>
							<?php
							wp_dropdown_pages( [
								'name'              => 'sp_my_licenses_page',
								'selected'          => get_option( 'sp_my_licenses_page' ),
								'show_option_none'  => __( '— Seleccionar —', 'soundpass-pro-max' ),
								'option_none_value' => '',
							] );
							?>
							<p class="description"><?php esc_html_e( 'Página donde los usuarios ven sus licencias activas.', 'soundpass-pro-max' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

		<!-- Almacenamiento de Audio -->
			<div class="sp-card sp-card--full">
				<h2><?php esc_html_e( 'Almacenamiento de Audio', 'soundpass-pro-max' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Modo de almacenamiento', 'soundpass-pro-max' ); ?></th>
						<td>
							<select name="sp_storage_mode" id="sp_storage_mode">
								<option value="local" <?php selected( get_option( 'sp_storage_mode', 'local' ), 'local' ); ?>>
									<?php esc_html_e( 'Local (Bluehost)', 'soundpass-pro-max' ); ?>
								</option>
								<option value="cdn" <?php selected( get_option( 'sp_storage_mode', 'local' ), 'cdn' ); ?>>
									<?php esc_html_e( 'CDN Externo', 'soundpass-pro-max' ); ?>
								</option>
							</select>
							<p class="description"><?php esc_html_e( 'Local para desarrollo/pruebas, CDN para producción.', 'soundpass-pro-max' ); ?></p>
						</td>
					</tr>
					<tr class="sp-cdn-row">
						<th><label for="sp_cdn_base_url"><?php esc_html_e( 'URL base del CDN', 'soundpass-pro-max' ); ?></label></th>
						<td>
							<input type="url" id="sp_cdn_base_url" name="sp_cdn_base_url"
								value="<?php echo esc_attr( get_option( 'sp_cdn_base_url', '' ) ); ?>"
								placeholder="https://tu-bucket.r2.dev/audio/"
								class="regular-text">
							<p class="description"><?php esc_html_e( 'Solo necesario en modo CDN. Ej: Cloudflare R2 o Bunny.net.', 'soundpass-pro-max' ); ?></p>
						</td>
					</tr>
					<tr class="sp-cdn-row">
						<th><label for="sp_cdn_prefix"><?php esc_html_e( 'Prefijo de carpeta en CDN', 'soundpass-pro-max' ); ?></label></th>
						<td>
							<input type="text" id="sp_cdn_prefix" name="sp_cdn_prefix"
								value="<?php echo esc_attr( get_option( 'sp_cdn_prefix', '' ) ); ?>"
								placeholder="soundpass/"
								class="regular-text">
							<p class="description"><?php esc_html_e( 'Opcional. Se antepone al nombre de archivo.', 'soundpass-pro-max' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

		</div>

		<p class="submit">
			<button type="submit" name="sp_save_settings" class="button button-primary button-large">
				<?php esc_html_e( 'Guardar Ajustes', 'soundpass-pro-max' ); ?>
			</button>
		</p>
	</form>
</div>
