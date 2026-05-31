<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) return;

global $wpdb;

$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$per_page = 25;
$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) );
$offset   = ( $paged - 1 ) * $per_page;

$where = $search
	? $wpdb->prepare( "WHERE (u.user_email LIKE %s OR p.post_title LIKE %s)", '%' . $wpdb->esc_like( $search ) . '%', '%' . $wpdb->esc_like( $search ) . '%' )
	: '';

$total = (int) $wpdb->get_var(
	"SELECT COUNT(*) FROM {$wpdb->prefix}sp_licenses l
	 LEFT JOIN {$wpdb->users} u ON u.ID = l.user_id
	 LEFT JOIN {$wpdb->posts} p ON p.ID = l.track_id
	 $where"
);

$licenses = $wpdb->get_results( $wpdb->prepare(
	"SELECT l.*, u.user_email, p.post_title AS track_title
	 FROM {$wpdb->prefix}sp_licenses l
	 LEFT JOIN {$wpdb->users} u ON u.ID = l.user_id
	 LEFT JOIN {$wpdb->posts} p ON p.ID = l.track_id
	 $where
	 ORDER BY l.created_at DESC
	 LIMIT %d OFFSET %d",
	$per_page, $offset
) );

$type_labels = [
	'stream'   => '<span class="sp-badge sp-badge-stream">Stream</span>',
	'download' => '<span class="sp-badge sp-badge-download">Descarga</span>',
];
?>
<div class="wrap sp-admin-wrap">
	<h1 class="sp-admin-title">
		<span class="dashicons dashicons-media-audio"></span>
		<?php esc_html_e( 'Licencias SoundPass', 'soundpass-pro-max' ); ?>
		<span class="sp-count-badge"><?php echo esc_html( $total ); ?></span>
	</h1>

	<form method="get">
		<input type="hidden" name="post_type" value="sp_track">
		<input type="hidden" name="page" value="soundpass-licenses">
		<p class="search-box">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"
				placeholder="<?php esc_attr_e( 'Buscar por email o track…', 'soundpass-pro-max' ); ?>">
			<button type="submit" class="button"><?php esc_html_e( 'Buscar', 'soundpass-pro-max' ); ?></button>
		</p>
	</form>

	<table class="wp-list-table widefat fixed striped sp-licenses-table">
		<thead>
			<tr>
				<th style="width:40px">#</th>
				<th><?php esc_html_e( 'Usuario', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Track', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Tipo', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Estado', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Expira', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Streams', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Descargas', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Creada', 'soundpass-pro-max' ); ?></th>
				<th><?php esc_html_e( 'Orden', 'soundpass-pro-max' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( $licenses ) : ?>
			<?php foreach ( $licenses as $lic ) :
				$expired  = $lic->expires_at && strtotime( $lic->expires_at ) < time();
				$row_class = $expired ? 'sp-expired' : '';
			?>
			<tr class="<?php echo esc_attr( $row_class ); ?>">
				<td><?php echo esc_html( $lic->id ); ?></td>
				<td>
					<?php if ( $lic->user_id ) : ?>
						<a href="<?php echo esc_url( get_edit_user_link( $lic->user_id ) ); ?>">
							<?php echo esc_html( $lic->user_email ?: 'ID:' . $lic->user_id ); ?>
						</a>
					<?php else : ?>
						<?php esc_html_e( 'Invitado', 'soundpass-pro-max' ); ?>
					<?php endif; ?>
				</td>
				<td>
					<a href="<?php echo esc_url( get_edit_post_link( $lic->track_id ) ); ?>">
						<?php echo esc_html( $lic->track_title ?: 'ID:' . $lic->track_id ); ?>
					</a>
				</td>
				<td><?php echo wp_kses_post( $type_labels[ $lic->license_type ] ?? esc_html( $lic->license_type ) ); ?></td>
				<td>
					<?php if ( $lic->license_type === 'download' ) : ?>
						<span class="sp-badge sp-badge-permanent"><?php esc_html_e( 'Permanente', 'soundpass-pro-max' ); ?></span>
					<?php elseif ( $expired ) : ?>
						<span class="sp-badge sp-badge-expired"><?php esc_html_e( 'Expirada', 'soundpass-pro-max' ); ?></span>
					<?php else : ?>
						<span class="sp-badge sp-badge-active"><?php esc_html_e( 'Activa', 'soundpass-pro-max' ); ?></span>
					<?php endif; ?>
				</td>
				<td><?php echo $lic->expires_at ? esc_html( wp_date( 'd/m/Y', strtotime( $lic->expires_at ) ) ) : '—'; ?></td>
				<td><?php echo esc_html( $lic->stream_count ); ?></td>
				<td><?php echo esc_html( $lic->download_count ); ?> / <?php echo esc_html( get_option( 'sp_download_limit', 3 ) ); ?></td>
				<td><?php echo esc_html( wp_date( 'd/m/Y H:i', strtotime( $lic->created_at ) ) ); ?></td>
				<td>
					<?php if ( $lic->order_id ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( $lic->order_id ) ); ?>">#<?php echo esc_html( $lic->order_id ); ?></a>
					<?php else : ?>—<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		<?php else : ?>
			<tr><td colspan="10"><?php esc_html_e( 'No se encontraron licencias.', 'soundpass-pro-max' ); ?></td></tr>
		<?php endif; ?>
		</tbody>
	</table>

	<?php
	$total_pages = ceil( $total / $per_page );
	if ( $total_pages > 1 ) {
		echo '<div class="tablenav bottom"><div class="tablenav-pages">';
		echo paginate_links( [
			'base'    => add_query_arg( 'paged', '%#%' ),
			'format'  => '',
			'current' => $paged,
			'total'   => $total_pages,
		] );
		echo '</div></div>';
	}
	?>
</div>
