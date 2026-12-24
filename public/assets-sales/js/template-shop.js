/**
 * KF Digitals — Template Shop (Visitor-Facing Storefront)
 * Self-contained: fetches products from /api/shop/products, renders product grid,
 * manages cart via sessionStorage, and redirects to Stripe Checkout via /api/shop/checkout.
 * Injected into templates when $ecommerce_active is true.
 */
(function() {
    'use strict';

    const SHOP_DATA = window.SHOP_DATA || {};
    const primaryColor = SHOP_DATA.primary_color || '#1e3a8a';
    const accentColor  = SHOP_DATA.accent_color || '#b8860b';

    const CART_KEY = 'kf_shop_cart';
    let products = [];
    let storeInfo = { store_name: 'Shop', currency: 'USD', shipping_flat_rate: 0, free_shipping_threshold: null };
    let cartOpen = false;

    // ─── Cart helpers ───────────────────────────────────────────────────────────
    function getCart() {
        try { return JSON.parse(sessionStorage.getItem(CART_KEY)) || []; }
        catch { return []; }
    }
    function saveCart(cart) { sessionStorage.setItem(CART_KEY, JSON.stringify(cart)); }
    function addToCart(productId, qty) {
        const cart = getCart();
        const existing = cart.find(i => i.product_id === productId);
        if (existing) existing.quantity += qty;
        else cart.push({ product_id: productId, quantity: qty });
        saveCart(cart);
        updateCartBadge();
        showCartNotification();
    }
    function removeFromCart(productId) {
        saveCart(getCart().filter(i => i.product_id !== productId));
        updateCartBadge();
        if (cartOpen) renderCartDrawer();
    }
    function updateCartQty(productId, qty) {
        const cart = getCart();
        const item = cart.find(i => i.product_id === productId);
        if (item) { item.quantity = Math.max(1, qty); saveCart(cart); }
        if (cartOpen) renderCartDrawer();
        updateCartBadge();
    }
    function getCartCount() { return getCart().reduce((s, i) => s + i.quantity, 0); }

    // ─── Inject CSS ─────────────────────────────────────────────────────────────
    function injectStyles() {
        if (document.getElementById('kf-shop-styles')) return;
        const style = document.createElement('style');
        style.id = 'kf-shop-styles';
        style.textContent = `
            .kf-shop-section { padding: 4rem 0; background: #f9fafb; min-height: 60vh; }
            .kf-shop-container { max-width: 1200px; margin: 0 auto; padding: 0 1.5rem; }
            .kf-shop-header { margin-bottom: 3rem; }
            .kf-shop-header-inner { display: flex; align-items: center; justify-content: center; position: relative; }
            .kf-shop-header-center { text-align: center; }
            .kf-shop-header h2 { font-size: 2rem; font-weight: 700; color: #1f2937; margin-bottom: 0.5rem; }
            .kf-shop-header p { color: #6b7280; font-size: 1rem; }
            .kf-cart-header-btn { position: absolute; right: 0; background: ${primaryColor}; color: #fff; border: none; border-radius: 0.75rem; padding: 0.55rem 1.1rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 600; transition: opacity 0.2s; white-space: nowrap; }
            .kf-cart-header-btn:hover { opacity: 0.85; }
            .kf-shop-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.5rem; }
            .kf-product-card { background: #fff; border-radius: 1rem; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.08); transition: transform 0.2s, box-shadow 0.2s; }
            .kf-product-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
            .kf-product-img { width: 100%; height: 220px; object-fit: cover; background: #f3f4f6; }
            .kf-product-img-placeholder { width: 100%; height: 220px; background: #f3f4f6; display: flex; align-items: center; justify-content: center; color: #d1d5db; font-size: 2.5rem; }
            .kf-product-info { padding: 1.25rem; }
            .kf-product-name { font-size: 1rem; font-weight: 600; color: #1f2937; margin-bottom: 0.25rem; }
            .kf-product-desc { font-size: 0.8rem; color: #6b7280; margin-bottom: 0.75rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            .kf-product-price { font-size: 1.1rem; font-weight: 700; color: ${primaryColor}; }
            .kf-product-price .kf-sale { color: #ef4444; }
            .kf-product-price .kf-original { text-decoration: line-through; color: #9ca3af; font-size: 0.9rem; margin-left: 0.5rem; }
            .kf-product-badge { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem; }
            .kf-badge-digital { background: #ede9fe; color: #7c3aed; }
            .kf-badge-physical { background: #dbeafe; color: #2563eb; }
            .kf-add-to-cart { width: 100%; padding: 0.65rem; border: none; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; background: ${primaryColor}; color: #fff; transition: opacity 0.2s; margin-top: 0.75rem; }
            .kf-add-to-cart:hover { opacity: 0.85; }
            .kf-add-to-cart:disabled { opacity: 0.5; cursor: not-allowed; }

            /* Cart badge (inline in header button) */
            .kf-cart-badge { background: #ef4444; color: #fff; border-radius: 50%; width: 20px; height: 20px; font-size: 0.65rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

            /* Cart Drawer */
            .kf-cart-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; opacity: 0; transition: opacity 0.3s; }
            .kf-cart-overlay.kf-show { opacity: 1; }
            .kf-cart-drawer { position: fixed; top: 0; right: -420px; width: 400px; max-width: 90vw; height: 100vh; background: #fff; z-index: 10000; box-shadow: -4px 0 25px rgba(0,0,0,0.15); transition: right 0.3s; display: flex; flex-direction: column; }
            .kf-cart-drawer.kf-show { right: 0; }
            .kf-cart-drawer-header { padding: 1.25rem; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; justify-content: space-between; }
            .kf-cart-drawer-header h3 { font-size: 1.1rem; font-weight: 700; color: #1f2937; }
            .kf-cart-drawer-body { flex: 1; overflow-y: auto; padding: 1rem; }
            .kf-cart-item { display: flex; gap: 0.75rem; padding: 0.75rem 0; border-bottom: 1px solid #f3f4f6; }
            .kf-cart-item-img { width: 60px; height: 60px; border-radius: 0.5rem; object-fit: cover; background: #f3f4f6; }
            .kf-cart-item-info { flex: 1; }
            .kf-cart-item-name { font-size: 0.85rem; font-weight: 600; color: #1f2937; }
            .kf-cart-item-price { font-size: 0.8rem; color: #6b7280; margin-top: 0.15rem; }
            .kf-cart-item-qty { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.35rem; }
            .kf-cart-item-qty button { width: 24px; height: 24px; border-radius: 50%; border: 1px solid #d1d5db; background: #fff; cursor: pointer; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; }
            .kf-cart-item-qty span { font-size: 0.85rem; font-weight: 600; min-width: 20px; text-align: center; }
            .kf-cart-item-remove { color: #ef4444; background: none; border: none; cursor: pointer; font-size: 0.75rem; padding: 0.25rem; }
            .kf-cart-drawer-footer { padding: 1rem 1.25rem; border-top: 1px solid #e5e7eb; }
            .kf-cart-total { display: flex; justify-content: space-between; font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 0.75rem; }
            .kf-cart-shipping { font-size: 0.75rem; color: #6b7280; margin-bottom: 0.75rem; }
            .kf-checkout-btn { width: 100%; padding: 0.75rem; border: none; border-radius: 0.5rem; font-size: 0.9rem; font-weight: 600; cursor: pointer; background: ${primaryColor}; color: #fff; transition: opacity 0.2s; }
            .kf-checkout-btn:hover { opacity: 0.85; }
            .kf-checkout-btn:disabled { opacity: 0.5; cursor: not-allowed; }

            /* Checkout Form */
            .kf-checkout-form { padding: 1rem; }
            .kf-checkout-form label { display: block; font-size: 0.75rem; font-weight: 600; color: #6b7280; margin-bottom: 0.25rem; margin-top: 0.75rem; }
            .kf-checkout-form input { width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 0.85rem; }
            .kf-checkout-form input:focus { outline: none; border-color: ${primaryColor}; box-shadow: 0 0 0 2px ${primaryColor}33; }

            /* Toast notification */
            .kf-shop-toast { position: fixed; bottom: 5rem; right: 1.5rem; z-index: 10001; background: #1f2937; color: #fff; padding: 0.75rem 1.25rem; border-radius: 0.75rem; font-size: 0.85rem; font-weight: 500; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transform: translateY(20px); opacity: 0; transition: all 0.3s; }
            .kf-shop-toast.kf-show { transform: translateY(0); opacity: 1; }

            /* Empty state */
            .kf-shop-empty { text-align: center; padding: 4rem 1rem; color: #9ca3af; }
            .kf-shop-empty i { font-size: 3rem; margin-bottom: 1rem; }

            /* Order success */
            .kf-order-success { text-align: center; padding: 3rem 1rem; }
            .kf-order-success i { font-size: 3rem; color: #22c55e; margin-bottom: 1rem; }
            .kf-order-success h3 { font-size: 1.5rem; font-weight: 700; color: #1f2937; margin-bottom: 0.5rem; }
            .kf-order-success p { color: #6b7280; }

            @media (max-width: 640px) {
                .kf-shop-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; }
                .kf-product-img, .kf-product-img-placeholder { height: 160px; }
            }
        `;
        document.head.appendChild(style);
    }

    // ─── Init ───────────────────────────────────────────────────────────────────
    async function init() {
        injectStyles();

        // Check for order success/cancel in URL
        const params = new URLSearchParams(window.location.search);
        if (params.get('shop_order') === 'success') {
            const sessionId = params.get('session_id');
            showOrderSuccess(sessionId);
            // Clean URL
            window.history.replaceState({}, '', window.location.pathname + window.location.hash);
            return;
        }

        await loadProducts();
        renderShop();
        updateCartBadge();
    }

    async function loadProducts() {
        // Preview mode: use mock data if provided
        if (SHOP_DATA.mock_products && SHOP_DATA.mock_products.length > 0) {
            products = SHOP_DATA.mock_products;
            storeInfo = { ...storeInfo, store_name: 'Shop' };
            return;
        }

        try {
            const res = await fetch('/api/shop/products');
            const data = await res.json();
            if (data.success) {
                products = data.products || [];
                storeInfo = { ...storeInfo, ...(data.store || {}) };
            }
        } catch (err) {
            console.error('[KF Shop] Failed to load products:', err);
        }
    }

    // ─── Render Shop ────────────────────────────────────────────────────────────
    function renderShop() {
        const container = document.getElementById('kf-shop');
        if (!container) return;

        if (products.length === 0) {
            container.innerHTML = `<div class="kf-shop-section"><div class="kf-shop-container"><div class="kf-shop-empty"><i class="fas fa-store"></i><p>No products available yet. Check back soon!</p></div></div></div>`;
            return;
        }

        container.innerHTML = `
        <div class="kf-shop-section">
            <div class="kf-shop-container">
                <div class="kf-shop-header">
                    <div class="kf-shop-header-inner">
                        <div class="kf-shop-header-center">
                            <h2>${escHtml(storeInfo.store_name || 'Shop')}</h2>
                            ${storeInfo.store_description ? `<p>${escHtml(storeInfo.store_description)}</p>` : ''}
                        </div>
                        <button id="kf-cart-header-btn" class="kf-cart-header-btn" aria-label="Open cart">
                            <i class="fas fa-shopping-cart"></i>
                            Cart
                            <span class="kf-cart-badge" id="kf-cart-count" style="display:none;">0</span>
                        </button>
                    </div>
                </div>
                <div class="kf-shop-grid">
                    ${products.map(p => renderProductCard(p)).join('')}
                </div>
            </div>
        </div>`;

        // Bind cart header button
        container.querySelector('#kf-cart-header-btn')?.addEventListener('click', toggleCart);

        // Bind add-to-cart buttons
        container.querySelectorAll('[data-add-to-cart]').forEach(btn => {
            btn.addEventListener('click', () => {
                const pid = parseInt(btn.dataset.addToCart);
                addToCart(pid, 1);
                btn.textContent = '✓ Added!';
                btn.disabled = true;
                setTimeout(() => { btn.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart'; btn.disabled = false; }, 1500);
            });
        });
    }

    function renderProductCard(p) {
        const img = (p.images && p.images[0]) ? `<img src="${escHtml(p.images[0])}" alt="${escHtml(p.name)}" class="kf-product-img">` : `<div class="kf-product-img-placeholder"><i class="fas fa-image"></i></div>`;
        const hasDiscount = p.sale_price && parseFloat(p.sale_price) > 0 && parseFloat(p.sale_price) < parseFloat(p.price);
        const priceHtml = hasDiscount
            ? `<span class="kf-sale">$${parseFloat(p.sale_price).toFixed(2)}</span><span class="kf-original">$${parseFloat(p.price).toFixed(2)}</span>`
            : `$${parseFloat(p.price).toFixed(2)}`;
        const outOfStock = p.track_inventory == 1 && parseInt(p.stock_quantity) <= 0;

        return `<div class="kf-product-card">
            ${img}
            <div class="kf-product-info">
                <span class="kf-product-badge ${p.product_type==='digital'?'kf-badge-digital':'kf-badge-physical'}">${p.product_type}</span>
                <div class="kf-product-name">${escHtml(p.name)}</div>
                ${p.description ? `<div class="kf-product-desc">${escHtml(p.description)}</div>` : ''}
                <div class="kf-product-price">${priceHtml}</div>
                <button class="kf-add-to-cart" data-add-to-cart="${p.id}" ${outOfStock?'disabled':''}>${outOfStock?'Out of Stock':'<i class="fas fa-cart-plus"></i> Add to Cart'}</button>
            </div>
        </div>`;
    }

    // ─── Cart Header Button ─────────────────────────────────────────────────────
    function injectCartFab() { /* replaced by inline header button in renderShop() */ }

    function updateCartBadge() {
        const badge = document.getElementById('kf-cart-count');
        if (!badge) return;
        const count = getCartCount();
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }

    function showCartNotification() {
        let t = document.getElementById('kf-shop-toast');
        if (!t) { t = document.createElement('div'); t.id = 'kf-shop-toast'; t.className = 'kf-shop-toast'; document.body.appendChild(t); }
        t.textContent = 'Added to cart!';
        t.classList.add('kf-show');
        setTimeout(() => t.classList.remove('kf-show'), 2000);
    }

    // ─── Cart Drawer ────────────────────────────────────────────────────────────
    function toggleCart() {
        if (cartOpen) closeCart();
        else openCart();
    }

    function openCart() {
        cartOpen = true;
        let overlay = document.getElementById('kf-cart-overlay');
        let drawer = document.getElementById('kf-cart-drawer');
        if (!overlay) { overlay = document.createElement('div'); overlay.id = 'kf-cart-overlay'; overlay.className = 'kf-cart-overlay'; overlay.addEventListener('click', closeCart); document.body.appendChild(overlay); }
        if (!drawer) { drawer = document.createElement('div'); drawer.id = 'kf-cart-drawer'; drawer.className = 'kf-cart-drawer'; document.body.appendChild(drawer); }
        renderCartDrawer();
        requestAnimationFrame(() => { overlay.classList.add('kf-show'); drawer.classList.add('kf-show'); });
    }

    function closeCart() {
        cartOpen = false;
        document.getElementById('kf-cart-overlay')?.classList.remove('kf-show');
        const drawer = document.getElementById('kf-cart-drawer');
        drawer?.classList.remove('kf-show');
        setTimeout(() => { document.getElementById('kf-cart-overlay')?.remove(); drawer?.remove(); }, 300);
    }

    function renderCartDrawer() {
        const drawer = document.getElementById('kf-cart-drawer');
        if (!drawer) return;

        const cart = getCart();
        const cartItems = cart.map(ci => {
            const p = products.find(x => x.id === ci.product_id);
            if (!p) return null;
            const unitPrice = (p.sale_price && parseFloat(p.sale_price) > 0) ? parseFloat(p.sale_price) : parseFloat(p.price);
            const img = (p.images && p.images[0]) ? `<img src="${escHtml(p.images[0])}" class="kf-cart-item-img">` : `<div class="kf-cart-item-img" style="display:flex;align-items:center;justify-content:center;"><i class="fas fa-image" style="color:#d1d5db;"></i></div>`;
            return { ...ci, product: p, unitPrice, img };
        }).filter(Boolean);

        const subtotal = cartItems.reduce((s, i) => s + i.unitPrice * i.quantity, 0);
        const hasPhysical = cartItems.some(i => i.product.product_type === 'physical');
        let shippingCost = 0;
        if (hasPhysical) {
            shippingCost = parseFloat(storeInfo.shipping_flat_rate || 0);
            if (storeInfo.free_shipping_threshold && subtotal >= parseFloat(storeInfo.free_shipping_threshold)) shippingCost = 0;
        }
        const total = subtotal + shippingCost;

        drawer.innerHTML = `
            <div class="kf-cart-drawer-header">
                <h3><i class="fas fa-shopping-cart" style="margin-right:0.5rem;"></i>Cart (${getCartCount()})</h3>
                <button onclick="document.getElementById('kf-cart-overlay')?.click()" style="background:none;border:none;cursor:pointer;font-size:1.25rem;color:#6b7280;padding:0.25rem;"><i class="fas fa-times"></i></button>
            </div>
            <div class="kf-cart-drawer-body">
                ${cartItems.length === 0 ? '<p style="text-align:center;color:#9ca3af;padding:2rem 0;">Your cart is empty.</p>' :
                cartItems.map(ci => `<div class="kf-cart-item">
                    ${ci.img}
                    <div class="kf-cart-item-info">
                        <div class="kf-cart-item-name">${escHtml(ci.product.name)}</div>
                        <div class="kf-cart-item-price">$${ci.unitPrice.toFixed(2)}</div>
                        <div class="kf-cart-item-qty">
                            <button data-cart-minus="${ci.product_id}">−</button>
                            <span>${ci.quantity}</span>
                            <button data-cart-plus="${ci.product_id}">+</button>
                        </div>
                    </div>
                    <button class="kf-cart-item-remove" data-cart-remove="${ci.product_id}"><i class="fas fa-trash"></i></button>
                </div>`).join('')}

                ${cartItems.length > 0 ? `
                <div class="kf-checkout-form" id="kf-checkout-form">
                    <label>Name *</label>
                    <input type="text" id="kf-cust-name" placeholder="Full name" required>
                    <label>Email *</label>
                    <input type="email" id="kf-cust-email" placeholder="email@example.com" required>
                    <label>Phone</label>
                    <input type="tel" id="kf-cust-phone" placeholder="(555) 123-4567">
                    ${hasPhysical ? `
                    <label>Street Address *</label>
                    <input type="text" id="kf-addr-line1" placeholder="123 Main St" required>
                    <label>City *</label>
                    <input type="text" id="kf-addr-city" placeholder="City">
                    <label>State *</label>
                    <input type="text" id="kf-addr-state" placeholder="State" maxlength="2">
                    <label>ZIP *</label>
                    <input type="text" id="kf-addr-zip" placeholder="12345" maxlength="10">
                    ` : ''}
                </div>` : ''}
            </div>
            ${cartItems.length > 0 ? `<div class="kf-cart-drawer-footer">
                <div class="kf-cart-shipping">${shippingCost > 0 ? `Shipping: $${shippingCost.toFixed(2)}` : (hasPhysical ? 'Free shipping!' : 'Digital delivery — no shipping')}</div>
                <div class="kf-cart-total"><span>Total</span><span>$${total.toFixed(2)}</span></div>
                <button class="kf-checkout-btn" id="kf-checkout-btn"><i class="fas fa-lock" style="margin-right:0.5rem;"></i>Proceed to Checkout</button>
            </div>` : ''}`;

        // Bind cart item buttons
        drawer.querySelectorAll('[data-cart-minus]').forEach(btn => {
            btn.addEventListener('click', () => { const id = parseInt(btn.dataset.cartMinus); const ci = getCart().find(x=>x.product_id===id); if(ci&&ci.quantity>1) updateCartQty(id, ci.quantity-1); else removeFromCart(id); });
        });
        drawer.querySelectorAll('[data-cart-plus]').forEach(btn => {
            btn.addEventListener('click', () => { const id = parseInt(btn.dataset.cartPlus); const ci = getCart().find(x=>x.product_id===id); if(ci) updateCartQty(id, ci.quantity+1); });
        });
        drawer.querySelectorAll('[data-cart-remove]').forEach(btn => {
            btn.addEventListener('click', () => removeFromCart(parseInt(btn.dataset.cartRemove)));
        });

        // Checkout
        drawer.querySelector('#kf-checkout-btn')?.addEventListener('click', handleCheckout);
    }

    // ─── Checkout ───────────────────────────────────────────────────────────────
    async function handleCheckout() {
        const btn = document.getElementById('kf-checkout-btn');
        const name  = document.getElementById('kf-cust-name')?.value?.trim();
        const email = document.getElementById('kf-cust-email')?.value?.trim();
        const phone = document.getElementById('kf-cust-phone')?.value?.trim() || '';

        if (!name || !email) { alert('Please fill in your name and email.'); return; }

        // Shipping address (if physical items)
        let shippingAddr = null;
        const addrLine1 = document.getElementById('kf-addr-line1');
        if (addrLine1) {
            const line1 = addrLine1.value.trim();
            const city  = document.getElementById('kf-addr-city')?.value?.trim();
            const state = document.getElementById('kf-addr-state')?.value?.trim();
            const zip   = document.getElementById('kf-addr-zip')?.value?.trim();
            if (!line1 || !city || !state || !zip) { alert('Please fill in the full shipping address.'); return; }
            shippingAddr = { line1, city, state, zip };
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:0.5rem;"></i>Processing...';

        try {
            const cart = getCart();
            const res = await fetch('/api/shop/checkout', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    items: cart,
                    customer_name: name,
                    customer_email: email,
                    customer_phone: phone,
                    shipping_address: shippingAddr,
                }),
            });
            const data = await res.json();
            if (data.success && data.checkout_url) {
                sessionStorage.removeItem(CART_KEY);
                window.location.href = data.checkout_url;
            } else {
                alert(data.message || 'Checkout failed. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-lock" style="margin-right:0.5rem;"></i>Proceed to Checkout';
            }
        } catch (err) {
            console.error('[KF Shop] Checkout error:', err);
            alert('An error occurred. Please try again.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-lock" style="margin-right:0.5rem;"></i>Proceed to Checkout';
        }
    }

    // ─── Order Success ──────────────────────────────────────────────────────────
    async function showOrderSuccess(sessionId) {
        const container = document.getElementById('kf-shop');
        if (!container) return;

        container.innerHTML = `<div class="kf-shop-section"><div class="kf-shop-container"><div class="kf-order-success"><i class="fas fa-check-circle"></i><h3>Order Placed Successfully!</h3><p>Loading your order details...</p></div></div></div>`;

        if (sessionId) {
            try {
                const res = await fetch('/api/shop/order?session_id=' + encodeURIComponent(sessionId));
                const data = await res.json();
                if (data.success && data.order) {
                    container.innerHTML = `<div class="kf-shop-section"><div class="kf-shop-container"><div class="kf-order-success">
                        <i class="fas fa-check-circle"></i>
                        <h3>Thank You for Your Order!</h3>
                        <p style="margin-bottom:1rem;">Order <strong>${escHtml(data.order.order_number)}</strong> has been placed successfully.</p>
                        <p>A confirmation will be sent to <strong>${escHtml(data.order.customer_email)}</strong>.</p>
                        <p style="margin-top:0.5rem;font-size:0.9rem;color:#6b7280;">Total: <strong>$${parseFloat(data.order.total).toFixed(2)}</strong></p>
                    </div></div></div>`;
                }
            } catch (err) {
                console.error('[KF Shop] Order lookup error:', err);
            }
        }

        // Clear cart after successful order
        sessionStorage.removeItem(CART_KEY);
        updateCartBadge();
    }

    // ─── Utils ──────────────────────────────────────────────────────────────────
    function escHtml(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }

    // ─── Boot ───────────────────────────────────────────────────────────────────
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
