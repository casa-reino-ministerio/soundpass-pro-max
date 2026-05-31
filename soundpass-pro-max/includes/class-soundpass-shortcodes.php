<?php
defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes de SoundPass.
 *
 * [soundpass_player id="X"]          — Reproductor inline de un track.
 * [soundpass_featured id="X"]        — Tarjeta destacada de un track.
 */
class SoundPass_Shortcodes {

    public static function init() {
        add_shortcode( 'soundpass_player',  [ __CLASS__, 'render_player' ] );
        add_shortcode( 'soundpass_featured', [ __CLASS__, 'render_featured' ] );
    }

    /**
     * [soundpass_player id="X"]
     */
    public static function render_player( array $atts ): string {
        $atts = shortcode_atts( [ 'id' => 0 ], $atts, 'soundpass_player' );
        $id   = absint( $atts['id'] );

        if ( ! $id || get_post_type( $id ) !== 'sp_track' ) {
            return '';
        }

        $audio_url  = get_post_meta( $id, '_soundpass_audio_url', true );
        $title      = get_the_title( $id );
        $share_url  = get_permalink( $id );
        $thumb_url  = get_the_post_thumbnail_url( $id, 'thumbnail' );

        if ( empty( $audio_url ) ) {
            return '';
        }

        ob_start();
        ?>
        <div class="soundpass-player" data-track-id="<?php echo esc_attr( $id ); ?>">
            <div class="soundpass-player__inner">
                <?php if ( $thumb_url ) : ?>
                    <div class="soundpass-player__artwork">
                        <img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
                    </div>
                <?php endif; ?>

                <div class="soundpass-player__controls">
                    <button class="soundpass-btn-play" aria-label="<?php esc_attr_e( 'Reproducir / Pausar', 'soundpass-pro-max' ); ?>">
                        <span class="soundpass-icon-play">&#9654;</span>
                        <span class="soundpass-icon-pause" style="display:none;">&#9646;&#9646;</span>
                    </button>

                    <div class="soundpass-player__meta">
                        <span class="soundpass-player__title"><?php echo esc_html( $title ); ?></span>
                        <div class="soundpass-player__progress">
                            <div class="soundpass-progress-bar">
                                <div class="soundpass-progress-fill"></div>
                            </div>
                            <span class="soundpass-player__time">0:00 / 0:00</span>
                        </div>
                    </div>

                    <div class="soundpass-player__actions">
                        <button class="soundpass-btn-share"
                                aria-label="<?php esc_attr_e( 'Compartir', 'soundpass-pro-max' ); ?>"
                                data-url="<?php echo esc_url( $share_url ); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <audio class="soundpass-audio" preload="none" src="<?php echo esc_url( $audio_url ); ?>"></audio>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * BUG 6 FIX: [soundpass_featured id="X"]
     * Este shortcode renderiza una tarjeta destacada. La prioridad del filtro
     * the_content y woocommerce_short_description se fija en 5 (antes del 10 por defecto)
     * para que do_shortcode se ejecute antes del procesado de WooCommerce.
     */
    public static function render_featured( array $atts ): string {
        $atts = shortcode_atts( [ 'id' => 0 ], $atts, 'soundpass_featured' );
        $id   = absint( $atts['id'] );

        if ( ! $id || get_post_type( $id ) !== 'sp_track' ) {
            return '';
        }

        $title      = get_the_title( $id );
        $excerpt    = get_the_excerpt( $id );
        $thumb_url  = get_the_post_thumbnail_url( $id, 'medium' );
        $permalink  = get_permalink( $id );

        ob_start();
        ?>
        <div class="soundpass-featured">
            <?php if ( $thumb_url ) : ?>
                <div class="soundpass-featured__thumbnail">
                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
                </div>
            <?php endif; ?>
            <div class="soundpass-featured__body">
                <h3 class="soundpass-featured__title">
                    <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                </h3>
                <?php if ( $excerpt ) : ?>
                    <p class="soundpass-featured__excerpt"><?php echo esc_html( $excerpt ); ?></p>
                <?php endif; ?>
                <?php echo do_shortcode( '[soundpass_player id="' . $id . '"]' ); ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
