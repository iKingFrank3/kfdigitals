/**
 * KF Digitals — E-Commerce Dashboard Page
 * Provides Products CRUD, Orders management, Store Settings, and Stripe Connect.
 * Registered as pages.ecommerce by user.js hook at bottom.
 */
(function() {
    'use strict';

    const D = window.USER_DATA;
    const API = D.api_url;
    const CSRF = D.csrf_token;

    let ecTab = 'products';
    let ecProducts = [];
    let ecOrders = [];
    let ecSettings = {};
    let ecStats = { revenue: 0, order_count: 0, product_count: 0, pending_orders: 0 };
    let stripeStatus = D.stripe_connect || { connected: false };

    function esc(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }

    async function apiCall(action, data, method) {
        const opts = { headers: { 'X-CSRF-Token': CSRF } };
        if (method === 'POST') {
            const fd = new FormData();
            fd.append('action', action);
            for (const [k, v] of Object.entries(data || {})) fd.append(k, v);
            opts.method = 'POST';
            opts.body = fd;
        }
        const url = method === 'POST' ? API : `${API}?action=${action}&${new URLSearchParams(data || {})}`;
        const res = await fetch(url, opts);
        return res.json();
    }

    function toast(msg, type) {
        if (window.toast) window.toast(msg, type);
        else alert(msg);
    }

    // ─── Main Render ────────────────────────────────────────────────────────────
    async function renderEcommercePage(contentEl, pageTitleEl) {
        pageTitleEl.textContent = 'E-Commerce';
        if (!D.has_ecommerce) { contentEl.innerHTML = '<p class="text-gray-500">E-Commerce add-on is not active.</p>'; return; }

        contentEl.innerHTML = '<div class="flex items-center justify-center py-20"><div class="animate-spin w-8 h-8 border-2 border-brand-500 border-t-transparent rounded-full"></div></div>';

        // Refresh Stripe status from server for real-time state
        try {
            const stripeRes = await fetch(`/assets/php/stripe_connect_handler.php?action=get_status&${CSRF ? '_token=' + CSRF : ''}`, { headers: { 'X-CSRF-Token': CSRF } });
            const stripeData = await stripeRes.json();
            if (stripeData.success) {
                stripeStatus = stripeData;
                D.stripe_connect = stripeData;
            }
        } catch (e) { /* ignore, use cached status */ }

        // Load all data in parallel
        const [statsRes, productsRes, ordersRes, settingsRes] = await Promise.all([
            apiCall('get_ecommerce_stats'),
            apiCall('get_store_products'),
            apiCall('get_store_orders'),
            apiCall('get_store_settings'),
        ]);

        if (statsRes.success) ecStats = statsRes.stats;
        if (productsRes.success) ecProducts = productsRes.products;
        if (ordersRes.success) ecOrders = ordersRes.orders;
        if (settingsRes.success && settingsRes.settings) ecSettings = settingsRes.settings;

        renderMain(contentEl);
    }

    function renderMain(el) {
        // Check if Stripe is connected - if not, show disabled state
        if (!stripeStatus.connected) {
            el.innerHTML = `
            <div class="space-y-6">
                <!-- Disabled Overlay -->
                <div class="bg-surface-900 rounded-2xl border border-yellow-500/20 p-8 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-yellow-500/15 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-lock text-yellow-400 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">E-Commerce Locked</h3>
                    <p class="text-gray-400 mb-6 max-w-md mx-auto">Connect your Stripe account in Settings to enable your store and start accepting payments.</p>
                    <a href="#settings" class="inline-flex items-center gap-2 px-6 py-3 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">
                        <i class="fas fa-cog mr-1.5"></i>Go to Settings
                    </a>
                </div>
                
                <!-- Grayed out preview of what they'll get -->
                <div class="opacity-30 pointer-events-none">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Revenue</div><div class="text-xl font-bold text-green-400">$0.00</div></div>
                        <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Orders</div><div class="text-xl font-bold">0</div></div>
                        <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Products</div><div class="text-xl font-bold">0</div></div>
                        <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Pending</div><div class="text-xl font-bold text-yellow-400">0</div></div>
                    </div>
                    <div class="flex gap-1 bg-surface-900 rounded-xl border border-white/5 p-1 mb-6">
                        <button class="flex-1 px-4 py-2.5 rounded-lg text-sm font-medium bg-brand-500/20 text-brand-300"><i class="fas fa-box mr-1.5"></i>Products</button>
                        <button class="flex-1 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-400"><i class="fas fa-shopping-bag mr-1.5"></i>Orders</button>
                        <button class="flex-1 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-400"><i class="fas fa-cog mr-1.5"></i>Settings</button>
                    </div>
                    <div class="bg-surface-900 rounded-xl border border-white/5 p-6">
                        <p class="text-gray-500 text-sm text-center py-8">Your products and orders will appear here once you connect Stripe.</p>
                    </div>
                </div>
            </div>`;
            return;
        }
        
        el.innerHTML = `
        <div class="space-y-6">
            <!-- Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Revenue</div><div class="text-xl font-bold text-green-400">$${(ecStats.revenue||0).toFixed(2)}</div></div>
                <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Orders</div><div class="text-xl font-bold">${ecStats.order_count||0}</div></div>
                <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Products</div><div class="text-xl font-bold">${ecStats.product_count||0}</div></div>
                <div class="bg-surface-900 rounded-xl border border-white/5 p-4"><div class="text-xs text-gray-400 mb-1">Pending</div><div class="text-xl font-bold text-yellow-400">${ecStats.pending_orders||0}</div></div>
            </div>

            <!-- Tabs -->
            <div class="flex gap-1 bg-surface-900 rounded-xl border border-white/5 p-1">
                ${['products','orders','settings'].map(t => `<button data-ectab="${t}" class="flex-1 px-4 py-2.5 rounded-lg text-sm font-medium transition-all ${ecTab===t?'bg-brand-500/20 text-brand-300':'text-gray-400 hover:text-white hover:bg-white/5'}">${t==='products'?'<i class="fas fa-box mr-1.5"></i>Products':t==='orders'?'<i class="fas fa-shopping-bag mr-1.5"></i>Orders':'<i class="fas fa-cog mr-1.5"></i>Settings'}</button>`).join('')}
            </div>

            <!-- Tab Content -->
            <div id="ec-tab-content">${renderTabContent()}</div>
        </div>`;

        el.querySelectorAll('[data-ectab]').forEach(btn => {
            btn.addEventListener('click', () => { ecTab = btn.dataset.ectab; renderMain(el); });
        });
        bindTabEvents(el);
    }

    // ─── Stripe Banner ──────────────────────────────────────────────────────────
    function renderStripeBanner() {
        if (stripeStatus.connected) {
            const acct = (stripeStatus.account_id||'').substring(0,20);
            return `<div class="bg-surface-900 rounded-xl border border-green-500/20 p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-green-500/15 flex items-center justify-center"><i class="fas fa-check-circle text-green-400"></i></div>
                    <div>
                        <div class="text-sm font-semibold text-green-400">Stripe Connected</div>
                        <div class="text-xs text-gray-400">${esc(acct)}... · ${stripeStatus.charges_enabled?'<span class="text-green-400">Charges ✓</span>':'<span class="text-yellow-400">Charges pending</span>'} · ${stripeStatus.payouts_enabled?'<span class="text-green-400">Payouts ✓</span>':'<span class="text-yellow-400">Payouts pending</span>'}</div>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="https://dashboard.stripe.com" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs font-medium text-gray-300 hover:bg-white/15">Stripe Dashboard</a>
                    <button id="ec-stripe-disconnect" class="px-3 py-1.5 rounded-lg bg-red-500/15 text-xs font-medium text-red-300 hover:bg-red-500/25">Disconnect</button>
                </div>
            </div>`;
        }
        return `<div class="bg-surface-900 rounded-xl border border-yellow-500/20 p-5">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-yellow-500/15 flex items-center justify-center shrink-0"><i class="fas fa-link text-yellow-400 text-lg"></i></div>
                <div class="flex-1">
                    <div class="text-sm font-bold text-yellow-400 mb-1">Connect Stripe to Accept Payments</div>
                    <p class="text-xs text-gray-400 mb-3">Connect your Stripe account so customers can pay and you receive payouts directly. Platform fee: 3% per transaction.</p>
                    <ul class="text-xs text-gray-400 space-y-1 mb-4">
                        <li><i class="fas fa-check text-green-400 mr-1.5"></i>Receive payments directly to your bank</li>
                        <li><i class="fas fa-check text-green-400 mr-1.5"></i>Automatic payouts — no withdrawal needed</li>
                        <li><i class="fas fa-check text-green-400 mr-1.5"></i>Stripe handles tax reporting</li>
                    </ul>
                    <button id="ec-stripe-connect" class="px-5 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90"><i class="fas fa-link mr-1.5"></i>Connect Stripe Account</button>
                </div>
            </div>
        </div>`;
    }

    // ─── Tab Content ────────────────────────────────────────────────────────────
    function renderTabContent() {
        if (ecTab === 'products') return renderProductsTab();
        if (ecTab === 'orders') return renderOrdersTab();
        return renderSettingsTab();
    }

    // ── Products ────────────────────────────────────────────────────────────────
    function renderProductsTab() {
        if (ecProducts.length === 0) {
            return `<div class="bg-surface-900 rounded-xl border border-white/5 p-6">
                <div class="flex items-center justify-between mb-4"><h3 class="text-base font-bold">Products</h3><button id="ec-add-product" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90"><i class="fas fa-plus mr-1.5"></i>Add Product</button></div>
                <p class="text-gray-500 text-sm py-8 text-center">No products yet. Add your first product to start selling.</p></div>`;
        }
        return `<div class="bg-surface-900 rounded-xl border border-white/5 p-6">
            <div class="flex items-center justify-between mb-4"><h3 class="text-base font-bold">Products</h3><button id="ec-add-product" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90"><i class="fas fa-plus mr-1.5"></i>Add Product</button></div>
            <div class="overflow-x-auto"><table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-gray-400 border-b border-white/5">
                    <th class="pb-3 pr-4">Product</th><th class="pb-3 pr-4">Price</th><th class="pb-3 pr-4">Type</th><th class="pb-3 pr-4">Stock</th><th class="pb-3 pr-4">Status</th><th class="pb-3">Actions</th>
                </tr></thead>
                <tbody>${ecProducts.map(p => {
                    const img = (p.images&&p.images[0]) ? `<img src="${esc(p.images[0])}" class="w-10 h-10 rounded-lg object-cover">` : '<div class="w-10 h-10 rounded-lg bg-white/5 flex items-center justify-center"><i class="fas fa-image text-gray-600"></i></div>';
                    const dp = (p.sale_price&&parseFloat(p.sale_price)>0) ? `<span class="line-through text-gray-500 mr-1">$${parseFloat(p.price).toFixed(2)}</span><span class="text-green-400">$${parseFloat(p.sale_price).toFixed(2)}</span>` : `$${parseFloat(p.price).toFixed(2)}`;
                    return `<tr class="border-b border-white/5">
                        <td class="py-3 pr-4"><div class="flex items-center gap-3">${img}<span class="font-medium">${esc(p.name)}</span></div></td>
                        <td class="py-3 pr-4">${dp}</td>
                        <td class="py-3 pr-4"><span class="px-2 py-0.5 rounded-full text-xs ${p.product_type==='digital'?'bg-purple-500/15 text-purple-400':'bg-blue-500/15 text-blue-400'}">${p.product_type}</span></td>
                        <td class="py-3 pr-4">${p.track_inventory==1?p.stock_quantity:'<span class="text-gray-500">—</span>'}</td>
                        <td class="py-3 pr-4"><span class="px-2 py-0.5 rounded-full text-xs ${p.is_active==1?'bg-green-500/15 text-green-400':'bg-red-500/15 text-red-400'}">${p.is_active==1?'Active':'Inactive'}</span></td>
                        <td class="py-3"><button data-edit-product="${p.id}" class="text-brand-400 hover:text-brand-300 mr-3"><i class="fas fa-edit"></i></button><button data-delete-product="${p.id}" class="text-red-400 hover:text-red-300"><i class="fas fa-trash"></i></button></td>
                    </tr>`;
                }).join('')}</tbody>
            </table></div></div>`;
    }

    // ── Orders ──────────────────────────────────────────────────────────────────
    function renderOrdersTab() {
        const statusColors = { pending:'bg-yellow-500/15 text-yellow-400', processing:'bg-blue-500/15 text-blue-400', shipped:'bg-purple-500/15 text-purple-400', delivered:'bg-green-500/15 text-green-400', cancelled:'bg-red-500/15 text-red-400', refunded:'bg-gray-500/15 text-gray-400' };
        if (ecOrders.length === 0) {
            return `<div class="bg-surface-900 rounded-xl border border-white/5 p-6"><h3 class="text-base font-bold mb-4">Orders</h3><p class="text-gray-500 text-sm py-8 text-center">No orders yet. Orders will appear here when customers make purchases.</p></div>`;
        }
        return `<div class="bg-surface-900 rounded-xl border border-white/5 p-6">
            <h3 class="text-base font-bold mb-4">Orders</h3>
            <div class="space-y-3">${ecOrders.map(o => {
                const sc = statusColors[o.status] || 'bg-gray-500/15 text-gray-400';
                const itemList = (o.items||[]).map(i=>`${esc(i.product_name)} x${i.quantity}`).join(', ');
                return `<div class="rounded-xl bg-white/[0.02] border border-white/5 overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4 cursor-pointer" data-toggle-order="${o.id}">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-brand-500/15 flex items-center justify-center shrink-0"><i class="fas fa-receipt text-brand-400 text-sm"></i></div>
                            <div>
                                <div class="text-sm font-semibold">${esc(o.order_number)}</div>
                                <div class="text-xs text-gray-400">${esc(o.customer_name||o.customer_email)} · ${new Date(o.created_at).toLocaleDateString()}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold">$${parseFloat(o.total).toFixed(2)}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${sc}">${o.status}</span>
                            <i class="fas fa-chevron-down text-gray-500 text-xs transition-transform" id="ec-chevron-${o.id}"></i>
                        </div>
                    </div>
                    <div class="hidden border-t border-white/5 p-4 space-y-4" id="ec-order-detail-${o.id}">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="text-xs font-semibold text-gray-400 mb-2">Items</div>
                                <div class="text-sm text-gray-300">${esc(itemList)||'—'}</div>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-gray-400 mb-2">Customer</div>
                                <div class="text-sm text-gray-300">${esc(o.customer_email)}</div>
                                ${o.customer_phone?`<div class="text-sm text-gray-300">${esc(o.customer_phone)}</div>`:''}
                            </div>
                        </div>
                        ${o.shipping_address?`<div><div class="text-xs font-semibold text-gray-400 mb-2">Shipping Address</div><div class="text-sm text-gray-300">${esc(typeof o.shipping_address==='object'?[o.shipping_address.line1,o.shipping_address.city,o.shipping_address.state,o.shipping_address.zip].filter(Boolean).join(', '):o.shipping_address)}</div></div>`:''}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Status</label>
                                <select data-order-status="${o.id}" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500">
                                    ${['pending','processing','shipped','delivered','cancelled','refunded'].map(s=>`<option value="${s}" ${o.status===s?'selected':''}>${s.charAt(0).toUpperCase()+s.slice(1)}</option>`).join('')}
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Tracking #</label>
                                <input type="text" data-order-tracking="${o.id}" value="${esc(o.tracking_number||'')}" placeholder="Enter tracking number" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Carrier</label>
                                <select data-order-carrier="${o.id}" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500">
                                    <option value="">Select...</option>
                                    ${['USPS','UPS','FedEx','DHL','Other'].map(c=>`<option value="${c}" ${o.tracking_carrier===c?'selected':''}>${c}</option>`).join('')}
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Notes</label>
                            <textarea data-order-notes="${o.id}" rows="2" placeholder="Internal notes..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${esc(o.notes||'')}</textarea>
                        </div>
                        <button data-save-order="${o.id}" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90"><i class="fas fa-save mr-1.5"></i>Update Order</button>
                    </div>
                </div>`;
            }).join('')}</div></div>`;
    }

    // ── Settings ─────────────────────────────────────────────────────────────────
    function renderSettingsTab() {
        return `<div class="bg-surface-900 rounded-xl border border-white/5 p-6">
            <h3 class="text-base font-bold mb-4">Store Settings</h3>
            <form id="ec-settings-form" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Store Name</label><input name="store_name" value="${esc(ecSettings.store_name||'')}" placeholder="My Shop" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Currency</label><select name="currency" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"><option value="USD" ${(ecSettings.currency||'USD')==='USD'?'selected':''}>USD ($)</option><option value="EUR" ${ecSettings.currency==='EUR'?'selected':''}>EUR (€)</option><option value="GBP" ${ecSettings.currency==='GBP'?'selected':''}>GBP (£)</option></select></div>
                </div>
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Store Description</label><textarea name="store_description" rows="2" placeholder="A short description of your store..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${esc(ecSettings.store_description||'')}</textarea></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Shipping Flat Rate ($)</label><input type="number" name="shipping_flat_rate" step="0.01" min="0" value="${ecSettings.shipping_flat_rate||0}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Free Shipping Over ($)</label><input type="number" name="free_shipping_threshold" step="0.01" min="0" value="${ecSettings.free_shipping_threshold||''}" placeholder="Leave blank to disable" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                </div>
                <button type="submit" class="px-6 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">Save Settings</button>
            </form>
        </div>`;
    }

    // ─── Event Binding ──────────────────────────────────────────────────────────
    function bindTabEvents(el) {
        // Add product button
        el.querySelector('#ec-add-product')?.addEventListener('click', () => showProductModal(null, el));

        // Edit/delete product buttons
        el.querySelectorAll('[data-edit-product]').forEach(btn => {
            btn.addEventListener('click', () => {
                const p = ecProducts.find(x => x.id == btn.dataset.editProduct);
                if (p) showProductModal(p, el);
            });
        });
        el.querySelectorAll('[data-delete-product]').forEach(btn => {
            btn.addEventListener('click', () => deleteProduct(btn.dataset.deleteProduct, el));
        });

        // Order toggle
        el.querySelectorAll('[data-toggle-order]').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.toggleOrder;
                const detail = document.getElementById('ec-order-detail-' + id);
                const chevron = document.getElementById('ec-chevron-' + id);
                if (detail) { detail.classList.toggle('hidden'); chevron?.classList.toggle('rotate-180'); }
            });
        });

        // Save order
        el.querySelectorAll('[data-save-order]').forEach(btn => {
            btn.addEventListener('click', () => saveOrder(btn.dataset.saveOrder, el));
        });

        // Settings form
        el.querySelector('#ec-settings-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            const res = await apiCall('save_store_settings', data, 'POST');
            if (res.success) { toast('Store settings saved'); ecSettings = { ...ecSettings, ...data }; }
            else toast(res.message || 'Failed to save', 'error');
        });
    }

    // ─── Product Modal ──────────────────────────────────────────────────────────
    function showProductModal(product, containerEl) {
        const isEdit = !!product;
        let modal = document.getElementById('ec-product-modal');
        if (!modal) { modal = document.createElement('div'); modal.id = 'ec-product-modal'; document.body.appendChild(modal); }
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="absolute inset-0 bg-black/70" id="ec-modal-overlay"></div>
            <div class="relative z-10 w-full max-w-lg bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6 overflow-y-auto max-h-[90vh]">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-bold">${isEdit?'Edit Product':'Add Product'}</h3>
                    <button id="ec-modal-close" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                </div>
                <form id="ec-product-form" class="space-y-4">
                    ${isEdit?`<input type="hidden" name="id" value="${product.id}">`:''}
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Product Name *</label><input name="name" value="${esc(product?.name||'')}" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${esc(product?.description||'')}</textarea></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Price ($) *</label><input type="number" name="price" step="0.01" min="0" value="${product?.price||''}" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Sale Price ($)</label><input type="number" name="sale_price" step="0.01" min="0" value="${product?.sale_price||''}" placeholder="Optional" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Type</label><select name="product_type" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"><option value="physical" ${(product?.product_type||'physical')==='physical'?'selected':''}>Physical</option><option value="digital" ${product?.product_type==='digital'?'selected':''}>Digital</option></select></div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">SKU</label><input name="sku" value="${esc(product?.sku||'')}" placeholder="Optional" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    </div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Image URLs (one per line)</label><textarea name="images_raw" rows="2" placeholder="https://example.com/image1.jpg" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${(product?.images||[]).join('\n')}</textarea></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex items-center gap-2"><input type="checkbox" name="track_inventory" id="ec-track-inv" ${product?.track_inventory==1?'checked':''} class="rounded border-white/20 bg-white/5"><label for="ec-track-inv" class="text-xs text-gray-400">Track inventory</label></div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Stock Qty</label><input type="number" name="stock_quantity" min="0" value="${product?.stock_quantity||0}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    </div>
                    <div id="ec-digital-url-wrap" class="${(product?.product_type||'physical')==='digital'?'':'hidden'}"><label class="block text-xs font-medium text-gray-400 mb-1">Digital File URL</label><input name="digital_file_url" value="${esc(product?.digital_file_url||'')}" placeholder="https://..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Weight (lbs)</label><input type="number" name="weight" step="0.01" min="0" value="${product?.weight||''}" placeholder="Optional" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div class="flex items-center gap-2"><input type="checkbox" name="is_active_chk" id="ec-active" ${(product?.is_active??1)==1?'checked':''} class="rounded border-white/20 bg-white/5"><label for="ec-active" class="text-xs text-gray-400">Active (visible in shop)</label></div>
                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="flex-1 px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">${isEdit?'Save Changes':'Add Product'}</button>
                        <button type="button" id="ec-modal-cancel" class="px-4 py-2.5 bg-white/10 border border-white/10 rounded-xl text-sm font-semibold hover:bg-white/15">Cancel</button>
                    </div>
                </form>
            </div>`;

        function closeModal() { modal.remove(); }
        modal.querySelector('#ec-modal-overlay').addEventListener('click', closeModal);
        modal.querySelector('#ec-modal-close').addEventListener('click', closeModal);
        modal.querySelector('#ec-modal-cancel').addEventListener('click', closeModal);

        // Toggle digital file URL visibility
        modal.querySelector('[name="product_type"]').addEventListener('change', function() {
            modal.querySelector('#ec-digital-url-wrap').classList.toggle('hidden', this.value !== 'digital');
        });

        modal.querySelector('#ec-product-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            // Build images JSON
            const rawImgs = (fd.get('images_raw')||'').split('\n').map(s=>s.trim()).filter(Boolean);
            fd.set('images', JSON.stringify(rawImgs));
            fd.delete('images_raw');
            fd.set('track_inventory', fd.has('track_inventory') ? '1' : '0');
            fd.set('is_active', fd.has('is_active_chk') ? '1' : '0');
            fd.delete('is_active_chk');

            const data = Object.fromEntries(fd);
            const res = await apiCall('save_store_product', data, 'POST');
            if (res.success) {
                toast(isEdit ? 'Product updated' : 'Product created');
                closeModal();
                const refreshed = await apiCall('get_store_products');
                if (refreshed.success) ecProducts = refreshed.products;
                const statsRes = await apiCall('get_ecommerce_stats');
                if (statsRes.success) ecStats = statsRes.stats;
                renderMain(containerEl);
            } else {
                toast(res.message || 'Failed', 'error');
            }
        });
    }

    async function deleteProduct(id, containerEl) {
        if (!confirm('Delete this product? It will be hidden from your shop.')) return;
        const res = await apiCall('delete_store_product', { product_id: id }, 'POST');
        if (res.success) {
            toast('Product deleted');
            ecProducts = ecProducts.filter(p => p.id != id);
            const statsRes = await apiCall('get_ecommerce_stats');
            if (statsRes.success) ecStats = statsRes.stats;
            renderMain(containerEl);
        } else { toast(res.message || 'Failed', 'error'); }
    }

    async function saveOrder(orderId, containerEl) {
        const status = document.querySelector(`[data-order-status="${orderId}"]`)?.value;
        const tracking = document.querySelector(`[data-order-tracking="${orderId}"]`)?.value || '';
        const carrier = document.querySelector(`[data-order-carrier="${orderId}"]`)?.value || '';
        const notes = document.querySelector(`[data-order-notes="${orderId}"]`)?.value || '';

        const res = await apiCall('update_order_status', { order_id: orderId, status, tracking_number: tracking, tracking_carrier: carrier, notes }, 'POST');
        if (res.success) {
            toast('Order updated');
            const o = ecOrders.find(x => x.id == orderId);
            if (o) { o.status = status; o.tracking_number = tracking; o.tracking_carrier = carrier; o.notes = notes; }
            const statsRes = await apiCall('get_ecommerce_stats');
            if (statsRes.success) ecStats = statsRes.stats;
            renderMain(containerEl);
        } else { toast(res.message || 'Failed', 'error'); }
    }

    // ─── Expose to page router ──────────────────────────────────────────────────
    window._ecRenderPage = renderEcommercePage;
})();
