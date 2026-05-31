<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<!-- Cart Drawer Overlay -->
<div id="sp-cart-overlay" class="sp-cart-overlay" aria-hidden="true"></div>

<!-- Cart Drawer -->
<aside id="sp-cart-drawer" class="sp-cart-drawer" role="dialog"
	aria-label="<?php esc_attr_e( 'Carrito de compras', 'soundpass-pro-max' ); ?>"
	aria-hidden="true">

	<div class="sp-cart-drawer__header">
		<h2 class="sp-cart-drawer__title">
			<svg viewBox="0 0 24 24" class="sp-cart-drawer__icon"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96C5 16.1 6.9 18 9 18h12v-2H9.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63H19c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
			<?php esc_html_e( 'Tu carrito', 'soundpass-pro-max' ); ?>
		</h2>
		<button id="sp-cart-close" class="sp-cart-drawer__close" aria-label="<?php esc_attr_e( 'Cerrar carrito', 'soundpass-pro-max' ); ?>">
			<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
		</button>
	</div>

	<!-- Loading spinner -->
	<div id="sp-cart-loading" class="sp-cart-loading" hidden>
		<div class="sp-spinner"></div>
	</div>

	<!-- Cart items (AJAX-updated) -->
	<div id="sp-cart-items" class="sp-cart-drawer__items">
		<?php include __DIR__ . '/soundpass-cart-items.php'; ?>
	</div>

	<!-- Footer: total + checkout -->
	<div class="sp-cart-drawer__footer">
		<div class="sp-cart-drawer__total">
			<span><?php esc_html_e( 'Total:', 'soundpass-pro-max' ); ?></span>
			<span id="sp-cart-total" class="sp-cart-drawer__total-amount">
				<?php echo class_exists( 'WooCommerce' ) ? wp_kses_post( WC()->cart->get_cart_total() ) : '$0.00'; ?>
			</span>
		</div>
		<a id="sp-cart-checkout"
			href="<?php echo esc_url( class_exists( 'WooCommerce' ) ? wc_get_checkout_url() : '#' ); ?>"
			class="sp-btn-checkout">
			<?php esc_html_e( 'Finalizar compra', 'soundpass-pro-max' ); ?>
			<svg viewBox="0 0 24 24"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
		</a>
	</div>
</aside>
