<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SoundPass_Shortcodes {

	public function register(): void {
		add_shortcode( 'soundpass_my_licenses', [ $this, 'my_licenses' ] );
		add_shortcode( 'soundpass_track',       [ $this, 'track_card' ] );
		add_shortcode( 'soundpass_catalog',     [ $this, 'catalog' ] );
		add_shortcode( 'soundpass_playlist',    [ $this, 'playlist' ] );
		add_shortcode( 'soundpass_featured',    [ $this, 'featured' ] );
		add_shortcode( 'soundpass_video',       [ $this, 'video_card' ] );
	}

	/* ── [soundpass_my_licenses] ───────────────────────────── */
	public function my_licenses(): string {
		if ( ! is_user_logged_in() ) {
			return '<p class="sp-notice">'
				. sprintf(
					wp_kses(
						/* translators: %s login URL */
						__( '<a href="%s">Inicia sesión</a> para ver tus licencias.', 'soundpass-pro-max' ),
						[ 'a' => [ 'href' => [] ] ]
					),
					esc_url( wp_login_url( get_permalink() ) )
				)
				. '</p>';
		}

		$licenses = SoundPass_Licenses::get_all_by_user( get_current_user_id() );

		ob_start();
		if ( empty( $licenses ) ) {
			echo '<p class="sp-notice">' . esc_html__( 'Aún no tienes licencias. ¡Explora el catálogo!', 'soundpass-pro-max' ) . '</p>';
		} else {
			$download_limit = (int) get_option( 'sp_download_limit', 3 );
			?>
			<div class="sp-my-licenses">
				<h2><?php esc_html_e( 'Mis Licencias', 'soundpass-pro-max' ); ?></h2>
				<div class="sp-licenses-grid">
					<?php foreach ( $licenses as $lic ) :
						$expired  = $lic->expires_at && strtotime( $lic->expires_at ) < time();
						$track_id = (int) $lic->track_id;
					?>
					<div class="sp-license-card <?php echo $expired ? 'sp-license-card--expired' : ''; ?>">
						<div class="sp-license-card__cover">
							<?php echo get_the_post_thumbnail( $track_id, 'thumbnail' ); ?>
						</div>
						<div class="sp-license-card__body">
							<h3 class="sp-license-card__title">
								<a href="<?php echo esc_url( get_permalink( $track_id ) ); ?>">
									<?php echo esc_html( $lic->track_title ?: __( 'Track', 'soundpass-pro-max' ) ); ?>
								</a>
							</h3>

							<?php if ( $lic->license_type === 'stream' ) : ?>
								<span class="sp-badge sp-badge-stream"><?php esc_html_e( 'Stream', 'soundpass-pro-max' ); ?></span>
								<?php if ( $expired ) : ?>
									<span class="sp-license-status sp-license-status--expired">
										<?php esc_html_e( 'Expirada', 'soundpass-pro-max' ); ?>
									</span>
								<?php else : ?>
									<span class="sp-license-status">
										<?php echo esc_html( sprintf(
											/* translators: date */
											__( 'Válida hasta %s', 'soundpass-pro-max' ),
											wp_date( 'd/m/Y', strtotime( $lic->expires_at ) )
										) ); ?>
									</span>
									<button class="sp-play-preview sp-btn-stream"
										data-sp-stream="<?php echo esc_attr( $track_id ); ?>">
										<svg viewBox="0 0 24 24" width="16" height="16"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
										<?php esc_html_e( 'Escuchar', 'soundpass-pro-max' ); ?>
									</button>
								<?php endif; ?>

							<?php elseif ( $lic->license_type === 'download' ) : ?>
								<span class="sp-badge sp-badge-download"><?php esc_html_e( 'Descarga MP3', 'soundpass-pro-max' ); ?></span>
								<span class="sp-license-status">
									<?php echo esc_html( sprintf(
										/* translators: current / max */
										__( '%1$d / %2$d descargas usadas', 'soundpass-pro-max' ),
										(int) $lic->download_count,
										$download_limit
									) ); ?>
								</span>
								<?php if ( (int) $lic->download_count < $download_limit ) : ?>
									<button class="sp-btn-download sp-add-to-cart"
										data-sp-download="<?php echo esc_attr( $track_id ); ?>">
										<svg viewBox="0 0 24 24" width="16" height="16"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor"/></svg>
										<?php esc_html_e( 'Descargar MP3', 'soundpass-pro-max' ); ?>
									</button>
								<?php else : ?>
									<span class="sp-license-status sp-license-status--expired">
										<?php esc_html_e( 'Límite de descargas alcanzado', 'soundpass-pro-max' ); ?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php
		}
		return ob_get_clean();
	}

	/* ── [soundpass_track id="123"] ────────────────────────── */
	public function track_card( array $atts ): string {
		$atts    = shortcode_atts( [ 'id' => 0 ], $atts );
		$post_id = absint( $atts['id'] );
		if ( ! $post_id ) return '';

		$post = get_post( $post_id );
		if ( ! $post || $post->post_type !== 'sp_track' ) return '';

		ob_start();
		$this->render_track_card( $post_id );
		return ob_get_clean();
	}

	/* ── [soundpass_catalog genre="worship" limit="12"] ─────── */
	public function catalog( array $atts ): string {
		$atts = shortcode_atts( [
			'genre'   => '',
			'artist'  => '',
			'limit'   => 12,
			'columns' => 3,
		], $atts );

		$args = [
			'post_type'      => 'sp_track',
			'posts_per_page' => absint( $atts['limit'] ),
			'post_status'    => 'publish',
		];

		$tax_query = [];
		if ( $atts['genre'] ) {
			$tax_query[] = [ 'taxonomy' => 'sp_genre', 'field' => 'slug', 'terms' => sanitize_text_field( $atts['genre'] ) ];
		}
		if ( $atts['artist'] ) {
			$tax_query[] = [ 'taxonomy' => 'sp_artist', 'field' => 'slug', 'terms' => sanitize_text_field( $atts['artist'] ) ];
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query;
		}

		$tracks = get_posts( $args );
		if ( ! $tracks ) return '<p class="sp-notice">' . esc_html__( 'No hay tracks disponibles.', 'soundpass-pro-max' ) . '</p>';

		ob_start();
		echo '<div class="sp-catalog sp-catalog--cols-' . absint( $atts['columns'] ) . '">';
		foreach ( $tracks as $t ) {
			$this->render_track_card( $t->ID );
		}
		echo '</div>';
		return ob_get_clean();
	}

	/* ── [soundpass_playlist genre="worship" limit="20" orderby="date"] ── */
	public function playlist( array $atts ): string {
		$atts = shortcode_atts( [
			'genre'   => '',
			'artist'  => '',
			'limit'   => 20,
			'orderby' => 'date',
		], $atts );

		$args = [
			'post_type'      => 'sp_track',
			'posts_per_page' => absint( $atts['limit'] ),
			'post_status'    => 'publish',
			'orderby'        => sanitize_text_field( $atts['orderby'] ),
			'order'          => 'DESC',
		];

		$tax_query = [];
		if ( $atts['genre'] ) {
			$tax_query[] = [ 'taxonomy' => 'sp_genre', 'field' => 'slug', 'terms' => sanitize_text_field( $atts['genre'] ) ];
		}
		if ( $atts['artist'] ) {
			$tax_query[] = [ 'taxonomy' => 'sp_artist', 'field' => 'slug', 'terms' => sanitize_text_field( $atts['artist'] ) ];
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query;
		}

		$tracks = get_posts( $args );
		if ( ! $tracks ) {
			return '<p class="sp-notice">' . esc_html__( 'No hay tracks disponibles.', 'soundpass-pro-max' ) . '</p>';
		}

		ob_start();
		echo '<div class="sp-playlist">';
		foreach ( $tracks as $idx => $t ) {
			$this->render_playlist_row( $t->ID, $idx + 1 );
		}
		echo '</div>';
		return ob_get_clean();
	}

	/* ── [soundpass_featured id="123"] ─────────────────────── */
	public function featured( array $atts ): string {
		$atts    = shortcode_atts( [ 'id' => 0 ], $atts );
		$post_id = absint( $atts['id'] );
		if ( ! $post_id ) return '';

		$post = get_post( $post_id );
		if ( ! $post || $post->post_type !== 'sp_track' ) return '';

		$title    = get_the_title( $post_id );
		$thumb    = get_the_post_thumbnail_url( $post_id, 'large' );
		$duration = get_post_meta( $post_id, '_sp_duration', true );
		$bpm      = get_post_meta( $post_id, '_sp_bpm', true );
		$mood     = get_post_meta( $post_id, '_sp_mood', true );

		$terms  = get_the_terms( $post_id, 'sp_artist' );
		$artist = ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';

		$genre_terms = get_the_terms( $post_id, 'sp_genre' );
		$genres      = is_array( $genre_terms ) ? wp_list_pluck( $genre_terms, 'name' ) : [];

		$woo_products = class_exists( 'WooCommerce' ) ? get_posts( [
			'post_type'      => 'product',
			'posts_per_page' => 5,
			'meta_query'     => [ [ 'key' => '_sp_track_id', 'value' => $post_id ] ],
		] ) : [];

		$share_url = add_query_arg( 'sp_auto_preview', $post_id, get_permalink( $post_id ) );

		ob_start();
		?>
		<div class="sp-featured" data-track-id="<?php echo esc_attr( $post_id ); ?>">
			<div class="sp-featured__cover">
				<?php if ( $thumb ) : ?>
					<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
				<?php else : ?>
					<div class="sp-featured__cover-placeholder">
						<svg viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" fill="currentColor"/></svg>
					</div>
				<?php endif; ?>
			</div>

			<div class="sp-featured__body">
				<div class="sp-featured__header">
					<div class="sp-featured__meta-top">
						<?php foreach ( $genres as $g ) : ?>
							<span class="sp-featured__genre"><?php echo esc_html( $g ); ?></span>
						<?php endforeach; ?>
					</div>
					<h2 class="sp-featured__title"><?php echo esc_html( $title ); ?></h2>
					<?php if ( $artist ) : ?>
						<p class="sp-featured__artist"><?php echo esc_html( $artist ); ?></p>
					<?php endif; ?>
				</div>

				<!-- Waveform area -->
				<div class="sp-featured__waveform" id="sp-featured-waveform-<?php echo esc_attr( $post_id ); ?>">
					<button class="sp-featured__play-btn"
						data-sp-preview="<?php echo esc_attr( $post_id ); ?>"
						aria-label="<?php esc_attr_e( 'Preview', 'soundpass-pro-max' ); ?>">
						<svg class="sp-icon-play-lg" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
					</button>
					<div class="sp-featured__waveform-bars" aria-hidden="true">
						<?php for ( $i = 0; $i < 60; $i++ ) : ?>
							<span class="sp-waveform-bar" style="height:<?php echo esc_attr( (string) ( 15 + wp_rand( 0, 85 ) ) ); ?>%"></span>
						<?php endfor; ?>
					</div>
				</div>

				<!-- Track meta -->
				<div class="sp-featured__info-row">
					<?php if ( $duration ) : ?>
						<span class="sp-featured__info-item">
							<svg viewBox="0 0 24 24" width="14" height="14"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z" fill="currentColor"/></svg>
							<?php echo esc_html( $duration ); ?>
						</span>
					<?php endif; ?>
					<?php if ( $bpm ) : ?>
						<span class="sp-featured__info-item"><?php echo esc_html( $bpm ); ?> BPM</span>
					<?php endif; ?>
					<?php if ( $mood ) : ?>
						<span class="sp-featured__info-item"><?php echo esc_html( $mood ); ?></span>
					<?php endif; ?>
				</div>

				<!-- Buy buttons -->
				<?php if ( $woo_products ) : ?>
					<div class="sp-featured__actions">
						<?php foreach ( $woo_products as $p ) :
							$product      = wc_get_product( $p->ID );
							if ( ! $product ) continue;
							$license_type = $product->get_meta( '_sp_license_type' );
							$type_labels  = [
								'stream'   => __( 'Stream 30 días', 'soundpass-pro-max' ),
								'download' => __( 'Descargar MP3', 'soundpass-pro-max' ),
								'both'     => __( 'Stream + MP3', 'soundpass-pro-max' ),
							];
							$is_download = in_array( $license_type, [ 'download', 'both' ], true );
						?>
						<button class="sp-add-to-cart <?php echo $is_download ? 'sp-add-to-cart--download' : ''; ?>"
							data-sp-add-to-cart="<?php echo esc_attr( $p->ID ); ?>"
							data-sp-track-id="<?php echo esc_attr( $post_id ); ?>">
							<?php if ( $is_download ) : ?>
								<svg viewBox="0 0 24 24" width="16" height="16"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor"/></svg>
							<?php else : ?>
								<svg viewBox="0 0 24 24" width="16" height="16"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
							<?php endif; ?>
							<?php echo esc_html( $type_labels[ $license_type ] ?? __( 'Comprar', 'soundpass-pro-max' ) ); ?>
							&mdash; <?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?>
						</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<!-- Share -->
				<div class="sp-share">
					<button class="sp-share__toggle" aria-label="<?php esc_attr_e( 'Compartir', 'soundpass-pro-max' ); ?>"
						data-share-url="<?php echo esc_url( $share_url ); ?>"
						data-share-title="<?php echo esc_attr( $title ); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92 1.61 0 2.92-1.31 2.92-2.92s-1.31-2.92-2.92-2.92z" fill="currentColor"/></svg>
						<?php esc_html_e( 'Compartir', 'soundpass-pro-max' ); ?>
					</button>
					<div class="sp-share__menu" hidden>
						<?php echo $this->share_links( $share_url, $title ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ── [soundpass_video id="123"] ────────────────────────── */
	public function video_card( array $atts ): string {
		$atts    = shortcode_atts( [ 'id' => 0 ], $atts );
		$post_id = absint( $atts['id'] );
		if ( ! $post_id ) return '';

		if ( ! class_exists( 'WooCommerce' ) ) return '';

		$post = get_post( $post_id );
		if ( ! $post || $post->post_type !== 'sp_track' ) return '';

		// Look for linked WC product with Vimeo data
		$woo_products = get_posts( [
			'post_type'      => 'product',
			'posts_per_page' => 1,
			'meta_query'     => [
				[ 'key' => '_sp_track_id', 'value' => $post_id ],
				[ 'key' => '_sp_vimeo_id', 'compare' => 'EXISTS' ],
			],
		] );

		if ( ! $woo_products ) return '';

		$product       = wc_get_product( $woo_products[0]->ID );
		if ( ! $product ) return '';

		$vimeo_id       = sanitize_text_field( $product->get_meta( '_sp_vimeo_id' ) );
		$vimeo_gif      = esc_url( $product->get_meta( '_sp_vimeo_gif' ) );
		$stream_price   = (float) $product->get_meta( '_sp_video_stream_price' );
		$dl_price       = (float) $product->get_meta( '_sp_video_dl_price' );
		$title          = get_the_title( $post_id );

		if ( ! $vimeo_id ) return '';

		$user_id        = get_current_user_id();
		$has_license    = $user_id && SoundPass_Licenses::get_user_license( $user_id, $post_id, 'stream' );

		ob_start();
		?>
		<div class="sp-video-card" data-vimeo-id="<?php echo esc_attr( $vimeo_id ); ?>" data-track-id="<?php echo esc_attr( $post_id ); ?>">
			<div class="sp-video-card__thumb">
				<?php if ( $vimeo_gif ) : ?>
					<img src="<?php echo esc_url( $vimeo_gif ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" class="sp-video-card__gif">
				<?php else : ?>
					<div class="sp-video-card__placeholder">
						<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
					</div>
				<?php endif; ?>

				<?php if ( $has_license ) : ?>
					<button class="sp-video-card__play sp-video-play-btn"
						data-vimeo="<?php echo esc_attr( $vimeo_id ); ?>"
						aria-label="<?php esc_attr_e( 'Ver video', 'soundpass-pro-max' ); ?>">
						<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
					</button>
				<?php else : ?>
					<div class="sp-video-card__lock">
						<svg viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z" fill="currentColor"/></svg>
						<span><?php esc_html_e( 'Acceso con licencia', 'soundpass-pro-max' ); ?></span>
					</div>
				<?php endif; ?>
			</div>

			<div class="sp-video-card__info">
				<h3 class="sp-video-card__title">
					<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( $title ); ?></a>
				</h3>
				<?php if ( ! $has_license ) : ?>
					<div class="sp-video-card__prices">
						<?php if ( $stream_price > 0 ) : ?>
							<span class="sp-video-card__price">
								<?php esc_html_e( 'Ver:', 'soundpass-pro-max' ); ?>
								<?php echo wp_kses_post( wc_price( $stream_price ) ); ?>
							</span>
						<?php endif; ?>
						<?php if ( $dl_price > 0 ) : ?>
							<span class="sp-video-card__price">
								<?php esc_html_e( 'Descargar:', 'soundpass-pro-max' ); ?>
								<?php echo wp_kses_post( wc_price( $dl_price ) ); ?>
							</span>
						<?php endif; ?>
					</div>
					<button class="sp-add-to-cart sp-video-card__buy"
						data-sp-add-to-cart="<?php echo esc_attr( $woo_products[0]->ID ); ?>"
						data-sp-track-id="<?php echo esc_attr( $post_id ); ?>">
						<?php esc_html_e( 'Comprar acceso', 'soundpass-pro-max' ); ?>
					</button>
				<?php endif; ?>
			</div>

			<!-- Vimeo embed modal (hidden until play click) -->
			<div class="sp-video-modal" hidden role="dialog" aria-label="<?php echo esc_attr( $title ); ?>">
				<button class="sp-video-modal__close" aria-label="<?php esc_attr_e( 'Cerrar video', 'soundpass-pro-max' ); ?>">
					<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="currentColor"/></svg>
				</button>
				<div class="sp-video-modal__embed">
					<iframe src="" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ── Playlist row ───────────────────────────────────────── */
	private function render_playlist_row( int $track_id, int $number ): void {
		$title    = get_the_title( $track_id );
		$thumb    = get_the_post_thumbnail_url( $track_id, 'thumbnail' );
		$duration = get_post_meta( $track_id, '_sp_duration', true );
		$bpm      = get_post_meta( $track_id, '_sp_bpm', true );
		$mood     = get_post_meta( $track_id, '_sp_mood', true );

		$terms  = get_the_terms( $track_id, 'sp_artist' );
		$artist = ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';

		$woo_products = class_exists( 'WooCommerce' ) ? get_posts( [
			'post_type'      => 'product',
			'posts_per_page' => 3,
			'meta_query'     => [ [ 'key' => '_sp_track_id', 'value' => $track_id ] ],
		] ) : [];

		$share_url = add_query_arg( 'sp_auto_preview', $track_id, get_permalink( $track_id ) );
		?>
		<div class="sp-playlist__row" data-track-id="<?php echo esc_attr( $track_id ); ?>">
			<span class="sp-playlist__num"><?php echo esc_html( (string) $number ); ?></span>

			<button class="sp-playlist__play"
				data-sp-preview="<?php echo esc_attr( $track_id ); ?>"
				aria-label="<?php esc_attr_e( 'Preview', 'soundpass-pro-max' ); ?>">
				<svg class="sp-icon-play-sm" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
				<svg class="sp-icon-pause-sm" viewBox="0 0 24 24" hidden><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z" fill="currentColor"/></svg>
			</button>

			<?php if ( $thumb ) : ?>
				<img src="<?php echo esc_url( $thumb ); ?>" alt="" class="sp-playlist__thumb" loading="lazy" width="40" height="40">
			<?php else : ?>
				<div class="sp-playlist__thumb sp-playlist__thumb--empty">
					<svg viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" fill="currentColor"/></svg>
				</div>
			<?php endif; ?>

			<div class="sp-playlist__info">
				<a href="<?php echo esc_url( get_permalink( $track_id ) ); ?>" class="sp-playlist__title">
					<?php echo esc_html( $title ); ?>
				</a>
				<?php if ( $artist ) : ?>
					<span class="sp-playlist__artist"><?php echo esc_html( $artist ); ?></span>
				<?php endif; ?>
			</div>

			<div class="sp-playlist__tags">
				<?php if ( $mood ) echo '<span class="sp-playlist__tag">' . esc_html( $mood ) . '</span>'; ?>
				<?php if ( $bpm )  echo '<span class="sp-playlist__tag">' . esc_html( $bpm ) . ' BPM</span>'; ?>
			</div>

			<span class="sp-playlist__duration"><?php echo esc_html( $duration ?: '—' ); ?></span>

			<?php if ( $woo_products ) : ?>
				<div class="sp-playlist__buy">
					<?php foreach ( $woo_products as $p ) :
						$product      = wc_get_product( $p->ID );
						if ( ! $product ) continue;
						$license_type = $product->get_meta( '_sp_license_type' );
						$icon = ( in_array( $license_type, [ 'download', 'both' ], true ) )
							? '<svg viewBox="0 0 24 24" width="13" height="13"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor"/></svg>'
							: '<svg viewBox="0 0 24 24" width="13" height="13"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>';
					?>
					<button class="sp-playlist__btn-buy sp-add-to-cart"
						data-sp-add-to-cart="<?php echo esc_attr( $p->ID ); ?>"
						data-sp-track-id="<?php echo esc_attr( $track_id ); ?>">
						<?php echo wp_kses( $icon, [ 'svg' => [ 'viewBox' => [], 'width' => [], 'height' => [] ], 'path' => [ 'd' => [], 'fill' => [] ] ] ); ?>
						<?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?>
					</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<!-- Share -->
			<div class="sp-share sp-playlist__share">
				<button class="sp-share__toggle"
					aria-label="<?php esc_attr_e( 'Compartir', 'soundpass-pro-max' ); ?>"
					data-share-url="<?php echo esc_url( $share_url ); ?>"
					data-share-title="<?php echo esc_attr( $title ); ?>">
					<svg viewBox="0 0 24 24" width="16" height="16"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92 1.61 0 2.92-1.31 2.92-2.92s-1.31-2.92-2.92-2.92z" fill="currentColor"/></svg>
				</button>
				<div class="sp-share__menu" hidden>
					<?php echo $this->share_links( $share_url, $title ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/* ── Shared track card renderer ─────────────────────────── */
	private function render_track_card( int $track_id ): void {
		$title    = get_the_title( $track_id );
		$artist   = '';
		$terms    = get_the_terms( $track_id, 'sp_artist' );
		if ( is_array( $terms ) ) $artist = $terms[0]->name ?? '';

		$duration  = get_post_meta( $track_id, '_sp_duration', true );
		$bpm       = get_post_meta( $track_id, '_sp_bpm', true );
		$thumb     = get_the_post_thumbnail_url( $track_id, 'medium' );
		$share_url = add_query_arg( 'sp_auto_preview', $track_id, get_permalink( $track_id ) );

		$woo_products = class_exists( 'WooCommerce' ) ? get_posts( [
			'post_type'      => 'product',
			'posts_per_page' => 5,
			'meta_query'     => [ [ 'key' => '_sp_track_id', 'value' => $track_id ] ],
		] ) : [];
		?>
		<div class="sp-track-card" data-track-id="<?php echo esc_attr( $track_id ); ?>">
			<div class="sp-track-card__artwork">
				<?php if ( $thumb ) : ?>
					<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
				<?php else : ?>
					<div class="sp-track-card__artwork-placeholder">
						<svg viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z" fill="currentColor"/></svg>
					</div>
				<?php endif; ?>
				<button class="sp-track-card__play-overlay sp-play-preview"
					data-sp-preview="<?php echo esc_attr( $track_id ); ?>"
					aria-label="<?php esc_attr_e( 'Preview', 'soundpass-pro-max' ); ?>">
					<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
				</button>
			</div>

			<div class="sp-track-card__info">
				<a href="<?php echo esc_url( get_permalink( $track_id ) ); ?>" class="sp-track-card__title">
					<?php echo esc_html( $title ); ?>
				</a>
				<?php if ( $artist ) : ?>
					<span class="sp-track-card__artist"><?php echo esc_html( $artist ); ?></span>
				<?php endif; ?>
				<div class="sp-track-card__meta">
					<?php if ( $duration ) echo '<span>' . esc_html( $duration ) . '</span>'; ?>
					<?php if ( $bpm )      echo '<span>' . esc_html( $bpm ) . ' BPM</span>'; ?>
				</div>
			</div>

			<?php if ( $woo_products ) : ?>
				<div class="sp-track-card__actions">
					<?php foreach ( $woo_products as $p ) :
						$product      = wc_get_product( $p->ID );
						if ( ! $product ) continue;
						$license_type = $product->get_meta( '_sp_license_type' );
						$type_label   = [
							'stream'   => __( 'Stream', 'soundpass-pro-max' ),
							'download' => __( 'Descarga', 'soundpass-pro-max' ),
							'both'     => __( 'Stream+MP3', 'soundpass-pro-max' ),
						];
					?>
					<button class="sp-add-to-cart"
						data-sp-add-to-cart="<?php echo esc_attr( $p->ID ); ?>"
						data-sp-track-id="<?php echo esc_attr( $track_id ); ?>">
						<?php echo esc_html( $type_label[ $license_type ] ?? __( 'Comprar', 'soundpass-pro-max' ) ); ?>
						— <?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?>
					</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<!-- Share -->
			<div class="sp-share sp-track-card__share">
				<button class="sp-share__toggle"
					aria-label="<?php esc_attr_e( 'Compartir', 'soundpass-pro-max' ); ?>"
					data-share-url="<?php echo esc_url( $share_url ); ?>"
					data-share-title="<?php echo esc_attr( $title ); ?>">
					<svg viewBox="0 0 24 24" width="16" height="16"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92 1.61 0 2.92-1.31 2.92-2.92s-1.31-2.92-2.92-2.92z" fill="currentColor"/></svg>
				</button>
				<div class="sp-share__menu" hidden>
					<?php echo $this->share_links( $share_url, $title ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/* ── Share links HTML ───────────────────────────────────── */
	private function share_links( string $url, string $title ): string {
		$encoded_url   = rawurlencode( $url );
		$encoded_title = rawurlencode( $title );

		$wa_url = 'https://wa.me/?text=' . $encoded_title . '%20' . $encoded_url;
		$fb_url = 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url;
		$tw_url = 'https://twitter.com/intent/tweet?text=' . $encoded_title . '&url=' . $encoded_url;

		return '
		<a href="' . esc_url( $wa_url ) . '" class="sp-share__link sp-share__link--wa" target="_blank" rel="noopener noreferrer">
			<svg viewBox="0 0 24 24" width="16" height="16"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z" fill="currentColor"/><path d="M12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2 22l4.932-1.408A9.955 9.955 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm0 18a7.95 7.95 0 01-4.168-1.178l-.298-.178-3.09.882.849-3.006-.196-.309A7.96 7.96 0 014 12c0-4.411 3.589-8 8-8s8 3.589 8 8-3.589 8-8 8z" fill="currentColor"/></svg>
			WhatsApp
		</a>
		<a href="' . esc_url( $fb_url ) . '" class="sp-share__link sp-share__link--fb" target="_blank" rel="noopener noreferrer">
			<svg viewBox="0 0 24 24" width="16" height="16"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z" fill="currentColor"/></svg>
			Facebook
		</a>
		<a href="' . esc_url( $tw_url ) . '" class="sp-share__link sp-share__link--tw" target="_blank" rel="noopener noreferrer">
			<svg viewBox="0 0 24 24" width="16" height="16"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z" fill="currentColor"/></svg>
			Twitter
		</a>
		<button class="sp-share__link sp-share__link--copy" data-copy-url="' . esc_attr( $url ) . '">
			<svg viewBox="0 0 24 24" width="16" height="16"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z" fill="currentColor"/></svg>
			' . esc_html__( 'Copiar enlace', 'soundpass-pro-max' ) . '
		</button>';
	}
}
