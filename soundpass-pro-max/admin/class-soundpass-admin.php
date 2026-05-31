<?php
defined( 'ABSPATH' ) || exit;

/**
 * Panel de administración de SoundPass.
 *
 * Fixes v1.3.1:
 * - BUG 5: track_columns() ahora incluye la columna "ID".
 */
class SoundPass_Admin {

    public static function init() {
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_scripts' ] );

        // Meta box de audio.
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_boxes' ] );
        add_action( 'save_post_sp_track', [ __CLASS__, 'save_track_meta' ] );

        // BUG 5 FIX: Columnas de la lista wp-admin del CPT sp_track.
        add_filter( 'manage_sp_track_posts_columns',       [ __CLASS__, 'track_columns' ] );
        add_action( 'manage_sp_track_posts_custom_column', [ __CLASS__, 'track_column_content' ], 10, 2 );
        add_filter( 'manage_edit-sp_track_sortable_columns', [ __CLASS__, 'sortable_columns' ] );
    }

    public static function enqueue_scripts( string $hook ) {
        $screen = get_current_screen();
        if ( ! $screen || 'sp_track' !== $screen->post_type ) {
            return;
        }
        wp_enqueue_style(
            'soundpass-admin',
            SOUNDPASS_URL . 'admin/css/soundpass-admin.css',
            [],
            SOUNDPASS_VERSION
        );
    }

    public static function add_meta_boxes() {
        add_meta_box(
            'soundpass_track_data',
            __( 'Datos del track', 'soundpass-pro-max' ),
            [ __CLASS__, 'render_track_meta_box' ],
            'sp_track',
            'normal',
            'high'
        );
    }

    public static function render_track_meta_box( WP_Post $post ) {
        wp_nonce_field( 'soundpass_save_track', 'soundpass_track_nonce' );

        $audio_url = get_post_meta( $post->ID, '_soundpass_audio_url', true );
        $duration  = get_post_meta( $post->ID, '_soundpass_duration', true );
        $artist    = get_post_meta( $post->ID, '_soundpass_artist', true );
        ?>
        <table class="form-table soundpass-meta-table">
            <tr>
                <th><label for="soundpass_audio_url"><?php esc_html_e( 'URL del archivo de audio', 'soundpass-pro-max' ); ?></label></th>
                <td>
                    <input type="url"
                           id="soundpass_audio_url"
                           name="soundpass_audio_url"
                           value="<?php echo esc_url( $audio_url ); ?>"
                           class="widefat"
                           placeholder="https://...">
                    <p class="description"><?php esc_html_e( 'Enlace directo al archivo MP3/M4A/OGG.', 'soundpass-pro-max' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="soundpass_artist"><?php esc_html_e( 'Artista / Ministerio', 'soundpass-pro-max' ); ?></label></th>
                <td>
                    <input type="text"
                           id="soundpass_artist"
                           name="soundpass_artist"
                           value="<?php echo esc_attr( $artist ); ?>"
                           class="widefat">
                </td>
            </tr>
            <tr>
                <th><label for="soundpass_duration"><?php esc_html_e( 'Duración (mm:ss)', 'soundpass-pro-max' ); ?></label></th>
                <td>
                    <input type="text"
                           id="soundpass_duration"
                           name="soundpass_duration"
                           value="<?php echo esc_attr( $duration ); ?>"
                           class="small-text"
                           placeholder="3:45">
                </td>
            </tr>
        </table>
        <?php
    }

    public static function save_track_meta( int $post_id ) {
        if ( ! isset( $_POST['soundpass_track_nonce'] ) ) {
            return;
        }
        if ( ! wp_verify_nonce( $_POST['soundpass_track_nonce'], 'soundpass_save_track' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $audio_url = isset( $_POST['soundpass_audio_url'] ) ? esc_url_raw( $_POST['soundpass_audio_url'] ) : '';
        $artist    = isset( $_POST['soundpass_artist'] )    ? sanitize_text_field( $_POST['soundpass_artist'] ) : '';
        $duration  = isset( $_POST['soundpass_duration'] )  ? sanitize_text_field( $_POST['soundpass_duration'] ) : '';

        update_post_meta( $post_id, '_soundpass_audio_url', $audio_url );
        update_post_meta( $post_id, '_soundpass_artist',    $artist );
        update_post_meta( $post_id, '_soundpass_duration',  $duration );
    }

    /**
     * BUG 5 FIX: Añade columna "ID" a la lista wp-admin de sp_track.
     */
    public static function track_columns( array $columns ): array {
        $new = [];
        foreach ( $columns as $key => $label ) {
            // Insertar columna ID justo después del checkbox.
            if ( 'cb' === $key ) {
                $new['cb']       = $label;
                $new['track_id'] = __( 'ID', 'soundpass-pro-max' );
                continue;
            }
            $new[ $key ] = $label;
        }
        // Añadir columnas personalizadas al final.
        $new['soundpass_artist']   = __( 'Artista', 'soundpass-pro-max' );
        $new['soundpass_duration'] = __( 'Duración', 'soundpass-pro-max' );
        $new['soundpass_audio']    = __( 'Audio', 'soundpass-pro-max' );

        return $new;
    }

    public static function track_column_content( string $column, int $post_id ) {
        switch ( $column ) {
            case 'track_id':
                echo '<code>' . esc_html( $post_id ) . '</code>';
                break;

            case 'soundpass_artist':
                $artist = get_post_meta( $post_id, '_soundpass_artist', true );
                echo esc_html( $artist ?: '—' );
                break;

            case 'soundpass_duration':
                $duration = get_post_meta( $post_id, '_soundpass_duration', true );
                echo esc_html( $duration ?: '—' );
                break;

            case 'soundpass_audio':
                $audio_url = get_post_meta( $post_id, '_soundpass_audio_url', true );
                if ( $audio_url ) {
                    echo '<span class="dashicons dashicons-controls-play" title="' . esc_attr( $audio_url ) . '"></span>';
                } else {
                    echo '<span class="dashicons dashicons-warning" style="color:#d63638;"></span>';
                }
                break;
        }
    }

    public static function sortable_columns( array $columns ): array {
        $columns['track_id'] = 'ID';
        return $columns;
    }
}
