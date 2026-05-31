<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$cart  = class_exists( 'WooCommerce' ) ? WC()->cart : null;
$items = $cart ? $cart->get_cart() : [];

$type_labels = [
	'stream'   => __( 'Stream 30 días', 'soundpass-pro-max' ),
	'download' => __( 'Descarga MP3', 'soundpass-pro-max' ),
	'both'     => __( 'Stream + Descarga', 'soundpass-pro-max' ),
];
?>

<?php if ( ! empty( $items ) ) : ?>
	<ul class="sp-cart-list">
		<?php foreach ( $items as $key => $item ) :
			$product      = $item['data'];
			$track_id     = (int) $product->get_meta( '_sp_track_id' );
			$license_type = $product->get_meta( '_sp_license_type' );
			$thumb        = get_the_post_thumbnail_url( $track_id ?: $item['product_id'], 'thumbnail' );
		?>
		<li class="sp-cart-item" data-key="<?php echo esc_attr( $key ); ?>">
			<div class="sp-cart-item__thumb">
				<?php if ( $thumb ) : ?>
					<img src="<?php echo esc_url( $thumb ); ?>" alt="" width="52" height="52">
				<?php else : ?>
					<div class="sp-cart-item__thumb-placeholder">
						<svg viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
					</div>
				<?php endif; ?>
			</div>

			<div class="sp-cart-item__info">
				<span class="sp-cart-item__name"><?php echo esc_html( $product->get_name() ); ?></span>
				<?php if ( $license_type && isset( $type_labels[ $license_type ] ) ) : ?>
					<span class="sp-cart-item__license sp-badge sp-badge-<?php echo esc_attr( $license_type ); ?>">
						<?php echo esc_html( $type_labels[ $license_type ] ); ?>
					</span>
				<?php endif; ?>
				<span class="sp-cart-item__price"><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></span>
			</div>

			<button class="sp-cart-item__remove sp-btn-remove"
				data-key="<?php echo esc_attr( $key ); ?>"
				aria-label="<?php esc_attr_e( 'Eliminar', 'soundpass-pro-max' ); ?>">
				<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
			</button>
		</li>
		<?php endforeach; ?>
	</ul>
<?php else : ?>
	<div class="sp-cart-empty">
		<svg viewBox="0 0 24 24" class="sp-cart-empty__icon"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96C5 16.1 6.9 18 9 18h12v-2H9.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63H19c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
		<p><?php esc_html_e( 'Tu carrito está vacío', 'soundpass-pro-max' ); ?></p>
		<a href="<?php echo esc_url( home_url( '/tracks' ) ); ?>" class="sp-link">
			<?php esc_html_e( 'Explorar tracks', 'soundpass-pro-max' ); ?>
		</a>
	</div>
<?php endif; ?>
