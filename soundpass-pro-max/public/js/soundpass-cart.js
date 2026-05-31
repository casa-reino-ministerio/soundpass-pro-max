/**
 * SoundPass Pro Max — Cart Drawer
 * AJAX cart: add, remove, open/close drawer — no page reload.
 */
(function () {
	'use strict';

	const cfg = window.spConfig || {};

	/* ── DOM refs ───────────────────────────────────────────── */
	const drawer  = document.getElementById('sp-cart-drawer');
	const overlay = document.getElementById('sp-cart-overlay');
	const loading = document.getElementById('sp-cart-loading');
	const itemsEl = document.getElementById('sp-cart-items');
	const totalEl = document.getElementById('sp-cart-total');
	const closeBtn = document.getElementById('sp-cart-close');

	if (!drawer) return;

	/* ── Init ───────────────────────────────────────────────── */
	bindDrawerEvents();
	bindAddToCartButtons();
	bindRemoveButtons();
	loadCart(); // sync count on page load

	/* ── Drawer open / close ────────────────────────────────── */
	function openDrawer() {
		drawer.classList.add('is-open');
		overlay.classList.add('is-open');
		drawer.setAttribute('aria-hidden', 'false');
		overlay.setAttribute('aria-hidden', 'false');
		document.body.style.overflow = 'hidden';
		closeBtn?.focus();
	}

	function closeDrawer() {
		drawer.classList.remove('is-open');
		overlay.classList.remove('is-open');
		drawer.setAttribute('aria-hidden', 'true');
		overlay.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
	}

	function bindDrawerEvents() {
		// Player cart button & custom event
		document.addEventListener('sp:open-cart', openDrawer);

		// Direct cart icon click elsewhere on page
		document.addEventListener('click', function (e) {
			if (e.target.closest('.sp-open-cart')) {
				e.preventDefault();
				openDrawer();
			}
		});

		closeBtn?.addEventListener('click', closeDrawer);
		overlay.addEventListener('click', closeDrawer);

		// Esc key
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drawer.classList.contains('is-open')) closeDrawer();
		});
	}

	/* ── Delegated: add-to-cart buttons ─────────────────────── */
	function bindAddToCartButtons() {
		document.addEventListener('click', function (e) {
			const btn = e.target.closest('[data-sp-add-to-cart]');
			if (!btn) return;
			e.preventDefault();

			const productId = btn.dataset.spAddToCart;
			const trackId   = btn.dataset.spTrackId || 0;

			if (!productId) return;

			btn.classList.add('loading');
			btn.disabled = true;

			ajax('sp_add_to_cart', { product_id: productId, track_id: trackId }, function (res) {
				btn.classList.remove('loading');
				btn.disabled = false;

				if (res.success) {
					updateCart(res.data);
					window.spToast?.(cfg.strings?.added_to_cart || 'Añadido al carrito');
					openDrawer();
				} else {
					window.spToast?.(res.data?.message || 'No se pudo añadir.');
				}
			});
		});
	}

	/* ── Delegated: remove buttons (inside drawer) ──────────── */
	function bindRemoveButtons() {
		document.addEventListener('click', function (e) {
			const btn = e.target.closest('.sp-btn-remove');
			if (!btn) return;

			const key = btn.dataset.key;
			if (!key) return;

			// Animate item out
			const item = btn.closest('.sp-cart-item');
			if (item) {
				item.style.transition = 'opacity .2s, transform .2s';
				item.style.opacity    = '0';
				item.style.transform  = 'translateX(20px)';
			}

			showLoading(true);

			setTimeout(function () {
				ajax('sp_remove_from_cart', { cart_key: key }, function (res) {
					showLoading(false);
					if (res.success) {
						updateCart(res.data);
					} else {
						loadCart();
					}
				});
			}, 200);
		});
	}

	/* ── Load cart on init ──────────────────────────────────── */
	function loadCart() {
		ajax('sp_get_cart', {}, function (res) {
			if (res.success) updateCart(res.data);
		});
	}

	/* ── Update UI from cart payload ────────────────────────── */
	function updateCart(data) {
		// Update count badges
		const count = data.count || 0;
		document.querySelectorAll('.sp-cart-count').forEach(function (el) {
			el.textContent = count;
			// Pop animation
			el.classList.remove('pop');
			void el.offsetWidth; // reflow
			el.classList.add('pop');
			setTimeout(() => el.classList.remove('pop'), 300);
		});

		// Update total
		if (totalEl) totalEl.innerHTML = data.total || '$0.00';

		// Re-render items
		if (itemsEl) {
			if (!data.items || data.items.length === 0) {
				itemsEl.innerHTML = emptyCartHTML();
			} else {
				itemsEl.innerHTML = renderItems(data.items);
			}
		}
	}

	/* ── HTML builders ──────────────────────────────────────── */
	function renderItems(items) {
		const typeLables = {
			stream:   'Stream 30 días',
			download: 'Descarga MP3',
			both:     'Stream + Descarga',
		};

		const list = items.map(function (item) {
			const thumb = item.thumbnail
				? `<img src="${escHtml(item.thumbnail)}" alt="" width="52" height="52">`
				: `<div class="sp-cart-item__thumb-placeholder">
						<svg viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
					</div>`;

			const badge = item.license_type
				? `<span class="sp-badge sp-badge-${escHtml(item.license_type)}">${escHtml(typeLables[item.license_type] || item.license_type)}</span>`
				: '';

			return `<li class="sp-cart-item" data-key="${escHtml(item.cart_key)}">
				<div class="sp-cart-item__thumb">${thumb}</div>
				<div class="sp-cart-item__info">
					<span class="sp-cart-item__name">${escHtml(item.name)}</span>
					${badge}
					<span class="sp-cart-item__price">${item.price}</span>
				</div>
				<button class="sp-btn-remove" data-key="${escHtml(item.cart_key)}" aria-label="Eliminar">
					<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
				</button>
			</li>`;
		}).join('');

		return `<ul class="sp-cart-list">${list}</ul>`;
	}

	function emptyCartHTML() {
		const tracksUrl = (cfg.checkoutUrl || '/').replace('checkout', 'tracks');
		return `<div class="sp-cart-empty">
			<svg viewBox="0 0 24 24" class="sp-cart-empty__icon"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96C5 16.1 6.9 18 9 18h12v-2H9.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63H19c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
			<p>${cfg.strings?.cart_empty || 'Tu carrito está vacío'}</p>
			<a href="${tracksUrl}" class="sp-link">Explorar tracks</a>
		</div>`;
	}

	/* ── Helpers ────────────────────────────────────────────── */
	function showLoading(show) {
		if (loading) loading.hidden = !show;
	}

	function ajax(action, data, cb) {
		const body = new URLSearchParams({ action, nonce: cfg.nonce, ...data });
		fetch(cfg.ajaxurl, { method: 'POST', body, credentials: 'same-origin' })
			.then(r => r.json())
			.then(cb)
			.catch(() => window.spToast?.('Error de conexión.'));
	}

	function escHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

})();
