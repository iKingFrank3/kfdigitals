/**
 * KF Digitals 2.0 - User Dashboard Module
 * SPA-style hash routing for end-user features
 */
(function() {
    'use strict';

    console.log('User Dashboard: Script loaded');
    
    const D = window.USER_DATA || {};
    const API = D.api_url || '/assets/php/router.php';
    const CSRF = D.csrf_token || '';
    const content = document.getElementById('page-content');
    const pageTitle = document.getElementById('page-title');

    console.log('User Dashboard: Elements found', { 
        content: !!content, 
        pageTitle: !!pageTitle,
        hasData: !!window.USER_DATA 
    });

    if (!content || !pageTitle) {
        console.error('User Dashboard: Required elements not found', { content: !!content, pageTitle: !!pageTitle });
        return;
    }

    // ==========================================
    // HELPERS
    // ==========================================
    async function api(action, data = {}, method = 'POST') {
        const url = method === 'GET'
            ? `${API}?action=${action}&${new URLSearchParams(data)}`
            : `${API}?action=${action}`;
        const opts = { method, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': CSRF } };
        if (method === 'POST') {
            const fd = new FormData();
            fd.append('csrf_token', CSRF);
            Object.entries(data).forEach(([k, v]) => {
                if (typeof v === 'object') fd.append(k, JSON.stringify(v));
                else fd.append(k, v);
            });
            opts.body = fd;
        }
        try {
            const res = await fetch(url, opts);
            return await res.json();
        } catch (e) {
            return { success: false, message: 'Network error' };
        }
    }
    window.apiCall = api;

    function esc(str) { if (!str) return ''; const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }
    function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '—'; }
    function normalizeDomain(domain) { return String(domain || '').replace(/^https?:\/\//i, '').replace(/\/+$/, '').trim(); }
    function getLiveSiteUrl(template = D.user_template) {
        const domain = normalizeDomain(template?.domain);
        return domain ? `https://${domain}` : '';
    }
    function getPreviewUrl() {
        const username = D.user?.username || '';
        if (!username) return '';
        return `https://sales.kfdigitals.com/pages/${encodeURIComponent(username)}`;
    }
    async function openSalesPreview(username, destination) {
        const result = await api('generate_preview_token', { username: username });
        if (!result.success) { toast(result.message || 'Could not generate preview link', 'error'); return; }
        const base = 'https://sales.kfdigitals.com';
        const path = destination === 'templates'
            ? `/pages/${encodeURIComponent(username)}`
            : `/${encodeURIComponent(username)}`;
        window.open(`${base}${path}?pt=${result.token}`, '_blank', 'noopener,noreferrer');
    }
    window.openSalesPreview = openSalesPreview;

    async function openPreviewDraft(username) {
        // Collect current form data from the template editor
        const fields = document.querySelectorAll('#user-edit-tpl-form .pf');
        if (!fields.length) { toast('No form fields found to preview', 'error'); return; }
        // Clone existing content so non-form fields are preserved in preview
        const existingContent = getActiveTemplateContent() || {};
        const data = JSON.parse(JSON.stringify(existingContent));
        fields.forEach(f => {
            const path = f.dataset.path;
            if (!path || path.endsWith('-hex')) return;
            const val = f.type === 'checkbox' ? f.checked : f.value;
            setNestedVal(data, path, val);
        });

        // Determine template slug & type from current template
        const allTpls = D.user_templates || (D.user_template ? [D.user_template] : []);
        const tpl = allTpls[typeof activeTemplateIdx !== 'undefined' ? activeTemplateIdx : 0] || {};
        const tplSlug = tpl.template_slug || tpl.slug || '';
        const tplType = tpl.template_type || 'landing-page';

        // Get a preview token for access auth
        const r = await api('generate_preview_token', { username });
        if (!r.success) { toast(r.message || 'Could not generate preview link', 'error'); return; }

        // POST draft content directly to the sales portal via hidden form (no DB)
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `https://sales.kfdigitals.com/${encodeURIComponent(username)}?pt=${r.token}`;
        form.target = '_blank';
        form.style.display = 'none';
        const addField = (name, val) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = name; i.value = val; form.appendChild(i); };
        addField('draft_content', JSON.stringify(data));
        addField('template_slug', tplSlug);
        addField('template_type', tplType);
        document.body.appendChild(form);
        form.submit();
        form.remove();
    }
    window.openPreviewDraft = openPreviewDraft;

    function getPriceLabel(price, billingCycle = 'monthly') {
        const numericPrice = Number(price);
        const amount = Number.isFinite(numericPrice)
            ? numericPrice.toFixed(Number.isInteger(numericPrice) ? 0 : 2)
            : String(price || '0');
        if (billingCycle === 'one-time') return `$${amount} one-time`;
        if (billingCycle === 'yearly') return `$${amount}/year`;
        return `$${amount}/month`;
    }
    function getActiveAddonIds() {
        return new Set((D.addons || []).map(addon => String(addon.addon_id || addon.id || '')));
    }

    function toast(msg, type) {
        if (window.KFDigitals?.Toast) { window.KFDigitals.Toast[type || 'success'](msg); return; }
        // Inline toast fallback
        const existing = document.getElementById('kf-inline-toast');
        if (existing) existing.remove();
        const isError = type === 'error';
        const el = document.createElement('div');
        el.id = 'kf-inline-toast';
        el.style.cssText = 'position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:99999;padding:12px 24px;border-radius:12px;font-size:14px;font-weight:600;color:#fff;box-shadow:0 8px 32px rgba(0,0,0,0.3);display:flex;align-items:center;gap:8px;animation:kf-toast-in .3s ease;max-width:90vw;';
        el.style.background = isError ? 'linear-gradient(135deg,#dc2626,#b91c1c)' : 'linear-gradient(135deg,#16a34a,#15803d)';
        el.innerHTML = `<i class="fas ${isError ? 'fa-circle-exclamation' : 'fa-check-circle'}"></i><span>${msg}</span>`;
        if (!document.getElementById('kf-toast-style')) {
            const s = document.createElement('style');
            s.id = 'kf-toast-style';
            s.textContent = '@keyframes kf-toast-in{from{opacity:0;transform:translateX(-50%) translateY(-12px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}';
            document.head.appendChild(s);
        }
        document.body.appendChild(el);
        setTimeout(() => { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, 3000);
    }
    window.toast = toast;

    // ==========================================
    // SIDEBAR / ROUTING
    // ==========================================
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    function toggleSidebar() {
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }
    document.getElementById('sidebar-toggle')?.addEventListener('click', toggleSidebar);
    overlay?.addEventListener('click', toggleSidebar);

    document.getElementById('logout-btn')?.addEventListener('click', async () => {
        if (confirm('Log out?')) {
            try { await api('logout'); } catch(e) {}
            window.location.href = '/login.php';
        }
    });

    function getPage() { return (location.hash || '#dashboard').replace('#', '').split('/')[0]; }
    function getPageParam() { const parts = (location.hash || '').replace('#', '').split('/'); return parts[1] || null; }
    const pages = {};

    // Active template index for multi-template support (2.4)
    let activeTemplateIdx = 0;

    function getActiveTemplate() {
        const templates = D.user_templates || [];
        return templates[activeTemplateIdx] || null;
    }
    function getActiveTemplateContent() {
        const tpl = getActiveTemplate();
        return tpl?.content_decoded || null;
    }

    function navigate() {
        console.log('User Dashboard: navigate() called', { hash: location.hash });
        
        if (!content || !pageTitle) {
            console.error('User Dashboard: Cannot navigate - elements not found');
            return;
        }
        const page = getPage();
        const param = getPageParam();
        console.log('User Dashboard: Navigating to page:', page, 'param:', param);

        // Set active template index from URL param (e.g. #template/1)
        if (page === 'template' && param !== null && !isNaN(param)) {
            activeTemplateIdx = Math.max(0, parseInt(param, 10));
        }
        
        document.querySelectorAll('.sidebar-link').forEach(l => l.classList.toggle('active', l.dataset.page === page));
        if (window.innerWidth < 1024) { sidebar.classList.add('-translate-x-full'); overlay.classList.add('hidden'); }
        const renderer = pages[page];
        
        if (renderer) {
            console.log('User Dashboard: Rendering page:', page);
            renderer();
        } else {
            console.warn('User Dashboard: No renderer found for page:', page);
            content.innerHTML = `<div class="flex items-center justify-center h-64 text-gray-400"><div class="text-center"><i class="fas fa-hard-hat text-4xl mb-4 opacity-50"></i><p class="text-lg font-medium">"${esc(page)}" coming soon</p></div></div>`;
            pageTitle.textContent = page.charAt(0).toUpperCase() + page.slice(1);
        }
    }
    window.addEventListener('hashchange', navigate);

    // ==========================================
    // PAGE: DASHBOARD
    // ==========================================
    pages.dashboard = function() {
        pageTitle.textContent = 'Dashboard';
        const t = D.user_template;
        const sub = D.subscription;
        const user = D.user;
        const liveUrl = getLiveSiteUrl(t);
        const allTemplates = D.user_templates || [];
        const templateCount = allTemplates.length;

        content.innerHTML = `
        <!-- Welcome Banner -->
        <div class="rounded-2xl gradient-hero p-8 mb-8 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
            <div class="relative z-10">
                <h2 class="text-2xl font-bold mb-2">Welcome back, ${esc(user.first_name || user.username)}!</h2>
                <p class="text-white/80 mb-4">${t ? 'Your website is ' + (t.status === 'published' ? '<span class="font-semibold text-green-300">live</span>' : '<span class="font-semibold text-yellow-300">in draft</span>') + '.' : 'Get started by selecting a template below.'}</p>
                <div class="flex flex-wrap gap-3">
                    ${t ? `
                        <a href="#template" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-brand-600 rounded-xl text-sm font-bold hover:bg-gray-100 transition-colors"><i class="fas fa-edit"></i> Edit Template</a>
                        ${liveUrl ? `<a href="${esc(liveUrl)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white/20 text-white rounded-xl text-sm font-bold hover:bg-white/30 transition-colors"><i class="fas fa-external-link-alt"></i> View Live Site</a>` : ''}
                    ` : `<a href="#template" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-brand-600 rounded-xl text-sm font-bold hover:bg-gray-100 transition-colors"><i class="fas fa-palette"></i> Choose Template</a>`}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center shrink-0"><i class="fas fa-palette text-white"></i></div>
                <div><div class="text-lg font-bold">${templateCount || 'None'}</div><div class="text-xs text-gray-400">${templateCount === 1 ? 'Template' : 'Templates'}</div></div>
            </div>
            <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center shrink-0"><i class="fas fa-credit-card text-white"></i></div>
                <div><div class="text-lg font-bold">${sub ? esc(sub.plan_name) : 'Free'}</div><div class="text-xs text-gray-400">Subscription</div></div>
            </div>
            <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br ${t?.status === 'published' ? 'from-green-500 to-emerald-500' : 'from-yellow-500 to-amber-500'} flex items-center justify-center shrink-0"><i class="fas ${t?.status === 'published' ? 'fa-globe' : 'fa-file-alt'} text-white"></i></div>
                <div><div class="text-lg font-bold">${t ? (t.status === 'published' ? 'Published' : 'Draft') : '—'}</div><div class="text-xs text-gray-400">Site Status</div></div>
            </div>
        </div>

        ${templateCount > 1 ? `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6 mb-8">
            <h3 class="text-lg font-bold mb-4"><i class="fas fa-layer-group mr-2 text-brand-400"></i>Your Websites</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                ${allTemplates.map((tpl, idx) => {
                    const tplDomain = normalizeDomain(tpl.domain);
                    const statusColor = tpl.status === 'published' ? 'green' : 'yellow';
                    return `
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] hover:bg-white/[0.04] transition-colors p-4">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-brand-500/15 flex items-center justify-center shrink-0"><i class="fas fa-globe text-brand-400"></i></div>
                                <div>
                                    <div class="text-sm font-semibold">${esc(tpl.template_name)}</div>
                                    <div class="text-xs text-gray-500 font-mono">${tplDomain || 'No domain'}</div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-${statusColor}-500/15 text-${statusColor}-400">${tpl.status === 'published' ? 'Live' : 'Draft'}</span>
                        </div>
                        <div class="text-xs text-gray-400 mb-3">Last updated: ${fmtDate(tpl.updated_at)}</div>
                        <a href="#template/${idx}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold hover:bg-brand-500/30 transition-colors"><i class="fas fa-pen mr-1"></i>Edit</a>
                    </div>`;
                }).join('')}
            </div>
        </div>` : ''}

        ${D.addons?.length > 0 ? (() => {
            const planSlug = (D.subscription?.plan_slug || D.subscription?.plan_name || '').toLowerCase();
            const displayAddons = D.addons.filter(a => (a.addon_slug || '') !== 'web-setup-fee' && (a.addon_slug || '') !== 'web-consultation');
            if (displayAddons.length === 0) return '';
            return `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6 mb-8">
            <h3 class="text-lg font-bold mb-4">Active Add-Ons</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                ${displayAddons.map(a => {
                    const slug = a.addon_slug || '';
                    const isBlog = slug === 'blog';
                    const isChatbot = slug === 'chatbot';
                    const isIncluded = isBlog || (isChatbot && (planSlug === 'growth' || planSlug === 'pro'));
                    let priceLabel;
                    if (isBlog) priceLabel = 'Free — Included';
                    else if (isChatbot && isIncluded) priceLabel = 'Included in ' + esc(D.subscription?.plan_name || 'Plan');
                    else priceLabel = getPriceLabel(a.addon_price, a.billing_cycle);
                    const icon = isBlog ? 'fa-blog' : isChatbot ? 'fa-robot' : 'fa-puzzle-piece';
                    return `
                    <div class="flex items-center gap-3 p-4 rounded-xl bg-white/5">
                        <div class="w-10 h-10 rounded-lg ${isIncluded ? 'bg-teal-500/15' : 'bg-brand-500/15'} flex items-center justify-center"><i class="fas ${icon} ${isIncluded ? 'text-teal-400' : 'text-brand-400'}"></i></div>
                        <div><div class="text-sm font-medium">${esc(a.addon_name)}</div><div class="text-xs ${isIncluded ? 'text-teal-400' : 'text-gray-400'}">${priceLabel}</div></div>
                    </div>`;
                }).join('')}
            </div>
        </div>`;
        })() : ''}

        <!-- Quick Links -->
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-bold mb-4">Quick Links</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <a href="#template" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all"><i class="fas fa-edit text-xl"></i><span class="text-xs font-medium">Edit Template</span></a>
                <a href="#preview" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all"><i class="fas fa-eye text-xl"></i><span class="text-xs font-medium">Preview</span></a>
                <a href="#subscription" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all"><i class="fas fa-credit-card text-xl"></i><span class="text-xs font-medium">Subscription</span></a>
                <a href="#settings" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all"><i class="fas fa-cog text-xl"></i><span class="text-xs font-medium">Settings</span></a>
            </div>
        </div>`;
    };

    // ==========================================
    // PAGE: EDIT TEMPLATE - Helper Functions
    // ==========================================
    // Check if user has full-site template (uses active template for multi-template)
    function isFullSiteTemplate(tpl) {
        const t = tpl || getActiveTemplate() || D.user_template;
        return t?.template_type === 'full-site';
    }
    
    function pbSection(title, icon, contentHtml, open = false, fullSiteOnly = false) {
        const id = 'pb-' + title.toLowerCase().replace(/[^a-z0-9]/g, '-');
        const badge = fullSiteOnly ? '<span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded ml-2">Full Site Only</span>' : '';
        // Hide full-site-only sections if user has landing-page template
        const isHidden = fullSiteOnly && !isFullSiteTemplate();
        return `
        <div class="pb-section rounded-xl border ${fullSiteOnly ? 'border-purple-500/20' : 'border-white/5'} overflow-hidden ${isHidden ? 'hidden' : ''}" id="${id}" data-full-site-only="${fullSiteOnly}">
            <button type="button" onclick="togglePbSection('${id}')" class="w-full flex items-center justify-between p-4 bg-white/[0.03] hover:bg-white/[0.06] transition-colors text-left">
                <span class="flex items-center gap-2 text-sm font-semibold text-white"><i class="fas fa-${icon} ${fullSiteOnly ? 'text-purple-400' : 'text-brand-400'} text-xs"></i>${esc(title)}${badge}</span>
                <i class="fas fa-chevron-down text-xs text-gray-500 pb-chevron transition-transform ${open ? 'rotate-180' : ''}"></i>
            </button>
            <div class="pb-section-body p-4 space-y-3 ${open ? '' : 'hidden'}">
                ${contentHtml}
            </div>
        </div>`;
    }

    function pbField(label, path, value, type = 'text') {
        const v = esc(value || '');
        if (type === 'textarea') return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><textarea data-path="${path}" rows="3" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none">${v}</textarea></div>`;
        if (type === 'color') return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><div class="flex gap-2 items-center"><input type="color" data-path="${path}" value="${v || '#6366f1'}" class="pf w-10 h-10 rounded-lg border border-white/10 bg-transparent cursor-pointer"><input type="text" data-path="${path}-hex" value="${v || '#6366f1'}" class="w-28 px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white font-mono" readonly></div></div>`;
        return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><input data-path="${path}" type="${type}" value="${v}" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500"></div>`;
    }

    function getNestedVal(obj, path) {
        // Translate item_N_field paths into normalized array format
        // e.g. services.item_1_title → looks in services.items[0].title
        const itemMatch = path.match(/^(.+)\.item_(\d+)_(.+)$/);
        if (itemMatch) {
            const sectionPath = itemMatch[1];
            const itemIdx     = parseInt(itemMatch[2]) - 1;
            const fieldName   = itemMatch[3];
            const fieldMap = { desc: 'description' };
            const mappedField = fieldMap[fieldName] || fieldName;

            // Walk to the section object
            const section = sectionPath.split('.').reduce((o, k) => (o && o[k] !== undefined ? o[k] : null), obj);
            if (!section) return '';

            // Support both section.items[] and section[] (flat array)
            const items = Array.isArray(section) ? section
                        : (Array.isArray(section.items) ? section.items : null);

            if (items && items[itemIdx] !== undefined) {
                const item = items[itemIdx];
                // page_content sub-fields
                if (fieldName === 'page_hero_text') return item?.page_content?.hero_text || '';
                if (fieldName === 'page_detail')    return item?.page_content?.detail    || '';
                if (fieldName === 'page_services') {
                    const sv = item?.page_content?.services;
                    return Array.isArray(sv) ? sv.join(', ') : (sv || '');
                }
                // features: may be array or comma string
                if (fieldName === 'features') {
                    const fv = item?.features;
                    return Array.isArray(fv) ? fv.join(', ') : (fv || '');
                }
                const val = item?.[mappedField] ?? item?.[fieldName] ?? '';
                return typeof val === 'object' ? JSON.stringify(val) : (val || '');
            }
            // Fall back to flat key on the section object itself
            return section?.[`item_${itemMatch[2]}_${fieldName}`] ?? '';
        }

        // Handle hero.credential_N → hero.credentials[N-1].text
        const credMatch = path.match(/^hero\.credential_(\d+)$/);
        if (credMatch) {
            const idx = parseInt(credMatch[1]) - 1;
            const creds = obj?.hero?.credentials;
            if (Array.isArray(creds) && creds[idx]) {
                return creds[idx].text || '';
            }
            return obj?.hero?.[`credential_${credMatch[1]}`] || '';
        }

        return path.split('.').reduce((o, k) => {
            if (o === null || o === undefined) return '';
            if (/^\d+$/.test(k)) return o[parseInt(k)] ?? '';
            return o[k] ?? '';
        }, obj);
    }

    // Reverse of getNestedVal: writes form field values back into the structured format
    function setNestedVal(obj, path, value) {
        // Handle item_N_field patterns → section.items[N-1].mappedField
        const itemMatch = path.match(/^(.+)\.item_(\d+)_(.+)$/);
        if (itemMatch) {
            const sectionPath = itemMatch[1];
            const itemIdx = parseInt(itemMatch[2]) - 1;
            const fieldName = itemMatch[3];
            const fieldMap = { desc: 'description' };
            const mappedField = fieldMap[fieldName] || fieldName;

            // Walk/create to the section object
            const sectionParts = sectionPath.split('.');
            let section = obj;
            for (const sp of sectionParts) {
                if (section[sp] === undefined || section[sp] === null) section[sp] = {};
                if (typeof section[sp] !== 'object') section[sp] = {};
                section = section[sp];
            }

            // Ensure items array exists (preserve existing, create if missing)
            if (!Array.isArray(section.items)) section.items = [];
            // Extend array if needed
            while (section.items.length <= itemIdx) section.items.push({});

            const item = section.items[itemIdx];

            // page_content sub-fields → item.page_content.X
            if (fieldName === 'page_hero_text') {
                if (!item.page_content || typeof item.page_content !== 'object') item.page_content = {};
                item.page_content.hero_text = value;
                return;
            }
            if (fieldName === 'page_detail') {
                if (!item.page_content || typeof item.page_content !== 'object') item.page_content = {};
                item.page_content.detail = value;
                return;
            }
            if (fieldName === 'page_services') {
                if (!item.page_content || typeof item.page_content !== 'object') item.page_content = {};
                item.page_content.services = value ? value.split(',').map(s => s.trim()).filter(Boolean) : [];
                return;
            }
            // features: store as array
            if (fieldName === 'features') {
                item.features = value ? value.split(',').map(s => s.trim()).filter(Boolean) : [];
                return;
            }

            item[mappedField] = value;
            return;
        }

        // Handle hero.credential_N → hero.credentials[N-1].text
        const credMatch = path.match(/^hero\.credential_(\d+)$/);
        if (credMatch) {
            const idx = parseInt(credMatch[1]) - 1;
            if (!obj.hero || typeof obj.hero !== 'object') obj.hero = {};
            if (!Array.isArray(obj.hero.credentials)) obj.hero.credentials = [];
            while (obj.hero.credentials.length <= idx) obj.hero.credentials.push({});
            obj.hero.credentials[idx].text = value;
            return;
        }

        // Default: normal dot-path traversal (handles custom_pages.0.title, branding.tagline, etc.)
        const parts = path.split('.');
        let current = obj;
        for (let i = 0; i < parts.length - 1; i++) {
            const part = parts[i];
            const nextKey = parts[i + 1];
            if (current[part] === undefined || current[part] === null) {
                current[part] = /^\d+$/.test(nextKey) ? [] : {};
            }
            if (typeof current[part] !== 'object') {
                current[part] = /^\d+$/.test(nextKey) ? [] : {};
            }
            current = current[part];
        }
        current[parts[parts.length - 1]] = value;
    }

    window.togglePbSection = function(id) {
        const sec = document.getElementById(id);
        if (!sec) return;
        const body = sec.querySelector('.pb-section-body');
        const chev = sec.querySelector('.pb-chevron');
        body.classList.toggle('hidden');
        chev.classList.toggle('rotate-180');
    };

    window.applyColorPreset = function(preset) {
        const presets = {
            professional_blue: { primary: '#1e40af', secondary: '#3b82f6', accent: '#60a5fa' },
            elegant_dark: { primary: '#1f2937', secondary: '#4b5563', accent: '#9ca3af' },
            modern_purple: { primary: '#6d28d9', secondary: '#8b5cf6', accent: '#a78bfa' },
            forest_green: { primary: '#065f46', secondary: '#10b981', accent: '#34d399' },
            warm_red: { primary: '#991b1b', secondary: '#ef4444', accent: '#fca5a5' },
            gold_black: { primary: '#1a1a1a', secondary: '#d4a017', accent: '#f5d060' }
        };
        const p = presets[preset];
        if (!p) return;
        const setColor = (path, val) => {
            const el = document.querySelector(`[data-path="${path}"]`);
            if (el) { el.value = val; el.dispatchEvent(new Event('input')); }
            const hex = document.querySelector(`[data-path="${path}-hex"]`);
            if (hex) hex.value = val;
        };
        setColor('branding.primary_color', p.primary);
        setColor('branding.secondary_color', p.secondary);
        setColor('branding.accent_color', p.accent);
        toast('Color preset applied');
    };

    // ==========================================
    // PAGE: EDIT TEMPLATE
    // ==========================================
    pages.template = function() {
        pageTitle.textContent = 'Edit Template';
        const allTemplates = D.user_templates || [];
        // Use active template from multi-template array, fall back to legacy single template
        const activeTpl = getActiveTemplate();
        const t = activeTpl || D.user_template;
        const tc = (activeTpl ? activeTpl.content_decoded : D.template_content) || {};

        if (!t) {
            // No template — show available templates
            const avail = D.available_templates || [];
            content.innerHTML = `
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-2">Choose a Template</h3>
                <p class="text-gray-400 text-sm mb-6">Select an industry template to get started.</p>
                ${avail.length === 0 ? '<p class="text-gray-500">No templates available. Contact support.</p>' :
                `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">${avail.map(tpl => `
                    <div class="rounded-xl border border-white/5 overflow-hidden bg-white/[0.02] hover:bg-white/[0.04] transition-colors">
                        <div class="h-40 bg-gradient-to-br from-brand-500/20 to-purple-500/20 flex items-center justify-center">
                            ${tpl.thumbnail_url ? `<img src="${esc(tpl.thumbnail_url)}" class="w-full h-full object-cover">` : `<i class="fas fa-palette text-4xl text-brand-400/50"></i>`}
                        </div>
                        <div class="p-4">
                            <h4 class="font-bold mb-1">${esc(tpl.name)}</h4>
                            <p class="text-xs text-gray-400 mb-3">${esc(tpl.industry_name || '')}</p>
                            <button onclick="selectTemplate(${tpl.id})" class="w-full py-2.5 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity">Select</button>
                        </div>
                    </div>
                `).join('')}</div>`}
            </div>`;
            return;
        }

        // Has template — show full editor with collapsible sections
        const g = (path) => {
            const val = getNestedVal(tc, path);
            return typeof val === 'object' ? JSON.stringify(val) : (val || '');
        };
        const previewUrl = getPreviewUrl();
        const liveUrl = getLiveSiteUrl(t);
        const domainValue = normalizeDomain(t.domain || '');

        content.innerHTML = `
        ${(() => {
            const planSlug = (D.subscription?.plan_slug || D.subscription?.plan_name || '').toLowerCase();
            const isPro = planSlug === 'pro';
            const catalogTemplates = D.available_templates || [];

            // Pro users: show full catalog dropdown to switch to any template
            if (isPro && catalogTemplates.length > 0) {
                const currentTplId = t.template_id;
                return `<div class="flex items-center gap-3 mb-4 flex-wrap">
                    <span class="text-sm text-gray-400">Template:</span>
                    <select id="pro-template-switcher" class="px-3 py-1.5 rounded-lg text-sm font-medium bg-white/5 border border-white/10 text-white focus:outline-none focus:border-brand-500 cursor-pointer">
                        ${catalogTemplates.map(ct => {
                            const isActive = ct.id == currentTplId;
                            return `<option value="${ct.id}" ${isActive ? 'selected' : ''} class="bg-surface-900">${esc(ct.name)}${ct.industry_name ? ' — ' + esc(ct.industry_name) : ''}${isActive ? ' (current)' : ''}</option>`;
                        }).join('')}
                    </select>
                    <span class="text-xs text-purple-400"><i class="fas fa-crown mr-1"></i>Pro — switch anytime</span>
                </div>`;
            }

            // Non-Pro with multiple templates: dropdown to switch between owned templates
            if (allTemplates.length > 1) {
                return `<div class="flex items-center gap-3 mb-4 flex-wrap">
                    <span class="text-sm text-gray-400">Editing:</span>
                    <select onchange="location.hash='template/'+this.value" class="px-3 py-1.5 rounded-lg text-sm font-medium bg-white/5 border border-white/10 text-white focus:outline-none focus:border-brand-500 cursor-pointer">
                        ${allTemplates.map((tpl, idx) => {
                            const d = normalizeDomain(tpl.domain);
                            return `<option value="${idx}" ${idx === activeTemplateIdx ? 'selected' : ''} class="bg-surface-900">${d || 'No domain set'} — ${esc(tpl.template_name)}</option>`;
                        }).join('')}
                    </select>
                </div>`;
            }

            // Single template: static display
            if (allTemplates.length === 1) {
                const d = normalizeDomain(allTemplates[0].domain);
                return `<div class="flex items-center gap-3 mb-4">
                    <span class="text-sm text-gray-400">Editing:</span>
                    <span class="px-3 py-1.5 rounded-lg text-sm font-medium bg-white/5 text-white">${d || esc(allTemplates[0].template_name)}</span>
                </div>`;
            }
            return '';
        })()}
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-6 border-b border-white/5 flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h3 class="text-lg font-bold"><i class="fas fa-palette mr-2 text-brand-400"></i>${domainValue ? esc(domainValue) : esc(t.template_name)}</h3>
                    <p class="text-sm text-gray-400">${domainValue ? esc(t.template_name) + ' · ' : ''}Last saved: ${fmtDate(t.updated_at)}</p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    ${D.user?.username ? `<button type="button" onclick="openPreviewDraft('${esc(D.user.username)}')" class="px-3 py-2 rounded-lg bg-white/5 text-gray-300 text-sm hover:bg-white/10 transition-colors"><i class="fas fa-eye mr-1"></i>Preview Draft</button>` : ''}
                    ${liveUrl ? `<a href="${esc(liveUrl)}" target="_blank" rel="noopener noreferrer" class="px-3 py-2 rounded-lg bg-white/5 text-gray-300 text-sm hover:bg-white/10 transition-colors"><i class="fas fa-globe mr-1"></i>Open Live Site</a>` : '<span class="px-3 py-2 rounded-lg bg-amber-500/15 text-amber-300 text-sm"><i class="fas fa-link mr-1"></i>No domain set</span>'}
                    ${t.status !== 'published' ? `<button onclick="publishTemplate()" class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-semibold transition-colors"><i class="fas fa-globe mr-1"></i>Publish</button>` : '<span class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm"><i class="fas fa-check-circle mr-1"></i>Published</span>'}
                </div>
            </div>
            <div class="p-6">
                <form id="user-edit-tpl-form" class="space-y-3">
                    <input type="hidden" name="template_id" value="${t.template_id}">

                    <!-- AI Page Builder Button -->
                    <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20 mb-4">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div>
                                <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h4>
                                <p class="text-xs text-gray-400 mt-1">Let AI help you fill in the template content automatically</p>
                            </div>
                            <button type="button" onclick="openMakeItForMe()" class="px-4 py-2 rounded-lg bg-gradient-to-r from-purple-500 to-brand-500 text-white text-sm font-medium hover:opacity-90 transition-opacity">
                                <i class="fas fa-wand-magic-sparkles mr-1"></i> Make It For Me
                            </button>
                        </div>
                    </div>

                    ${pbSection('Branding', 'palette', `
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            ${pbField('Business Name', 'meta.business_name', g('meta.business_name'))}
                            ${pbField('Tagline', 'branding.tagline', g('branding.tagline'))}
                        </div>
                        ${(() => {
                            const planSlug = (D.subscription?.plan_slug || '').toLowerCase();
                            const isPro = planSlug === 'pro' || planSlug === 'pro-care';
                            const catalogTemplates = D.available_templates || [];
                            const allTpls = D.user_templates || [];
                            if (isPro && catalogTemplates.length > 0) {
                                return `<div>
                                    <label class="block text-xs font-medium text-gray-400 mb-1">Template <span class="text-purple-400 text-[10px] ml-1"><i class="fas fa-crown"></i> Pro</span></label>
                                    <select id="branding-template-switcher" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 cursor-pointer">
                                        ${catalogTemplates.map(ct => {
                                            const isActive = ct.id == t.template_id;
                                            return '<option value="' + ct.id + '"' + (isActive ? ' selected' : '') + ' class="bg-surface-900">' + esc(ct.name) + (ct.industry_name ? ' — ' + esc(ct.industry_name) : '') + (isActive ? ' (current)' : '') + '</option>';
                                        }).join('')}
                                    </select>
                                    <p class="text-[11px] text-gray-500 mt-1">Switch to any template — your content will be preserved.</p>
                                </div>`;
                            }
                            if (allTpls.length > 1) {
                                return `<div>
                                    <label class="block text-xs font-medium text-gray-400 mb-1">Template</label>
                                    <select id="branding-template-switcher" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 cursor-pointer">
                                        ${allTpls.map((tpl, idx) => {
                                            const isActive = idx === activeTemplateIdx;
                                            return '<option value="' + idx + '" data-mode="owned"' + (isActive ? ' selected' : '') + ' class="bg-surface-900">' + esc(tpl.template_name) + (isActive ? ' (current)' : '') + '</option>';
                                        }).join('')}
                                    </select>
                                    <p class="text-[11px] text-gray-500 mt-1">Switch between your purchased templates.</p>
                                </div>`;
                            }
                            return `<div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Template</label>
                                <div class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white">${esc(t.template_name || 'Default Template')}</div>
                                <p class="text-[11px] text-gray-500 mt-1"><a href="/templates-gallery.php" class="text-brand-400 hover:underline">Browse more templates</a></p>
                            </div>`;
                        })()}
                        <div class="grid grid-cols-3 gap-3">
                            ${pbField('Primary Color', 'branding.primary_color', g('branding.primary_color'), 'color')}
                            ${pbField('Secondary Color', 'branding.secondary_color', g('branding.secondary_color'), 'color')}
                            ${pbField('Accent Color', 'branding.accent_color', g('branding.accent_color'), 'color')}
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-2">Color Presets</label>
                            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                                ${[
                                    {name:'Professional Blue', val:'professional_blue', colors:['#1e40af','#3b82f6','#60a5fa']},
                                    {name:'Elegant Dark', val:'elegant_dark', colors:['#1f2937','#4b5563','#9ca3af']},
                                    {name:'Modern Purple', val:'modern_purple', colors:['#6d28d9','#8b5cf6','#a78bfa']},
                                    {name:'Forest Green', val:'forest_green', colors:['#065f46','#10b981','#34d399']},
                                    {name:'Warm Red', val:'warm_red', colors:['#991b1b','#ef4444','#fca5a5']},
                                    {name:'Gold & Black', val:'gold_black', colors:['#1a1a1a','#d4a017','#f5d060']}
                                ].map(p => `
                                    <button type="button" onclick="applyColorPreset('${p.val}')" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors text-left">
                                        <div class="flex gap-1 mb-1">${p.colors.map(c => `<span class="w-3 h-3 rounded-full" style="background:${c}"></span>`).join('')}</div>
                                        <span class="text-[10px] text-gray-400 leading-tight block">${p.name}</span>
                                    </button>
                                `).join('')}
                            </div>
                        </div>
                    `, true)}

                    ${pbSection('Hero', 'star', `
                        ${pbField('Headline', 'hero.headline', g('hero.headline'))}
                        ${pbField('Subheadline', 'hero.subheadline', g('hero.subheadline'))}
                        ${pbField('Tagline', 'hero.tagline', g('hero.tagline'))}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            ${pbField('CTA Primary Text', 'hero.cta_primary.text', g('hero.cta_primary.text'))}
                            ${pbField('CTA Primary Link', 'hero.cta_primary.link', g('hero.cta_primary.link'))}
                            ${pbField('CTA Secondary Text', 'hero.cta_secondary.text', g('hero.cta_secondary.text'))}
                            ${pbField('Email', 'hero.email', g('hero.email'), 'email')}
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            ${[1,2,3].map(i => pbField('Credential ' + i, 'hero.credential_' + i, g('hero.credential_' + i))).join('')}
                        </div>
                    `)}

                    ${pbSection('About', 'user', `
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            ${pbField('Name', 'about.name', g('about.name'))}
                            ${pbField('Title', 'about.title', g('about.title'))}
                        </div>
                        ${pbField('Bio', 'about.bio', g('about.bio'), 'textarea')}
                        ${pbField('Image URL', 'about.image_url', g('about.image_url'), 'url')}
                        ${pbField('Badges (comma-separated)', 'about.badges', g('about.badges'))}
                    `)}

                    ${pbSection('Services', 'briefcase', `
                        ${pbField('Section Title', 'services.section_title', g('services.section_title'))}
                        ${pbField('Section Description', 'services.section_description', g('services.section_description'), 'textarea')}
                        ${[1,2,3,4].map(i => `
                            <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                                <span class="text-xs font-medium text-gray-500 block mb-2">Service ${i}</span>
                                <div class="grid grid-cols-2 gap-3">
                                    ${pbField('Icon', 'services.item_' + i + '_icon', g('services.item_' + i + '_icon'))}
                                    ${pbField('Title', 'services.item_' + i + '_title', g('services.item_' + i + '_title'))}
                                </div>
                                ${pbField('Description', 'services.item_' + i + '_desc', g('services.item_' + i + '_desc'), 'textarea')}
                                ${pbField('Features (comma-separated)', 'services.item_' + i + '_features', g('services.item_' + i + '_features'))}
                                <div class="mt-2 p-2 rounded-lg bg-purple-500/5 border border-purple-500/10">
                                    <span class="text-xs font-medium text-purple-400 block mb-2"><i class="fas fa-file-alt mr-1"></i>Service Page Content</span>
                                    ${pbField('Page Hero Text', 'services.item_' + i + '_page_hero_text', g('services.item_' + i + '_page_hero_text'))}
                                    ${pbField('Page Detail', 'services.item_' + i + '_page_detail', g('services.item_' + i + '_page_detail'), 'textarea')}
                                    ${pbField('Page Services (comma-separated)', 'services.item_' + i + '_page_services', g('services.item_' + i + '_page_services'))}
                                </div>
                            </div>
                        `).join('')}
                    `)}

                    ${pbSection('Testimonials', 'quote-right', `
                        ${[1,2,3].map(i => `
                            <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                                <span class="text-xs font-medium text-gray-500 block mb-2">Testimonial ${i}</span>
                                ${pbField('Name', 'testimonials.item_' + i + '_name', g('testimonials.item_' + i + '_name'))}
                                ${pbField('Text', 'testimonials.item_' + i + '_text', g('testimonials.item_' + i + '_text'), 'textarea')}
                                ${pbField('Rating (1-5)', 'testimonials.item_' + i + '_rating', g('testimonials.item_' + i + '_rating'), 'number')}
                            </div>
                        `).join('')}
                    `, false, true)}

                    ${pbSection('Contact', 'phone-alt', `
                        ${pbField('Section Heading', 'contact.heading', g('contact.heading'))}
                        ${pbField('Subheading', 'contact.subheading', g('contact.subheading'))}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            ${pbField('Phone', 'contact.phone', g('contact.phone'), 'tel')}
                            ${pbField('Email', 'contact.email', g('contact.email'), 'email')}
                        </div>
                        ${pbField('Address Line 1', 'contact.address.line1', g('contact.address.line1') || g('contact.address_1'))}
                        ${pbField('Address Line 2', 'contact.address.line2', g('contact.address.line2') || g('contact.address_2'))}
                    `)}

                    ${pbSection('FAQ', 'question-circle', `
                        ${[1,2,3].map(i => `
                            <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                                <span class="text-xs font-medium text-gray-500 block mb-2">FAQ ${i}</span>
                                ${pbField('Question', 'faq.item_' + i + '_question', g('faq.item_' + i + '_question'))}
                                ${pbField('Answer', 'faq.item_' + i + '_answer', g('faq.item_' + i + '_answer'), 'textarea')}
                            </div>
                        `).join('')}
                    `, false, true)}

                    ${pbSection('Statistics', 'chart-bar', `
                        <div class="grid grid-cols-3 gap-3">
                            ${pbField('Years Experience', 'stats.years_experience', g('stats.years_experience'), 'number')}
                            ${pbField('Cases / Projects', 'stats.cases_won', g('stats.cases_won'), 'number')}
                            ${pbField('Success Rate %', 'stats.success_rate', g('stats.success_rate'), 'number')}
                        </div>
                    `, false, true)}

                    ${pbSection('Custom Pages', 'file-alt', `
                        <p class="text-xs text-gray-400 mb-3">Add up to 5 custom pages (e.g. Privacy Policy, Terms of Service).</p>
                        <div id="user-custom-pages-list" class="space-y-3">
                            ${(() => {
                                const cp = tc.custom_pages || [];
                                if (!cp.length) return '';
                                return cp.slice(0, 5).map((pg, i) => `
                                    <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5 custom-page-entry">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-xs font-medium text-gray-500">Page ${i + 1}</span>
                                            <button type="button" onclick="this.closest('.custom-page-entry').remove(); updateCustomPageCount()" class="text-xs text-red-400 hover:text-red-300"><i class="fas fa-trash mr-1"></i>Remove</button>
                                        </div>
                                        ${pbField('Page Title', 'custom_pages.' + i + '.title', pg.title || '')}
                                        ${pbField('Page Content', 'custom_pages.' + i + '.content', pg.content || '', 'textarea')}
                                    </div>
                                `).join('');
                            })()}
                        </div>
                        <button type="button" onclick="addUserCustomPage()" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                            <i class="fas fa-plus mr-2"></i>Add Custom Page
                        </button>
                        <p class="text-xs text-gray-500 mt-2"><span id="user-custom-pages-count">0</span>/5 custom pages</p>
                    `, false, true)}

                    ${pbSection('Page Structure', 'sitemap', `
                        <p class="text-xs text-gray-400 mb-3">Choose which sections appear on the homepage vs as separate pages.</p>
                        <div class="grid grid-cols-3 gap-3">
                            ${['about', 'testimonials', 'contact'].map(sec => {
                                const cfg = (tc.page_structure || {})[sec] || {};
                                const onHome = cfg.show_on_homepage !== false;
                                const asPage = cfg.show_as_page === true || cfg.show_as_page === 'true';
                                return `
                                <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                                    <div class="text-sm font-medium text-white mb-2">${sec.charAt(0).toUpperCase() + sec.slice(1)}</div>
                                    <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                                        <input type="checkbox" data-path="page_structure.${sec}.show_on_homepage" class="pf w-3.5 h-3.5 rounded" ${onHome ? 'checked' : ''}>
                                        <span>Show on homepage</span>
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-gray-400">
                                        <input type="checkbox" data-path="page_structure.${sec}.show_as_page" class="pf w-3.5 h-3.5 rounded" ${asPage ? 'checked' : ''}>
                                        <span>Separate page</span>
                                    </label>
                                </div>`;
                            }).join('')}
                        </div>
                    `, false, true)}

                    ${pbSection('Navigation Settings', 'compass', `
                        <p class="text-xs text-gray-400 mb-3">Choose which navigation item gets the dropdown menu.</p>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Dropdown Menu Location</label>
                            <select data-path="navigation.dropdown_section" class="pf w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                                <option value="services" ${(tc.navigation?.dropdown_section || 'services') === 'services' ? 'selected' : ''}>Services (default)</option>
                                <option value="about" ${tc.navigation?.dropdown_section === 'about' ? 'selected' : ''}>About</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Service pages and custom pages will appear under this dropdown.</p>
                        </div>
                    `, false, true)}

                    ${pbSection('Social Links', 'share-alt', `
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            ${pbField('Facebook', 'social_links.facebook', g('social_links.facebook'), 'url')}
                            ${pbField('Instagram', 'social_links.instagram', g('social_links.instagram'), 'url')}
                            ${pbField('Yelp', 'social_links.yelp', g('social_links.yelp'), 'url')}
                            ${pbField('Google', 'social_links.google', g('social_links.google'), 'url')}
                            ${pbField('LinkedIn', 'social_links.linkedin', g('social_links.linkedin'), 'url')}
                            ${pbField('TikTok', 'social_links.tiktok', g('social_links.tiktok'), 'url')}
                        </div>
                    `)}

                    ${pbSection('Footer & CTA', 'flag-checkered', `
                        ${pbField('Footer Message', 'footer.message', g('footer.message'))}
                    `)}

                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>`;

        // Sync color pickers with hex displays
        content.querySelectorAll('input[type="color"]').forEach(cp => {
            cp.addEventListener('input', () => {
                const hexInput = cp.nextElementSibling;
                if (hexInput) hexInput.value = cp.value;
            });
        });

        // Initialize custom page counter after render
        if (typeof updateCustomPageCount === 'function') updateCustomPageCount();

        // Form submission
        document.getElementById('user-edit-tpl-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fields = content.querySelectorAll('.pf');

            // Start with a deep clone of existing content so fields not in the form are preserved
            const existingContent = getActiveTemplateContent() || {};
            const data = JSON.parse(JSON.stringify(existingContent));

            fields.forEach(f => {
                const path = f.dataset.path;
                if (!path || path.endsWith('-hex')) return;
                // Skip blank item_N_* fields — prevents wiping normalized array data
                if (/\.item_\d+_/.test(path) && f.value === '' && f.type !== 'checkbox') return;
                const val = f.type === 'checkbox' ? f.checked : f.value;
                setNestedVal(data, path, val);
            });
            const r = await api('save_user_template', {
                template_id: t.template_id,
                content: JSON.stringify(data),
                domain: t.domain || '',
                slug: t.slug || t.page_slug || 'home'
            });
            if (r.success) {
                D.template_content = data;
                D.user_template = {
                    ...D.user_template,
                    domain: r.domain || '',
                    updated_at: r.updated_at || D.user_template?.updated_at
                };
                // Sync back to multi-template array
                if (D.user_templates && D.user_templates[activeTemplateIdx]) {
                    D.user_templates[activeTemplateIdx].content_decoded = data;
                    D.user_templates[activeTemplateIdx].domain = r.domain || '';
                    D.user_templates[activeTemplateIdx].updated_at = r.updated_at || D.user_templates[activeTemplateIdx].updated_at;
                }
                toast('Template saved successfully!');
                // 2.1 – Refresh live-site button & timestamp without full re-render
                const newLiveUrl = getLiveSiteUrl();
                const toolbar = content.querySelector('.flex.gap-2.flex-wrap');
                if (toolbar) {
                    if (newLiveUrl) {
                        toolbar.querySelectorAll('span').forEach(s => {
                            if (s.textContent.includes('No domain set')) s.remove();
                        });
                        let liveLink = toolbar.querySelector('a[href^="https://"][target="_blank"]');
                        if (liveLink) { liveLink.href = newLiveUrl; }
                        else {
                            const a = document.createElement('a');
                            a.href = newLiveUrl; a.target = '_blank'; a.rel = 'noopener noreferrer';
                            a.className = 'px-3 py-2 rounded-lg bg-white/5 text-gray-300 text-sm hover:bg-white/10 transition-colors';
                            a.innerHTML = '<i class="fas fa-globe mr-1"></i>Open Live Site';
                            toolbar.appendChild(a);
                        }
                    }
                }
                const savedLbl = content.querySelector('.text-sm.text-gray-400');
                if (savedLbl && savedLbl.textContent.includes('Last saved:')) {
                    savedLbl.textContent = 'Last saved: ' + fmtDate(r.updated_at || new Date().toISOString());
                }
            }
            else toast(r.message || 'Failed to save', 'error');
        });

        // Pro template switcher: switch to any catalog template
        const proSwitcher = document.getElementById('pro-template-switcher');
        if (proSwitcher) {
            proSwitcher.addEventListener('change', async () => {
                const newTplId = parseInt(proSwitcher.value);
                if (newTplId === t.template_id) return; // already on this template
                // Check if user already has this template locally
                const ownedIdx = allTemplates.findIndex(tpl => tpl.template_id == newTplId);
                if (ownedIdx >= 0) {
                    activeTemplateIdx = ownedIdx;
                    navigate();
                    return;
                }
                // Not owned yet — call select_template API
                proSwitcher.disabled = true;
                const r = await api('select_template', { template_id: newTplId });
                if (r.success) {
                    toast('Template switched! Reloading...');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    toast(r.message || 'Failed to switch template', 'error');
                    proSwitcher.value = t.template_id; // revert
                    proSwitcher.disabled = false;
                }
            });
        }

        // Branding section template switcher
        const brandingSwitcher = document.getElementById('branding-template-switcher');
        if (brandingSwitcher) {
            brandingSwitcher.addEventListener('change', async () => {
                const isOwned = brandingSwitcher.selectedOptions[0]?.dataset.mode === 'owned';
                if (isOwned) {
                    // Switch between owned templates by index
                    const idx = parseInt(brandingSwitcher.value);
                    if (idx === activeTemplateIdx) return;
                    activeTemplateIdx = idx;
                    location.hash = 'template/' + idx;
                    return;
                }
                // Pro catalog: switch by template_id
                const newTplId = parseInt(brandingSwitcher.value);
                if (newTplId === t.template_id) return;
                const ownedIdx = allTemplates.findIndex(tpl => tpl.template_id == newTplId);
                if (ownedIdx >= 0) {
                    activeTemplateIdx = ownedIdx;
                    navigate();
                    return;
                }
                brandingSwitcher.disabled = true;
                const r = await api('select_template', { template_id: newTplId });
                if (r.success) {
                    toast('Template switched! Reloading...');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    toast(r.message || 'Failed to switch template', 'error');
                    brandingSwitcher.value = t.template_id;
                    brandingSwitcher.disabled = false;
                }
            });
        }
    };

    window.selectTemplate = async function(templateId) {
        const result = await api('select_template', { template_id: templateId });
        if (result.success) {
            toast('Template selected! Reloading...');
            setTimeout(() => location.reload(), 1000);
        } else {
            toast(result.message || 'Failed to select template', 'error');
        }
    };

    window.openMakeItForMe = function() {
        // Create modal if it doesn't exist
        let modal = document.getElementById('user-ai-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'user-ai-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            modal.innerHTML = `
                <div class="modal-overlay absolute inset-0" onclick="document.getElementById('user-ai-modal').classList.add('hidden')"></div>
                <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                    <div class="p-4 border-b border-white/10 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h3>
                        <button onclick="document.getElementById('user-ai-modal').classList.add('hidden')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="ai-chat-container" class="flex-1 overflow-y-auto p-4 space-y-4"></div>
                    <div class="p-4 border-t border-white/10">
                        <div class="flex gap-2">
                            <textarea id="ai-input" rows="2" placeholder="Describe your business... e.g. 'I'm a criminal defense attorney in Atlanta with 15 years of experience'" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                            <button id="ai-send-btn" class="px-4 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-brand-500 text-white font-medium hover:opacity-90 transition-opacity"><i class="fas fa-paper-plane"></i></button>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Tell me about your business and I'll help fill in your template fields automatically.</p>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Show modal
        modal.classList.remove('hidden');

        // Clear previous chat
        const chatContainer = document.getElementById('ai-chat-container');
        chatContainer.innerHTML = '';

        // Initialize MakeItForMe with the current form
        const form = document.getElementById('user-edit-tpl-form');
        if (window.MakeItForMe && form) {
            window.userAiInstance = new window.MakeItForMe({
                form: form,
                chatContainer: chatContainer,
                inputField: document.getElementById('ai-input'),
                sendButton: document.getElementById('ai-send-btn')
            });
        } else if (!window.MakeItForMe) {
            chatContainer.innerHTML = '<div class="text-center text-gray-500 py-8"><i class="fas fa-spinner fa-spin text-2xl mb-2"></i><p>Loading AI assistant...</p></div>';
        }
    };

    // Custom Pages helpers (2.3)
    window.addUserCustomPage = function() {
        const list = document.getElementById('user-custom-pages-list');
        if (!list) return;
        const count = list.querySelectorAll('.custom-page-entry').length;
        if (count >= 5) { toast('Maximum 5 custom pages allowed', 'error'); return; }
        const i = count;
        const div = document.createElement('div');
        div.className = 'p-3 rounded-lg bg-white/[0.02] border border-white/5 custom-page-entry';
        div.innerHTML = `
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-gray-500">Page ${i + 1}</span>
                <button type="button" onclick="this.closest('.custom-page-entry').remove(); updateCustomPageCount()" class="text-xs text-red-400 hover:text-red-300"><i class="fas fa-trash mr-1"></i>Remove</button>
            </div>
            ${pbField('Page Title', 'custom_pages.' + i + '.title', '')}
            ${pbField('Page Content', 'custom_pages.' + i + '.content', '', 'textarea')}
        `;
        list.appendChild(div);
        updateCustomPageCount();
    };

    window.updateCustomPageCount = function() {
        const list = document.getElementById('user-custom-pages-list');
        const counter = document.getElementById('user-custom-pages-count');
        if (list && counter) counter.textContent = list.querySelectorAll('.custom-page-entry').length;
    };

    window.publishTemplate = async function() {
        const liveUrl = getLiveSiteUrl();
        const message = liveUrl
            ? `Publish your site? Your live domain will be ${liveUrl}`
            : 'Publish your site? You can connect the live domain after publishing.';
        if (!confirm(message)) return;
        const result = await api('publish_user_template', { template_id: D.user_template.template_id });
        if (result.success) {
            toast('Site published!');
            setTimeout(() => location.reload(), 1000);
        } else {
            toast(result.message || 'Failed to publish', 'error');
        }
    };

    // ==========================================
    // PAGE: PREVIEW
    // ==========================================
    pages.preview = function() {
        pageTitle.textContent = 'Preview Site';
        const t = D.user_template;

        if (!t) {
            content.innerHTML = '<div class="flex items-center justify-center h-64 text-gray-400"><div class="text-center"><i class="fas fa-palette text-4xl mb-4 opacity-50"></i><p>Select a template first.</p><a href="#template" class="text-brand-400 hover:underline">Choose Template</a></div></div>';
            return;
        }

        const previewUrl = getPreviewUrl();
        const liveUrl = getLiveSiteUrl(t);
        const username = D.user?.username || '';
        content.innerHTML = `
        <div class="space-y-5">
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <div class="flex items-center gap-4 mb-5">
                    <div class="w-12 h-12 rounded-xl bg-brand-500/15 flex items-center justify-center shrink-0"><i class="fas fa-eye text-brand-400 text-lg"></i></div>
                    <div>
                        <h3 class="text-base font-bold">Preview & Templates</h3>
                        <p class="text-sm text-gray-400">Preview your current draft or browse more templates on the KF Digitals portal.</p>
                    </div>
                </div>
                ${username ? `
                    <p class="text-xs text-gray-500 font-mono break-all mb-4">sales.kfdigitals.com/${esc(username)}</p>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" onclick="openPreviewDraft('${esc(username)}')"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold transition-colors">
                            <i class="fas fa-eye"></i> Preview Draft
                        </button>
                        <a href="/templates-gallery.php"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold transition-colors">
                            <i class="fas fa-th-large"></i> View More Templates
                        </a>
                    </div>
                ` : `
                    <p class="text-sm text-amber-300"><i class="fas fa-exclamation-circle mr-1"></i>No username is set on your account. Contact support to get your preview URL activated.</p>
                `}
            </div>

            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <div class="flex items-center gap-4 mb-5">
                    <div class="w-12 h-12 rounded-xl ${liveUrl ? 'bg-green-500/15' : 'bg-amber-500/15'} flex items-center justify-center shrink-0">
                        <i class="fas ${liveUrl ? 'fa-globe text-green-400' : 'fa-link text-amber-300'} text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold">Live Site</h3>
                        <p class="text-sm text-gray-400">Your published domain once the site goes live.</p>
                    </div>
                </div>
                ${liveUrl ? `
                    <p class="text-xs text-gray-500 font-mono break-all mb-4">${esc(liveUrl)}</p>
                    <a href="${esc(liveUrl)}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-green-600 hover:bg-green-700 text-white text-sm font-semibold transition-colors">
                        <i class="fas fa-arrow-up-right-from-square"></i> Open Live Site
                    </a>
                ` : `
                    <p class="text-sm text-gray-400 mb-4">No domain is configured yet. Add one in the template editor once the site is ready to go live.</p>
                    <a href="#template" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 text-sm font-semibold transition-colors">
                        <i class="fas fa-pen"></i> Add Domain in Editor
                    </a>
                `}
            </div>
        </div>`;
    };

    window.cancelSubscription = async function() {
        if (!confirm('Cancel your active plan? Your dashboard will fall back to the free tier.')) return;
        const result = await api('cancel_subscription');
        if (result.success) {
            D.subscription = null;
            toast('Subscription cancelled');
            pages.subscription();
            return;
        }
        toast(result.message || 'Failed to cancel subscription', 'error');
    };

    window.removeAddon = async function(addonId) {
        if (!confirm('Remove this add-on from your account?')) return;
        const result = await api('cancel_addon', { addon_id: addonId });
        if (result.success) {
            D.addons = (D.addons || []).filter(addon => String(addon.addon_id || addon.id) !== String(addonId));
            toast('Add-on removed');
            pages.subscription();
            return;
        }
        toast(result.message || 'Failed to remove add-on', 'error');
    };

    // ==========================================
    // PAGE: SUBSCRIPTION
    // ==========================================
    pages.subscription = function() {
        pageTitle.textContent = 'Subscription';
        const sub = D.subscription;
        const addons = D.addons || [];
        const availableAddons = D.available_addons || [];
        const activeAddonIds = getActiveAddonIds();

        let features = [];
        if (sub?.features) {
            try { features = JSON.parse(sub.features); } catch(e) {}
        }

        content.innerHTML = `
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Current Plan -->
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Current Plan</h3>
                ${sub ? `
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 rounded-xl gradient-accent flex items-center justify-center"><i class="fas fa-crown text-xl text-white"></i></div>
                        <div>
                            <div class="text-xl font-bold">${esc(sub.plan_name)}</div>
                            <div class="text-brand-400 font-semibold">${esc(getPriceLabel(sub.price, sub.billing_cycle))}</div>
                        </div>
                    </div>
                    <div class="space-y-2 mb-6">
                        ${(Array.isArray(features) ? features : []).map(f => `
                            <div class="flex items-center gap-2 text-sm"><i class="fas fa-check text-green-400"></i><span class="text-gray-300">${esc(f)}</span></div>
                        `).join('')}
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 text-sm">
                        <span class="text-gray-400">Status</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-500/15 text-green-400">Active</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 text-sm mt-2">
                        <span class="text-gray-400">Since</span>
                        <span class="text-gray-300">${fmtDate(sub.created_at)}</span>
                    </div>
                    <div class="flex gap-3 mt-4">
                        <button type="button" onclick="openSubscriptionModal()" class="flex-1 px-4 py-3 rounded-xl gradient-accent text-sm font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-arrow-up mr-2"></i>Change Plan</button>
                        <button type="button" onclick="cancelSubscription()" class="flex-1 px-4 py-3 rounded-xl bg-red-500/15 text-red-300 text-sm font-semibold hover:bg-red-500/20 transition-colors"><i class="fas fa-ban mr-2"></i>Cancel Plan</button>
                    </div>
                ` : `
                    <div class="rounded-2xl border border-white/5 bg-white/[0.02] p-5 mb-4">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-14 h-14 rounded-xl bg-white/5 flex items-center justify-center"><i class="fas fa-seedling text-xl text-gray-300"></i></div>
                            <div>
                                <div class="text-xl font-bold">Free</div>
                                <div class="text-gray-400 text-sm">Your paid subscription is inactive or has ended.</div>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm mb-5">
                            <div class="flex items-center gap-2"><i class="fas fa-check text-green-400"></i><span class="text-gray-300">Keep editing your template content</span></div>
                            <div class="flex items-center gap-2"><i class="fas fa-check text-green-400"></i><span class="text-gray-300">Use the dashboard draft preview</span></div>
                            <div class="flex items-center gap-2"><i class="fas fa-check text-green-400"></i><span class="text-gray-300">Upgrade anytime to reconnect hosting and maintenance</span></div>
                        </div>
                        <button type="button" onclick="openSubscriptionModal()" class="inline-flex items-center gap-2 px-5 py-2.5 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-rocket mr-1"></i>View Plans</button>
                    </div>
                `}
            </div>

            <!-- Add-Ons -->
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Add-Ons</h3>
                ${availableAddons.length > 0 ? `
                    <div class="space-y-3">${availableAddons.map(addon => {
                        const isActive = activeAddonIds.has(String(addon.id));
                        const isBlog = addon.slug === 'blog';
                        const isChatbot = addon.slug === 'chatbot';
                        const isSetup = addon.slug === 'web-setup-fee' || addon.slug === 'web-consultation';
                        const planSlug = (D.subscription?.plan_slug || D.subscription?.plan_name || '').toLowerCase();
                        const chatbotIncluded = isChatbot && (planSlug === 'growth' || planSlug === 'pro');
                        if (isSetup) return ''; // hide one-time setup items from add-on list
                        return `
                        <div class="p-4 rounded-xl bg-white/5 border border-white/5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-lg bg-brand-500/15 flex items-center justify-center shrink-0"><i class="fas fa-puzzle-piece text-brand-400"></i></div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium">${esc(addon.name)}</div>
                                        <div class="text-xs text-gray-400 mt-1">${esc(addon.description || '')}</div>
                                        <div class="text-sm font-bold ${(isBlog || chatbotIncluded) ? 'text-teal-400' : 'text-brand-400'} mt-2">${isBlog ? 'Free — Included with every plan' : chatbotIncluded ? 'Free — Included with ' + esc(D.subscription?.plan_name || 'your plan') : esc(getPriceLabel(addon.price, addon.billing_cycle))}</div>
                                    </div>
                                </div>
                                <div class="flex flex-col items-end gap-2 shrink-0">
                                    ${(isBlog || chatbotIncluded) ? `
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-teal-500/15 text-teal-400">${isActive ? 'Active' : 'Free'}</span>
                                        ${isBlog ? `<a href="#blog" class="px-3 py-1.5 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold hover:bg-brand-500/30 transition-colors">Blog Settings</a>` : ''}
                                    ` : `
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${isActive ? 'bg-green-500/15 text-green-400' : 'bg-white/10 text-gray-400'}">${isActive ? 'Active' : 'Not Active'}</span>
                                        ${isActive ? `<button type="button" onclick="removeAddon(${addon.id})" class="px-3 py-1.5 rounded-lg bg-red-500/15 text-red-300 text-xs font-semibold hover:bg-red-500/20 transition-colors">Remove</button>` : `<button type="button" onclick="purchaseAddon('${esc(addon.slug || '')}')" class="px-3 py-1.5 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold hover:bg-brand-500/30 transition-colors"><i class="fas fa-shopping-cart mr-1"></i>Purchase</button>`}
                                    `}
                                </div>
                            </div>
                        </div>`;
                    }).join('')}</div>
                ` : '<p class="text-gray-500 text-sm">No add-ons are configured yet.</p>'}
            </div>
        </div>`;
    };

    // ==========================================
    // PAGE: E-COMMERCE
    // ==========================================
    pages.ecommerce = function() {
        pageTitle.textContent = 'E-Commerce';
        if (typeof window._ecRenderPage === 'function') {
            window._ecRenderPage(content, pageTitle);
        } else {
            content.innerHTML = '<p class="text-gray-500">E-Commerce module not loaded.</p>';
        }
    };

    // ==========================================
    // PAGE: BOOKING
    // ==========================================
    pages.booking = function() {
        if (typeof window._bookingRenderPage === 'function') {
            window._bookingRenderPage(content, pageTitle);
        } else {
            content.innerHTML = '<p class="text-gray-500">Booking module not loaded.</p>';
        }
    };

    // ==========================================
    // PAGE: BLOG
    // ==========================================
    pages.blog = async function() {
        // Guard: if blog is disabled redirect to dashboard
        if (D.blog_enabled === false || D.blog_enabled === 0) {
            window.location.hash = '#dashboard';
            return;
        }
        pageTitle.textContent = 'Blog';
        if (typeof window._blogRenderPage === 'function') {
            await window._blogRenderPage(content, pageTitle);
        } else {
            content.innerHTML = '<p class="text-gray-500">Blog module not loaded.</p>';
        }
    };

    // ==========================================
    // PAGE: ANALYTICS (Growth + Pro plan perk)
    // ==========================================
    pages.analytics = function() {
        pageTitle.textContent = 'Analytics';

        // Plan gate
        if (!D.has_analytics) {
            content.innerHTML = `
            <div class="max-w-lg mx-auto text-center py-16">
                <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-brand-500 to-purple-500 flex items-center justify-center mx-auto mb-6"><i class="fas fa-chart-line text-3xl text-white"></i></div>
                <h2 class="text-2xl font-bold mb-3">Site Analytics</h2>
                <p class="text-gray-400 mb-6">Track your site visitors, device usage, peak traffic times, and chatbot interactions. Available on <strong class="text-brand-400">Growth</strong> and <strong class="text-brand-400">Pro</strong> plans.</p>
                <button onclick="openSubscriptionModal()" class="px-6 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-arrow-up mr-2"></i>Upgrade Plan</button>
            </div>`;
            return;
        }

        let currentPeriod = '30d';
        let chartInstances = {};

        function destroyCharts() {
            Object.values(chartInstances).forEach(c => { try { c.destroy(); } catch(e){} });
            chartInstances = {};
        }

        function renderShell() {
            content.innerHTML = `
            <div class="space-y-6">
                <!-- Period Tabs -->
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div class="flex gap-2" id="analytics-period-tabs">
                        <button data-period="7d" class="px-4 py-2 rounded-lg text-sm font-medium transition-all ${currentPeriod === '7d' ? 'gradient-accent text-white' : 'bg-white/5 text-gray-400 hover:text-white hover:bg-white/10'}">7 Days</button>
                        <button data-period="30d" class="px-4 py-2 rounded-lg text-sm font-medium transition-all ${currentPeriod === '30d' ? 'gradient-accent text-white' : 'bg-white/5 text-gray-400 hover:text-white hover:bg-white/10'}">30 Days</button>
                        <button data-period="90d" class="px-4 py-2 rounded-lg text-sm font-medium transition-all ${currentPeriod === '90d' ? 'gradient-accent text-white' : 'bg-white/5 text-gray-400 hover:text-white hover:bg-white/10'}">90 Days</button>
                    </div>
                    <div class="text-xs text-gray-500"><i class="fas fa-sync-alt mr-1"></i>Data refreshes on page load</div>
                </div>

                <!-- Stat Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4" id="analytics-stats">
                    ${[1,2,3,4].map(() => '<div class="bg-surface-900 rounded-xl border border-white/5 p-5 animate-pulse"><div class="h-8 bg-white/5 rounded mb-2"></div><div class="h-4 bg-white/5 rounded w-2/3"></div></div>').join('')}
                </div>

                <!-- Charts Row 1: Daily Views + Hourly -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                        <h3 class="text-sm font-semibold text-gray-300 mb-4"><i class="fas fa-chart-area mr-2 text-brand-400"></i>Daily Page Views</h3>
                        <div style="height:240px"><canvas id="chart-daily"></canvas></div>
                    </div>
                    <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                        <h3 class="text-sm font-semibold text-gray-300 mb-4"><i class="fas fa-clock mr-2 text-brand-400"></i>Most Active Time of Day</h3>
                        <div style="height:240px"><canvas id="chart-hourly"></canvas></div>
                    </div>
                </div>

                <!-- Charts Row 2: Devices + Referrers -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                        <h3 class="text-sm font-semibold text-gray-300 mb-4"><i class="fas fa-mobile-alt mr-2 text-brand-400"></i>Device Breakdown</h3>
                        <div style="height:240px" class="flex items-center justify-center"><canvas id="chart-devices"></canvas></div>
                    </div>
                    <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                        <h3 class="text-sm font-semibold text-gray-300 mb-4"><i class="fas fa-link mr-2 text-brand-400"></i>Top Referrers</h3>
                        <div id="analytics-referrers" class="space-y-3"></div>
                    </div>
                </div>

                <!-- Chatbot Analytics -->
                <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                    <h3 class="text-sm font-semibold text-gray-300 mb-4"><i class="fas fa-robot mr-2 text-brand-400"></i>Chatbot Interactions</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4" id="analytics-chatbot-stats"></div>
                    <div style="height:200px"><canvas id="chart-intents"></canvas></div>
                </div>
            </div>`;

            // Period tab listeners
            document.getElementById('analytics-period-tabs')?.addEventListener('click', e => {
                const btn = e.target.closest('[data-period]');
                if (!btn) return;
                currentPeriod = btn.dataset.period;
                destroyCharts();
                renderShell();
                loadData();
            });
        }

        async function loadData() {
            const r = await api('get_analytics', { period: currentPeriod }, 'GET');
            if (!r.success) {
                toast(r.message || 'Failed to load analytics', 'error');
                return;
            }
            const a = r.analytics;

            // Stat cards
            const avgDay = a.daily_views.length > 0 ? Math.round(a.total_views / a.daily_views.length) : 0;
            document.getElementById('analytics-stats').innerHTML = `
                <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-cyan-500 flex items-center justify-center shrink-0"><i class="fas fa-eye text-white"></i></div>
                    <div><div class="text-2xl font-bold">${a.total_views.toLocaleString()}</div><div class="text-xs text-gray-400">Total Views</div></div>
                </div>
                <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center shrink-0"><i class="fas fa-users text-white"></i></div>
                    <div><div class="text-2xl font-bold">${a.unique_visitors.toLocaleString()}</div><div class="text-xs text-gray-400">Unique Visitors</div></div>
                </div>
                <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center shrink-0"><i class="fas fa-chart-bar text-white"></i></div>
                    <div><div class="text-2xl font-bold">${avgDay}</div><div class="text-xs text-gray-400">Avg / Day</div></div>
                </div>
                <div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center shrink-0"><i class="fas fa-robot text-white"></i></div>
                    <div><div class="text-2xl font-bold">${a.chatbot.total_messages.toLocaleString()}</div><div class="text-xs text-gray-400">Chatbot Messages</div></div>
                </div>`;

            // Daily Views chart
            const dailyCtx = document.getElementById('chart-daily');
            if (dailyCtx && typeof Chart !== 'undefined') {
                chartInstances.daily = new Chart(dailyCtx, {
                    type: 'line',
                    data: {
                        labels: a.daily_views.map(d => { const dt = new Date(d.date + 'T00:00:00'); return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }),
                        datasets: [{
                            label: 'Page Views',
                            data: a.daily_views.map(d => d.views),
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99,102,241,0.1)',
                            fill: true,
                            tension: 0.3,
                            pointRadius: 3,
                            pointBackgroundColor: '#6366f1'
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: '#9ca3af', font: { size: 10 } }, grid: { color: 'rgba(255,255,255,0.05)' } },
                            y: { beginAtZero: true, ticks: { color: '#9ca3af', font: { size: 10 }, precision: 0 }, grid: { color: 'rgba(255,255,255,0.05)' } }
                        }
                    }
                });
            }

            // Hourly chart
            const hourlyCtx = document.getElementById('chart-hourly');
            if (hourlyCtx && typeof Chart !== 'undefined') {
                const hourLabels = a.hourly_distribution.map((_, i) => {
                    const h = i % 12 || 12;
                    return h + (i < 12 ? 'a' : 'p');
                });
                chartInstances.hourly = new Chart(hourlyCtx, {
                    type: 'bar',
                    data: {
                        labels: hourLabels,
                        datasets: [{
                            label: 'Visits',
                            data: a.hourly_distribution,
                            backgroundColor: a.hourly_distribution.map((v, i) => {
                                const max = Math.max(...a.hourly_distribution, 1);
                                const opacity = 0.3 + (v / max) * 0.7;
                                return `rgba(99,102,241,${opacity})`;
                            }),
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: '#9ca3af', font: { size: 9 } }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: '#9ca3af', font: { size: 10 }, precision: 0 }, grid: { color: 'rgba(255,255,255,0.05)' } }
                        }
                    }
                });
            }

            // Device doughnut
            const devCtx = document.getElementById('chart-devices');
            if (devCtx && typeof Chart !== 'undefined') {
                const devTotal = a.devices.desktop + a.devices.mobile + a.devices.tablet;
                if (devTotal > 0) {
                    chartInstances.devices = new Chart(devCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Desktop', 'Mobile', 'Tablet'],
                            datasets: [{
                                data: [a.devices.desktop, a.devices.mobile, a.devices.tablet],
                                backgroundColor: ['#6366f1', '#10b981', '#f59e0b'],
                                borderWidth: 0,
                                hoverOffset: 6
                            }]
                        },
                        options: {
                            responsive: true, maintainAspectRatio: false,
                            cutout: '65%',
                            plugins: {
                                legend: { position: 'bottom', labels: { color: '#9ca3af', padding: 16, usePointStyle: true, pointStyle: 'circle', font: { size: 12 } } }
                            }
                        }
                    });
                } else {
                    devCtx.parentElement.innerHTML = '<p class="text-gray-500 text-sm text-center">No device data yet</p>';
                }
            }

            // Top Referrers
            const refEl = document.getElementById('analytics-referrers');
            if (refEl) {
                if (a.top_referrers.length === 0) {
                    refEl.innerHTML = '<p class="text-gray-500 text-sm">No external referrer data yet. Share your site link to see where visitors come from.</p>';
                } else {
                    const maxRef = Math.max(...a.top_referrers.map(r => r.count), 1);
                    refEl.innerHTML = a.top_referrers.map(r => `
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center shrink-0"><i class="fas fa-globe text-xs text-gray-400"></i></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-sm font-medium truncate">${esc(r.source)}</span>
                                    <span class="text-xs text-gray-400 ml-2 shrink-0">${r.count} visit${r.count !== 1 ? 's' : ''}</span>
                                </div>
                                <div class="h-1.5 bg-white/5 rounded-full overflow-hidden"><div class="h-full rounded-full bg-brand-500" style="width:${Math.round(r.count / maxRef * 100)}%"></div></div>
                            </div>
                        </div>
                    `).join('');
                }
            }

            // Chatbot stats
            const cbStatsEl = document.getElementById('analytics-chatbot-stats');
            if (cbStatsEl) {
                cbStatsEl.innerHTML = `
                    <div class="bg-white/5 rounded-xl p-4 text-center">
                        <div class="text-xl font-bold">${a.chatbot.total_messages.toLocaleString()}</div>
                        <div class="text-xs text-gray-400 mt-1">Total Messages</div>
                    </div>
                    <div class="bg-white/5 rounded-xl p-4 text-center">
                        <div class="text-xl font-bold">${a.chatbot.unique_sessions.toLocaleString()}</div>
                        <div class="text-xs text-gray-400 mt-1">Chat Sessions</div>
                    </div>
                    <div class="bg-white/5 rounded-xl p-4 text-center">
                        <div class="text-xl font-bold">${a.chatbot.top_intents.length}</div>
                        <div class="text-xs text-gray-400 mt-1">Intents Matched</div>
                    </div>`;
            }

            // Intent chart
            const intentCtx = document.getElementById('chart-intents');
            if (intentCtx && typeof Chart !== 'undefined') {
                if (a.chatbot.top_intents.length > 0) {
                    chartInstances.intents = new Chart(intentCtx, {
                        type: 'bar',
                        data: {
                            labels: a.chatbot.top_intents.map(i => i.intent.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())),
                            datasets: [{
                                label: 'Questions',
                                data: a.chatbot.top_intents.map(i => i.count),
                                backgroundColor: ['#6366f1','#8b5cf6','#a78bfa','#c4b5fd','#ddd6fe'],
                                borderRadius: 4
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true, maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { beginAtZero: true, ticks: { color: '#9ca3af', precision: 0 }, grid: { color: 'rgba(255,255,255,0.05)' } },
                                y: { ticks: { color: '#9ca3af', font: { size: 11 } }, grid: { display: false } }
                            }
                        }
                    });
                } else {
                    intentCtx.parentElement.innerHTML = '<p class="text-gray-500 text-sm text-center py-8">No chatbot interaction data yet. Once visitors use your chatbot, you\'ll see which topics are most popular.</p>';
                }
            }
        }

        renderShell();
        loadData();
    };

    // ==========================================
    // PAGE: SETTINGS
    // ==========================================
    pages.settings = function() {
        pageTitle.textContent = 'Settings';
        const user = D.user;
        
        // Get Stripe Connect status from global data
        const stripeStatus = D.stripe_connect || { connected: false };
        
        const renderStripeSection = () => {
            if (!D.has_ecommerce) return '';
            
            if (stripeStatus.connected) {
                const acct = (stripeStatus.account_id || '').substring(0, 20);
                return `
                <div class="bg-surface-900 rounded-2xl border border-green-500/20 p-6 mb-6">
                    <h3 class="text-lg font-bold mb-4">Stripe Account</h3>
                    <div class="bg-surface-800 rounded-xl border border-green-500/20 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-green-500/15 flex items-center justify-center"><i class="fas fa-check-circle text-green-400"></i></div>
                            <div>
                                <div class="text-sm font-semibold text-green-400">Stripe Connected</div>
                                <div class="text-xs text-gray-400">${acct}... · ${stripeStatus.charges_enabled ? '<span class="text-green-400">Charges ✓</span>' : '<span class="text-yellow-400">Charges pending</span>'} · ${stripeStatus.payouts_enabled ? '<span class="text-green-400">Payouts ✓</span>' : '<span class="text-yellow-400">Payouts pending</span>'}</div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="https://dashboard.stripe.com" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs font-medium text-gray-300 hover:bg-white/15">Stripe Dashboard</a>
                            <button id="stripe-disconnect" class="px-3 py-1.5 rounded-lg bg-red-500/15 text-xs font-medium text-red-300 hover:bg-red-500/25">Disconnect</button>
                        </div>
                    </div>
                </div>`;
            }
            
            return `
            <div class="bg-surface-900 rounded-2xl border border-yellow-500/20 p-6 mb-6">
                <h3 class="text-lg font-bold mb-4">Stripe Account</h3>
                <div class="bg-surface-800 rounded-xl border border-yellow-500/20 p-5">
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
                            <button id="stripe-connect" class="px-5 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90"><i class="fas fa-link mr-1.5"></i>Connect Stripe Account</button>
                        </div>
                    </div>
                </div>
            </div>`;
        };

        content.innerHTML = `
        <div class="max-w-xl space-y-6">
            ${renderStripeSection()}
            
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Profile</h3>
                <form id="profile-form" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">First Name</label><input name="first_name" value="${esc(user.first_name)}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Last Name</label><input name="last_name" value="${esc(user.last_name)}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    </div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Email</label><input name="email" type="email" value="${esc(user.email)}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <button type="submit" class="px-6 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">Save Changes</button>
                </form>
            </div>

            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Change Password</h3>
                <form id="password-form" class="space-y-4">
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Current Password</label><input name="current_password" type="password" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">New Password</label><input name="new_password" type="password" required minlength="8" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Confirm Password</label><input name="confirm_password" type="password" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <button type="submit" class="px-6 py-2.5 bg-white/10 border border-white/10 rounded-xl text-sm font-semibold hover:bg-white/15 transition-colors">Update Password</button>
                </form>
            </div>
        </div>`;

        document.getElementById('profile-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const result = await api('update_profile', Object.fromEntries(fd));
            if (result.success) toast('Profile updated');
            else toast(result.message || 'Failed', 'error');
        });

        document.getElementById('password-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            if (data.new_password !== data.confirm_password) { toast('Passwords do not match', 'error'); return; }
            const result = await api('update_password', data);
            if (result.success) { toast('Password updated'); e.target.reset(); }
            else toast(result.message || 'Failed', 'error');
        });
        
        // Stripe Connect handlers (only if e-commerce is enabled)
        if (D.has_ecommerce) {
            document.getElementById('stripe-connect')?.addEventListener('click', async () => {
                const btn = document.getElementById('stripe-connect');
                if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i>Connecting...'; }
                try {
                    const res = await fetch(`/assets/php/stripe_connect_handler.php?action=get_oauth_url&${CSRF ? '_token=' + CSRF : ''}`, { headers: { 'X-CSRF-Token': CSRF } });
                    const data = await res.json();
                    if (data.success && data.oauth_url) {
                        window.location.href = data.oauth_url;
                    } else {
                        toast(data.message || 'Failed to get OAuth URL', 'error');
                        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-link mr-1.5"></i>Connect Stripe Account'; }
                    }
                } catch (err) {
                    toast('Connection error', 'error');
                    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-link mr-1.5"></i>Connect Stripe Account'; }
                }
            });
            
            document.getElementById('stripe-disconnect')?.addEventListener('click', async () => {
                if (!confirm('Disconnect your Stripe account? You won\'t receive new payments until you reconnect.')) return;
                try {
                    const fd = new FormData();
                    fd.append('action', 'disconnect');
                    const res = await fetch('/assets/php/stripe_connect_handler.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': CSRF } });
                    const data = await res.json();
                    if (data.success) {
                        D.stripe_connect = { connected: false };
                        toast('Stripe disconnected');
                        pages.settings(); // Re-render
                    } else {
                        toast(data.message || 'Failed', 'error');
                    }
                } catch (err) { toast('Error disconnecting', 'error'); }
            });
        }
        
        // Check for Stripe OAuth callback success
        if (window.location.search.includes('stripe_connected=1')) {
            toast('Stripe account connected successfully!');
            // Clean up URL
            if (window.history.replaceState) {
                window.history.replaceState({}, document.title, window.location.pathname + window.location.hash);
            }
            // Refresh stripe status
            (async () => {
                try {
                    const res = await fetch(`/assets/php/stripe_connect_handler.php?action=get_status&${CSRF ? '_token=' + CSRF : ''}`, { headers: { 'X-CSRF-Token': CSRF } });
                    const data = await res.json();
                    if (data.success) {
                        D.stripe_connect = data;
                        pages.settings(); // Re-render with new status
                    }
                } catch (e) { /* ignore */ }
            })();
        }
    };

    // ==========================================
    // SUBSCRIPTION MODAL (Phase 3)
    // ==========================================
    window.openSubscriptionModal = function() {
        const plans = [
            { slug: 'essential', name: 'Essential', price: 47,  features: ['Professional hosting', 'SSL certificate', 'Monthly backups', 'Basic support'] },
            { slug: 'growth',    name: 'Growth',    price: 147, features: ['Everything in Essential', 'AI Chatbot/Assistant', 'Priority Support (24hr)', 'Analytics Dashboard'], featured: true },
            { slug: 'pro',       name: 'Pro',       price: 297, features: ['Everything in Growth', 'Unlimited Template Access', 'Change Layout Anytime', '24/7 Priority Support'] },
        ];
        const currentSlug = (D.subscription?.plan_name || '').toLowerCase();
        let modal = document.getElementById('subscription-plan-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'subscription-plan-modal';
            modal.className = 'fixed inset-0 z-50 flex items-center justify-center p-4';
            document.body.appendChild(modal);
        }
        modal.innerHTML = `
            <div class="absolute inset-0 bg-black/70" onclick="document.getElementById('subscription-plan-modal').classList.add('hidden')"></div>
            <div class="relative z-10 w-full max-w-3xl bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6 overflow-y-auto max-h-[90vh]">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold">Choose a Hosting Plan</h3>
                    <button onclick="document.getElementById('subscription-plan-modal').classList.add('hidden')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    ${plans.map(p => `
                        <div class="rounded-xl border ${p.featured ? 'border-brand-500' : 'border-white/10'} p-5 flex flex-col ${p.featured ? 'bg-brand-500/10' : 'bg-white/[0.02]'}">
                            ${p.featured ? '<div class="text-xs font-bold text-brand-400 mb-2 uppercase tracking-widest">Most Popular</div>' : ''}
                            <div class="text-lg font-bold mb-1">${p.name}</div>
                            <div class="text-3xl font-bold mb-4">$${p.price}<span class="text-base font-normal text-gray-400">/mo</span></div>
                            <ul class="space-y-2 text-sm mb-6 flex-1">
                                ${p.features.map(f => `<li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 shrink-0"></i><span class="text-gray-300">${esc(f)}</span></li>`).join('')}
                            </ul>
                            ${currentSlug === p.slug
                                ? '<div class="text-center py-2 text-sm text-green-400 font-semibold"><i class="fas fa-check-circle mr-1"></i>Current Plan</div>'
                                : `<button onclick="startPlanCheckout('${p.slug}')" class="w-full py-2.5 ${p.featured ? 'gradient-accent' : 'bg-white/10 hover:bg-white/15'} rounded-xl text-sm font-bold transition-colors">Select ${p.name}</button>`}
                        </div>
                    `).join('')}
                </div>
                <p class="text-xs text-gray-500 text-center mt-4">Billed monthly. Cancel anytime. Plan switches take effect at the next billing cycle.</p>
            </div>
        `;
        modal.classList.remove('hidden');
    };

    window.startPlanCheckout = async function(planSlug) {
        document.getElementById('subscription-plan-modal')?.classList.add('hidden');
        toast('Redirecting to checkout...');
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        fd.append('action', 'create_subscription_checkout');
        fd.append('plan_slug', planSlug);
        const r = await fetch('/assets/php/stripe_checkout.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }).then(res => res.json()).catch(() => ({ success: false, message: 'Network error' }));
        if (r.success && r.url) { window.location.href = r.url; }
        else toast(r.message || 'Checkout failed. Please try again.', 'error');
    };

    window.purchaseAddon = async function(addonSlug) {
        if (addonSlug === 'web-consultation') { openConsultationModal(); return; }
        toast('Redirecting to checkout...');
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        fd.append('action', 'create_addon_checkout');
        fd.append('addon_slug', addonSlug);
        const r = await fetch('/assets/php/stripe_checkout.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }).then(res => res.json()).catch(() => ({ success: false, message: 'Network error' }));
        if (r.success && r.url) { window.location.href = r.url; }
        else toast(r.message || 'Checkout failed. Please try again.', 'error');
    };

    window.openConsultationModal = function() {
        // Build available dates: Mon-Fri, 48+ hrs from now, within 14 days
        const timeSlots = ['9:00 AM','10:00 AM','11:00 AM','12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM'];
        const minDate  = new Date(Date.now() + 48 * 3600 * 1000);
        const maxDate  = new Date(minDate.getTime() + 14 * 24 * 3600 * 1000);
        const dateOptions = [];
        for (let d = new Date(minDate); d <= maxDate; d = new Date(d.getTime() + 86400000)) {
            const dow = d.toLocaleDateString('en-US', { timeZone: 'America/Chicago', weekday: 'long' });
            if (['Monday','Tuesday','Wednesday','Thursday','Friday'].includes(dow)) {
                const iso   = d.toISOString().split('T')[0];
                const label = d.toLocaleDateString('en-US', { timeZone: 'America/Chicago', weekday: 'short', month: 'short', day: 'numeric' });
                dateOptions.push(`<option value="${iso}">${label}</option>`);
            }
        }
        let modal = document.getElementById('consultation-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'consultation-modal';
            modal.className = 'fixed inset-0 z-50 flex items-center justify-center p-4';
            document.body.appendChild(modal);
        }
        modal.innerHTML = `
            <div class="absolute inset-0 bg-black/70" onclick="document.getElementById('consultation-modal').classList.add('hidden')"></div>
            <div class="relative z-10 w-full max-w-md bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-bold flex items-center gap-2"><i class="fas fa-calendar-check text-brand-400"></i> Book Web Consultation</h3>
                    <button onclick="document.getElementById('consultation-modal').classList.add('hidden')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                </div>
                <p class="text-sm text-gray-400 mb-5">Schedule a 30-minute web consultation (Mon–Fri, 9 AM–6 PM CST).</p>
                <form id="consultation-form" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Preferred Date</label>
                        <select name="date" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                            <option value="">Select a date</option>
                            ${dateOptions.join('')}
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Preferred Time (CST)</label>
                        <select name="time" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                            <option value="">Select a time</option>
                            ${timeSlots.map(t => `<option value="${t}">${t} CST</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Notes (optional)</label>
                        <textarea name="notes" rows="3" placeholder="Tell us what you'd like to discuss..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                    </div>
                    <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-calendar-plus mr-2"></i>Book Consultation — $97</button>
                </form>
            </div>
        `;
        modal.classList.remove('hidden');
        document.getElementById('consultation-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const btn = e.target.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            const r = await api('schedule_consultation', { date: fd.get('date'), time: fd.get('time'), notes: fd.get('notes') || '' });
            if (r.success) {
                modal.classList.add('hidden');
                toast('Time slot reserved! Redirecting to payment...');
                await window.purchaseAddon('web-consultation');
            } else {
                if (btn) btn.disabled = false;
                toast(r.message || 'Could not book consultation', 'error');
            }
        });
    };

    // ==========================================
    // INIT
    // ==========================================
    console.log('User Dashboard: Initializing, calling navigate()');
    navigate();
    console.log('User Dashboard: Initialization complete');

})();