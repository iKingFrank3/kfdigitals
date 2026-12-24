/**
 * KF Digitals 2.0 - VA Dashboard Module
 * SPA-style hash routing
 */
(function() {
    'use strict';

    console.log('VA Dashboard: Script loaded');
    
    const D = window.VA_DATA || {};
    const API = D.api_url || '/assets/php/router.php';
    const CSRF = D.csrf_token || '';
    const content = document.getElementById('page-content');
    const pageTitle = document.getElementById('page-title');

    console.log('VA Dashboard: Elements found', { 
        content: !!content, 
        pageTitle: !!pageTitle,
        hasData: !!window.VA_DATA 
    });

    if (!content || !pageTitle) {
        console.error('VA Dashboard: Required elements not found', { content: !!content, pageTitle: !!pageTitle });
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
            Object.entries(data).forEach(([k, v]) => fd.append(k, v));
            opts.body = fd;
        }
        try {
            const res = await fetch(url, opts);
            return await res.json();
        } catch (e) {
            return { success: false, message: 'Network error' };
        }
    }

    function esc(str) { if (!str) return ''; const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }
    function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'}) : '—'; }
    function fmtDateTime(d) { return d ? new Date(d).toLocaleDateString('en-US',{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'}) : '—'; }
    function statusBadge(s) { const l = (s||'').replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase()); return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium status-${s}">${l}</span>`; }

    function statCard(label, value, icon, gradient) {
        return `<div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br ${gradient} flex items-center justify-center shrink-0"><i class="${icon} text-white"></i></div>
            <div><div class="text-2xl font-bold">${value ?? 0}</div><div class="text-xs text-gray-400">${label}</div></div>
        </div>`;
    }

    function debounce(fn, ms) { let t; return function(...a) { clearTimeout(t); t = setTimeout(() => fn.apply(this, a), ms); }; }

    function vaToast(msg, type = 'success') {
        if (window.KFDigitals?.Toast) {
            window.KFDigitals.Toast[type](msg);
        } else {
            alert(msg);
        }
    }

    window.vaApplyColorPreset = function(preset) {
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
        vaToast('Color preset applied');
    };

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
    function getSubPage() { const parts = (location.hash || '').replace('#', '').split('/'); return parts[1] || null; }

    const pages = {};
    const P = D.permissions || {};

    const pagePermMap = {
        leads: 'can_view_leads',
        prospects: 'can_view_leads',
        templates: 'can_view_templates',
        activity: 'can_view_activity',
        calendar: 'can_view_calendar'
    };

    function navigate() {
        console.log('VA Dashboard: navigate() called', { hash: location.hash });
        
        if (!content || !pageTitle) {
            console.error('VA Dashboard: Cannot navigate - elements not found');
            return;
        }
        const page = getPage();
        console.log('VA Dashboard: Navigating to page:', page);

        // Permission gating
        const permKey = pagePermMap[page];
        if (permKey && !P[permKey]) {
            content.innerHTML = `<div class="flex items-center justify-center h-64 text-gray-400"><div class="text-center"><i class="fas fa-lock text-4xl mb-4 opacity-50"></i><p class="text-lg font-medium">Access Restricted</p><p class="text-sm mt-2">You don't have permission to view this page.</p></div></div>`;
            pageTitle.textContent = 'Restricted';
            return;
        }
        
        document.querySelectorAll('.sidebar-link').forEach(l => l.classList.toggle('active', l.dataset.page === page));
        if (window.innerWidth < 1024) { sidebar.classList.add('-translate-x-full'); overlay.classList.add('hidden'); }
        const renderer = pages[page];
        
        if (renderer) {
            console.log('VA Dashboard: Rendering page:', page);
            renderer();
        } else {
            console.warn('VA Dashboard: No renderer found for page:', page);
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
        const users = D.assigned_users || [];
        const activity = D.recent_activity || [];
        const ls = D.lead_stats || {};

        content.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            ${statCard('Assigned Users', users.length, 'fas fa-users', 'from-indigo-500 to-purple-500')}
            ${statCard('Can Edit', users.filter(u=>u.can_edit_templates).length, 'fas fa-edit', 'from-emerald-500 to-teal-500')}
            ${statCard('My Leads', ls.total||0, 'fas fa-crosshairs', 'from-orange-500 to-amber-500')}
            ${statCard('Recent Activity', activity.length, 'fas fa-clock', 'from-cyan-500 to-blue-500')}
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Assigned Users -->
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">My Users</h3>
                    <a href="#users" class="text-sm text-brand-400 hover:underline">View All</a>
                </div>
                ${users.length === 0 ? '<p class="text-gray-500 text-sm">No users assigned yet.</p>' :
                `<div class="space-y-3">${users.slice(0, 5).map(u => `
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full gradient-accent flex items-center justify-center text-xs font-bold">${(u.first_name||u.username||'U')[0].toUpperCase()}</div>
                            <div>
                                <div class="text-sm font-medium">${esc(u.first_name ? u.first_name+' '+(u.last_name||'') : u.username)}</div>
                                <div class="text-xs text-gray-500">${esc(u.email)}</div>
                            </div>
                        </div>
                        <div class="flex gap-1">
                            ${u.can_edit_templates ? '<span class="px-2 py-0.5 rounded-full text-xs bg-green-500/15 text-green-400">Edit</span>' : ''}
                            ${u.can_view_analytics ? '<span class="px-2 py-0.5 rounded-full text-xs bg-blue-500/15 text-blue-400">Analytics</span>' : ''}
                        </div>
                    </div>
                `).join('')}</div>`}
            </div>

            <!-- Recent Activity -->
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Recent Activity</h3>
                ${activity.length === 0 ? '<p class="text-gray-500 text-sm">No recent activity</p>' :
                `<div class="space-y-3 max-h-80 overflow-y-auto">${activity.slice(0, 10).map(a => `
                    <div class="flex items-start gap-3 py-2 border-b border-white/5 last:border-0">
                        <div class="w-8 h-8 rounded-full bg-white/5 flex items-center justify-center shrink-0"><i class="fas fa-circle text-[8px] text-gray-400"></i></div>
                        <div class="min-w-0">
                            <p class="text-sm"><span class="font-medium text-white">${esc(a.username||'System')}</span> <span class="text-gray-400">${esc((a.action||'').replace(/_/g,' '))}</span></p>
                            <p class="text-xs text-gray-500">${fmtDateTime(a.created_at)}</p>
                        </div>
                    </div>
                `).join('')}</div>`}
            </div>
        </div>

        <!-- Quick Actions -->
        ${users.length > 0 ? `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-bold mb-4">Quick Actions</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                ${users.filter(u=>u.can_edit_templates).slice(0,4).map(u => `
                    <a href="#templates/${u.id}" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                        <i class="fas fa-edit text-xl"></i>
                        <span class="text-xs font-medium text-center">Edit ${esc(u.first_name||u.username)}'s Site</span>
                    </a>
                `).join('')}
                <a href="#leads" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                    <i class="fas fa-crosshairs text-xl"></i><span class="text-xs font-medium">My Leads</span>
                </a>
                <a href="#calendar" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                    <i class="fas fa-calendar-alt text-xl"></i><span class="text-xs font-medium">Calendar</span>
                </a>
            </div>
        </div>` : ''}`;
    };

    // ==========================================
    // PAGE: MY USERS
    // ==========================================
    pages.users = function() {
        pageTitle.textContent = 'My Users';
        const users = D.assigned_users || [];

        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 border-b border-white/5"><h3 class="font-semibold">Assigned Users (${users.length})</h3></div>
            ${users.length === 0 ? '<div class="p-8 text-center text-gray-500">No users assigned to you yet.</div>' :
            `<div class="overflow-x-auto"><table class="w-full text-sm">
                <thead><tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                    <th class="px-4 py-3 text-left">User</th>
                    <th class="px-4 py-3 text-left">Permissions</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Actions</th>
                </tr></thead>
                <tbody>${users.map(u => `
                    <tr class="border-t border-white/5 hover:bg-white/[0.02]">
                        <td class="px-4 py-3"><div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full gradient-accent flex items-center justify-center text-xs font-bold">${(u.first_name||u.username||'U')[0].toUpperCase()}</div>
                            <div><div class="font-medium">${esc(u.first_name ? u.first_name+' '+(u.last_name||'') : u.username)}</div><div class="text-xs text-gray-500">${esc(u.email)}</div></div>
                        </div></td>
                        <td class="px-4 py-3">
                            ${u.can_edit_templates ? '<span class="mr-1 px-2 py-0.5 rounded-full text-xs bg-green-500/15 text-green-400">Edit Templates</span>' : ''}
                            ${u.can_view_analytics ? '<span class="px-2 py-0.5 rounded-full text-xs bg-blue-500/15 text-blue-400">Analytics</span>' : ''}
                        </td>
                        <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${u.is_active!==0 ? 'bg-green-500/15 text-green-400' : 'bg-red-500/15 text-red-400'}">${u.is_active!==0 ? 'Active' : 'Inactive'}</span></td>
                        <td class="px-4 py-3">
                            ${u.can_edit_templates ? `<a href="#templates/${u.id}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-brand-500/15 text-brand-400 text-xs font-medium hover:bg-brand-500/25 transition-colors"><i class="fas fa-edit"></i> Edit Site</a>` : '<span class="text-xs text-gray-500">View only</span>'}
                        </td>
                    </tr>
                `).join('')}</tbody>
            </table></div>`}
        </div>`;
    };

    // ==========================================
    // PAGE: MY LEADS
    // ==========================================
    pages.leads = function() {
        pageTitle.textContent = 'My Leads';
        const ls = D.lead_stats || {};

        content.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            ${statCard('Total', ls.total||0, 'fas fa-crosshairs', 'from-blue-500 to-indigo-500')}
            ${statCard('New', ls.new||0, 'fas fa-star', 'from-cyan-500 to-blue-500')}
            ${statCard('Contacted', ls.contacted||0, 'fas fa-phone', 'from-yellow-500 to-amber-500')}
            ${statCard('Qualified', ls.qualified||0, 'fas fa-check-circle', 'from-green-500 to-emerald-500')}
        </div>

        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 flex items-center justify-between border-b border-white/5">
                <div class="relative flex-1 max-w-sm">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="va-leads-search" type="text" placeholder="Search my leads..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                </div>
                <select id="va-leads-status" class="ml-3 px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="">All</option><option value="new">New</option><option value="contacted">Contacted</option><option value="qualified">Qualified</option><option value="proposal_sent">Proposal</option><option value="won">Won</option><option value="lost">Lost</option>
                </select>
                ${P.can_add_leads ? `<button onclick="vaOpenAddLeadModal()" class="ml-3 px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 transition-opacity flex items-center gap-2"><i class="fas fa-plus"></i> Add Lead</button>` : ''}
            </div>
            <div class="overflow-x-auto"><table class="w-full text-sm">
                <thead><tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                    <th class="px-4 py-3 text-left">Business</th><th class="px-4 py-3 text-left">Contact</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-left">Last Contact</th><th class="px-4 py-3 text-left">Actions</th>
                </tr></thead>
                <tbody id="va-leads-body"><tr><td colspan="5" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
            </table></div>
        </div>

        <!-- Add Lead Modal -->
        <div id="va-add-lead-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-add-lead-modal').classList.add('hidden')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-lg max-h-[85vh] overflow-y-auto">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-plus mr-2 text-brand-400"></i>Add Lead</h3>
                        <button onclick="document.getElementById('va-add-lead-modal').classList.add('hidden')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <form id="va-add-lead-form" class="p-6 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Business Name *</label>
                                <input name="business_name" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Phone</label>
                                <input name="phone" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Email</label>
                                <input name="email" type="email" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Website</label>
                                <input name="website" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Address</label>
                                <input name="address" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Industry</label>
                                <select name="industry" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="">Select Industry...</option>
                                    <option value="legal">Legal</option>
                                    <option value="medical">Medical</option>
                                    <option value="hvac">HVAC</option>
                                    <option value="autoshop">Auto Shop</option>
                                    <option value="ecommerce">E-Commerce</option>
                                    <option value="restaurant">Restaurant</option>
                                    <option value="realestate">Real Estate</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Priority</label>
                                <select name="contact_priority" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Status</label>
                                <select name="lead_status" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="new">New</option>
                                    <option value="contacted">Contacted</option>
                                    <option value="qualified">Qualified</option>
                                    <option value="proposal_sent">Proposal Sent</option>
                                    <option value="needs_template">Needs Template</option>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Notes</label>
                                <textarea name="notes" rows="3" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-plus mr-2"></i>Add Lead</button>
                    </form>
                </div>
            </div>
        </div>`;

        loadVALeads();
        document.getElementById('va-leads-search')?.addEventListener('input', debounce(loadVALeads, 300));
        document.getElementById('va-leads-status')?.addEventListener('change', loadVALeads);
        document.getElementById('va-add-lead-form')?.addEventListener('submit', vaSubmitAddLead);
    };

    async function loadVALeads() {
        const search = document.getElementById('va-leads-search')?.value || '';
        const status = document.getElementById('va-leads-status')?.value || '';
        const result = await api('get_leads', { search, status, assigned_va: D.user.id, limit: 50 }, 'GET');
        const tbody = document.getElementById('va-leads-body');
        if (!tbody) return;

        if (!result.success || !result.leads?.length) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No leads found</td></tr>`;
            return;
        }

        tbody.innerHTML = result.leads.map(l => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02]">
                <td class="px-4 py-3"><div class="font-medium">${esc(l.business_name)}</div><div class="text-xs text-gray-500">${esc(l.industry||'')}</div></td>
                <td class="px-4 py-3"><div class="text-gray-300">${esc(l.phone||'—')}</div><div class="text-xs text-gray-500">${esc(l.email||'')}</div></td>
                <td class="px-4 py-3">${statusBadge(l.lead_status)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${fmtDate(l.last_contact_date)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="vaViewLead(${l.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors" title="View"><i class="fas fa-eye text-xs"></i></button>
                        <button onclick="vaUpdateStatus(${l.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Update Status"><i class="fas fa-edit text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    window.vaLogActivity = function(leadId, type) {
        const icons = { call: 'fa-phone', email: 'fa-envelope', note: 'fa-sticky-note', meeting: 'fa-handshake' };
        const icon = icons[type] || 'fa-circle';
        let modal = document.getElementById('va-log-activity-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'va-log-activity-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            document.body.appendChild(modal);
        }
        modal.innerHTML = `
            <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-log-activity-modal').classList.add('hidden')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-sm">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas ${icon} mr-2 text-green-400"></i>Log ${type.charAt(0).toUpperCase() + type.slice(1)}</h3>
                        <button onclick="document.getElementById('va-log-activity-modal').classList.add('hidden')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Notes</label>
                            <textarea id="va-log-notes" rows="4" placeholder="Enter details about this ${type}..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                        </div>
                        <button id="va-log-submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Log Activity</button>
                    </div>
                </div>
            </div>`;
        modal.classList.remove('hidden');
        document.getElementById('va-log-submit').onclick = async () => {
            const desc = document.getElementById('va-log-notes')?.value?.trim() || '';
            if (!desc) { alert('Please enter a note'); return; }
            const result = await api('log_lead_activity', { lead_id: leadId, activity_type: type, description: desc });
            if (result.success) {
                modal.classList.add('hidden');
                alert('Activity logged');
                loadVALeads();
            } else {
                alert(result.message || 'Failed');
            }
        };
    };

    window.vaUpdateStatus = function(id) {
        let modal = document.getElementById('va-status-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'va-status-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            document.body.appendChild(modal);
        }
        const statuses = [
            { val: 'new', label: 'New', icon: 'fa-star', color: 'cyan' },
            { val: 'contacted', label: 'Contacted', icon: 'fa-phone', color: 'yellow' },
            { val: 'qualified', label: 'Qualified', icon: 'fa-check-circle', color: 'green' },
            { val: 'proposal_sent', label: 'Proposal Sent', icon: 'fa-paper-plane', color: 'purple' },
            { val: 'needs_template', label: 'Needs Template', icon: 'fa-palette', color: 'pink' },
            { val: 'won', label: 'Won', icon: 'fa-trophy', color: 'emerald' },
            { val: 'lost', label: 'Lost', icon: 'fa-times-circle', color: 'red' },
            { val: 'not_interested', label: 'Not Interested', icon: 'fa-ban', color: 'gray' }
        ];
        modal.innerHTML = `
            <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-status-modal').classList.add('hidden')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-sm">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-exchange-alt mr-2 text-brand-400"></i>Update Status</h3>
                        <button onclick="document.getElementById('va-status-modal').classList.add('hidden')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-2">
                            ${statuses.map(s => `
                                <button onclick="vaSetStatus(${id}, '${s.val}')" class="flex items-center gap-2 p-3 rounded-xl bg-white/5 hover:bg-${s.color}-500/15 border border-white/10 hover:border-${s.color}-500/30 text-sm font-medium text-gray-300 hover:text-${s.color}-400 transition-all">
                                    <i class="fas ${s.icon} text-xs"></i>${s.label}
                                </button>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>`;
        modal.classList.remove('hidden');
    };

    window.vaSetStatus = async function(id, status) {
        const r = await api('update_lead_status', { id, lead_status: status });
        const modal = document.getElementById('va-status-modal');
        if (modal) modal.classList.add('hidden');
        if (r.success) {
            alert('Status updated');
            loadVALeads();
            if (document.getElementById('va-lead-detail-modal') && !document.getElementById('va-lead-detail-modal').classList.contains('hidden')) {
                vaViewLead(id);
            }
        }
        else alert(r.message || 'Failed');
    };

    window.vaSaveLeadStatus = async function(leadId) {
        const sel = document.getElementById('va-lead-status-select');
        if (!sel) return;
        const status = sel.value;
        const result = await api('update_lead_status', { id: leadId, lead_status: status });
        if (result.success) {
            alert('Status updated successfully');
            loadVALeads();
            vaViewLead(leadId);
        } else {
            alert(result.message || 'Failed to update status');
        }
    };

    // -- View Lead Detail with Follow-up Scheduler --
    window.vaViewLead = async function(leadId) {
        let modal = document.getElementById('va-lead-detail-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'va-lead-detail-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            document.body.appendChild(modal);
        }
        
        modal.innerHTML = `
            <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-lead-detail-modal').classList.add('hidden')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between shrink-0">
                        <h3 class="text-lg font-bold"><i class="fas fa-user-tie mr-2 text-brand-400"></i>Lead Details</h3>
                        <button onclick="document.getElementById('va-lead-detail-modal').classList.add('hidden')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="va-lead-detail-body" class="p-6 overflow-y-auto flex-1">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>`;
        modal.classList.remove('hidden');

        const result = await api('get_lead', { id: leadId }, 'GET');
        const body = document.getElementById('va-lead-detail-body');
        
        if (!result.success || !result.lead) {
            body.innerHTML = '<p class="text-red-400">Could not load lead details.</p>';
            return;
        }

        const l = result.lead;
        const activity = result.activity || [];
        const leadStatuses = ['new', 'contacted', 'qualified', 'proposal_sent', 'needs_template', 'won', 'lost', 'not_interested'];
        const leadStatusOptions = leadStatuses
            .map(function(s) {
                const selected = (l.lead_status === s) ? 'selected' : '';
                const label = s.replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
                return '<option value="' + s + '" ' + selected + '>' + label + '</option>';
            })
            .join('');
        
        body.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <h4 class="text-sm font-semibold text-gray-400 mb-3">Business Info</h4>
                    <div class="space-y-2">
                        <div class="flex items-center gap-2"><i class="fas fa-building text-gray-500 w-5"></i><span class="font-medium">${esc(l.business_name)}</span></div>
                        <div class="flex items-center gap-2"><i class="fas fa-industry text-gray-500 w-5"></i><span class="text-gray-300">${esc(l.industry || l.target_niche || '—')}</span></div>
                        ${l.website ? `<div class="flex items-center gap-2"><i class="fas fa-globe text-gray-500 w-5"></i><a href="${esc(l.website)}" target="_blank" class="text-brand-400 hover:underline">${esc(l.website)}</a></div>` : ''}
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-400 mb-3">Contact</h4>
                    <div class="space-y-2">
                        <div id="va-lead-contact-phone" class="flex items-center gap-2 group">
                            <i class="fas fa-phone text-gray-500 w-5"></i>
                            ${l.phone ? `<a href="tel:${esc(l.phone)}" class="text-gray-300 hover:text-white contact-value">${esc(l.phone)}</a>` : '<span class="text-gray-300 contact-value">—</span>'}
                            ${P.can_edit_leads ? `<button type="button" onclick="vaEditContactField(${l.id}, 'phone')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>` : ''}
                        </div>
                        <div id="va-lead-contact-email" class="flex items-center gap-2 group">
                            <i class="fas fa-envelope text-gray-500 w-5"></i>
                            ${l.email ? `<a href="mailto:${esc(l.email)}" class="text-gray-300 hover:text-white contact-value">${esc(l.email)}</a>` : '<span class="text-gray-300 contact-value">—</span>'}
                            ${P.can_edit_leads ? `<button type="button" onclick="vaEditContactField(${l.id}, 'email')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>` : ''}
                        </div>
                        ${l.address ? `<div class="flex items-center gap-2"><i class="fas fa-map-marker-alt text-gray-500 w-5"></i><span class="text-gray-300">${esc(l.address)}</span></div>` : ''}
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3 mb-6 flex-wrap">
                <span class="text-sm text-gray-400">Status:</span>
                ${statusBadge(l.lead_status)}
                <span class="text-sm text-gray-500 ml-auto">Last Contact: ${fmtDate(l.last_contact_date)}</span>
            </div>

            <!-- Notes Section -->
            <div class="mb-6 p-4 rounded-xl bg-white/5 border border-white/10">
                <h4 class="text-sm font-semibold text-gray-400 mb-2"><i class="fas fa-sticky-note mr-2"></i>Notes</h4>
                ${P.can_edit_leads ? `
                <textarea id="va-lead-notes" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Add notes about this lead...">${esc(l.notes || '')}</textarea>
                <button onclick="vaSaveNotes(${l.id})" class="mt-2 px-4 py-2 rounded-lg bg-brand-500 hover:bg-brand-600 text-white text-sm font-medium transition-colors">
                    <i class="fas fa-save mr-1"></i>Save Notes
                </button>
                ` : `
                <p class="text-gray-300 text-sm">${l.notes ? esc(l.notes) : '<span class="text-gray-500 italic">No notes</span>'}</p>
                <p class="text-xs text-gray-500 mt-2 italic"><i class="fas fa-lock mr-1"></i>You don't have permission to edit notes</p>
                `}
            </div>

            <!-- Template Details Section -->
            <div class="mb-6 p-4 rounded-xl bg-blue-500/5 border border-blue-500/10">
                <h4 class="text-sm font-semibold text-blue-400 mb-2"><i class="fas fa-palette mr-2"></i>Template Details</h4>
                ${P.can_edit_leads ? `
                <textarea id="va-lead-template-details" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-blue-500 resize-none" placeholder="Describe the template that will be created for this user...">${esc(l.template_details || '')}</textarea>
                <button onclick="vaSaveTemplateDetails(${l.id})" class="mt-2 px-4 py-2 rounded-lg bg-blue-500 hover:bg-blue-600 text-white text-sm font-medium transition-colors">
                    <i class="fas fa-save mr-1"></i>Save Template Details
                </button>
                ` : `
                <p class="text-gray-300 text-sm">${l.template_details ? esc(l.template_details) : '<span class="text-gray-500 italic">No template details</span>'}</p>
                <p class="text-xs text-gray-500 mt-2 italic"><i class="fas fa-lock mr-1"></i>You don't have permission to edit template details</p>
                `}
            </div>

            <!-- Follow-up Scheduler -->
            <div class="p-4 rounded-xl bg-purple-500/10 border border-purple-500/20 mb-6">
                <h4 class="text-sm font-semibold text-white mb-3"><i class="fas fa-calendar-plus mr-2 text-purple-400"></i>Schedule Follow-up</h4>
                ${P.can_edit_leads ? `
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Date</label>
                        <input type="date" id="va-followup-date" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-purple-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Time</label>
                        <input type="time" id="va-followup-time" value="09:00" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-purple-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Type</label>
                        <select id="va-followup-type" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-purple-500">
                            <option value="call">Call</option>
                            <option value="email">Email</option>
                            <option value="meeting">Meeting</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs text-gray-400 mb-1">Description</label>
                    <input type="text" id="va-followup-desc" placeholder="Follow up about proposal..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500">
                </div>
                <button onclick="vaScheduleFollowup(${l.id})" class="mt-3 px-4 py-2 rounded-lg bg-purple-500 hover:bg-purple-600 text-white text-sm font-medium transition-colors">
                    <i class="fas fa-calendar-check mr-1"></i>Schedule
                </button>
                ` : `
                <p class="text-gray-400 text-sm">Next follow-up: ${l.next_followup_date ? fmtDateTime(l.next_followup_date) : '<span class="text-gray-500">Not scheduled</span>'}</p>
                <p class="text-xs text-gray-500 mt-2 italic"><i class="fas fa-lock mr-1"></i>You don't have permission to schedule follow-ups</p>
                `}
            </div>

            <!-- Activity History -->
            <div>
                <h4 class="text-sm font-semibold text-gray-400 mb-3">Activity History</h4>
                ${activity.length === 0 ? '<p class="text-gray-500 text-sm">No activity recorded yet.</p>' : `
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    ${activity.map(a => `
                        <div class="flex items-start gap-3 p-3 rounded-lg bg-white/[0.02] border border-white/5">
                            <div class="w-8 h-8 rounded-full bg-white/5 flex items-center justify-center shrink-0">
                                <i class="fas ${a.activity_type === 'call' ? 'fa-phone text-green-400' : a.activity_type === 'email' ? 'fa-envelope text-blue-400' : 'fa-circle text-gray-400'} text-xs"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-white">${esc(a.description || a.activity_type)}</p>
                                <p class="text-xs text-gray-500 mt-1">${fmtDateTime(a.created_at)}</p>
                            </div>
                        </div>
                    `).join('')}
                </div>`}
            </div>

            <!-- Quick Actions -->
            ${P.can_edit_leads ? `
            <div class="flex gap-2 mt-6 pt-4 border-t border-white/5">
                <button onclick="document.getElementById('va-lead-detail-modal').classList.add('hidden'); vaLogActivity(${l.id},'call')" class="flex-1 py-2.5 rounded-lg bg-green-500/15 text-green-400 text-sm font-medium hover:bg-green-500/25 transition-colors"><i class="fas fa-phone mr-1"></i>Log Call</button>
                <button onclick="document.getElementById('va-lead-detail-modal').classList.add('hidden'); vaLogActivity(${l.id},'email')" class="flex-1 py-2.5 rounded-lg bg-blue-500/15 text-blue-400 text-sm font-medium hover:bg-blue-500/25 transition-colors"><i class="fas fa-envelope mr-1"></i>Log Email</button>
                <button onclick="document.getElementById('va-lead-detail-modal').classList.add('hidden'); vaUpdateStatus(${l.id})" class="flex-1 py-2.5 rounded-lg bg-brand-500/15 text-brand-400 text-sm font-medium hover:bg-brand-500/25 transition-colors"><i class="fas fa-edit mr-1"></i>Update Status</button>
            </div>` : ''}
        `;

        // Set default date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('va-followup-date').value = tomorrow.toISOString().split('T')[0];
    };

    window.vaSaveNotes = async function(leadId) {
        const notes = document.getElementById('va-lead-notes')?.value || '';
        const result = await api('update_lead_notes', { id: leadId, notes: notes });
        if (result.success) {
            alert('Notes saved successfully');
        } else {
            alert(result.message || 'Failed to save notes');
        }
    };

    window.vaSaveTemplateDetails = async function(leadId) {
        const templateDetails = document.getElementById('va-lead-template-details')?.value || '';
        const result = await api('update_lead', { id: leadId, template_details: templateDetails });
        if (result.success) {
            alert('Template details saved successfully');
        } else {
            alert(result.message || 'Failed to save template details');
        }
    };

    window.vaEditContactField = function(leadId, field) {
        const wrapper = document.getElementById('va-lead-contact-' + field);
        if (!wrapper) return;
        const current = wrapper.querySelector('.contact-value')?.textContent || '';
        const isEmail = field === 'email';
        wrapper.innerHTML = `
            <i class="fas fa-${isEmail ? 'envelope' : 'phone'} text-gray-500 w-5"></i>
            <input type="${isEmail ? 'email' : 'text'}" id="va-lead-contact-${field}-input" value="${current === '—' ? '' : esc(current)}" class="flex-1 px-2 py-1 bg-white/5 border border-white/10 rounded text-sm text-white focus:outline-none focus:border-brand-500" placeholder="${isEmail ? 'email@example.com' : 'Phone'}">
            <button type="button" onclick="vaSaveContactField(${leadId}, '${field}')" class="text-xs text-green-400 hover:text-green-300"><i class="fas fa-check"></i></button>
            <button type="button" onclick="vaCancelContactField(${leadId}, '${field}', '${esc(current)}')" class="text-xs text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        `;
        const input = document.getElementById('va-lead-contact-' + field + '-input');
        input.focus();
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); vaSaveContactField(leadId, field); }
            if (e.key === 'Escape') { e.preventDefault(); vaCancelContactField(leadId, field, current); }
        });
    };

    window.vaCancelContactField = function(leadId, field, originalValue) {
        const wrapper = document.getElementById('va-lead-contact-' + field);
        if (!wrapper) return;
        const isEmail = field === 'email';
        const icon = isEmail ? 'envelope' : 'phone';
        const href = isEmail ? 'mailto:' : 'tel:';
        const value = originalValue || '—';
        wrapper.innerHTML = `
            <i class="fas fa-${icon} text-gray-500 w-5"></i>
            ${value === '—' ? '<span class="text-gray-300 contact-value">—</span>' : `<a href="${href}${esc(value)}" class="text-gray-300 hover:text-white contact-value">${esc(value)}</a>`}
            <button type="button" onclick="vaEditContactField(${leadId}, '${field}')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>
        `;
    };

    window.vaSaveContactField = async function(leadId, field) {
        const input = document.getElementById('va-lead-contact-' + field + '-input');
        if (!input) return;
        const value = input.value.trim();
        const payload = { id: leadId };
        payload[field] = value;
        const result = await api('update_lead', payload);
        if (result.success) {
            alert(field === 'email' ? 'Email updated' : 'Phone updated');
            const wrapper = document.getElementById('va-lead-contact-' + field);
            if (wrapper) {
                const isEmail = field === 'email';
                const icon = isEmail ? 'envelope' : 'phone';
                const href = isEmail ? 'mailto:' : 'tel:';
                wrapper.innerHTML = `
                    <i class="fas fa-${icon} text-gray-500 w-5"></i>
                    ${value ? `<a href="${href}${esc(value)}" class="text-gray-300 hover:text-white contact-value">${esc(value)}</a>` : '<span class="text-gray-300 contact-value">—</span>'}
                    <button type="button" onclick="vaEditContactField(${leadId}, '${field}')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>
                `;
            }
        } else {
            alert(result.message || 'Failed to update');
        }
    };

    window.vaScheduleFollowup = async function(leadId) {
        const date = document.getElementById('va-followup-date')?.value;
        const time = document.getElementById('va-followup-time')?.value || '09:00';
        const type = document.getElementById('va-followup-type')?.value || 'call';
        const desc = document.getElementById('va-followup-desc')?.value || `Follow up with lead`;

        if (!date) { alert('Please select a date'); return; }

        const result = await api('create_calendar_event', {
            title: `${type.charAt(0).toUpperCase() + type.slice(1)}: Lead #${leadId}`,
            event_date: date,
            event_time: time,
            event_type: type,
            description: desc,
            color: type === 'call' ? '#10b981' : type === 'email' ? '#3b82f6' : '#8b5cf6'
        });

        if (result.success) {
            alert('Follow-up scheduled! Check your calendar.');
            document.getElementById('va-followup-desc').value = '';
        } else {
            alert(result.message || 'Failed to schedule follow-up');
        }
    };

    // ==========================================
    // PAGE: TEMPLATES
    // ==========================================
    pages.templates = function() {
        const subId = getSubPage();
        if (subId) { vaEditTemplate(parseInt(subId)); return; }

        pageTitle.textContent = 'Templates';
        const users = (D.assigned_users || []).filter(u => u.can_edit_templates);

        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-bold mb-4">Editable User Templates</h3>
            ${users.length === 0 ? '<p class="text-gray-500 text-sm">No users with template editing permissions assigned to you.</p>' :
            `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">${users.map(u => `
                <div class="rounded-xl border border-white/5 p-6 bg-white/[0.02] hover:bg-white/[0.04] transition-all">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-full gradient-accent flex items-center justify-center text-sm font-bold">${(u.first_name||u.username||'U')[0].toUpperCase()}</div>
                        <div><div class="font-medium">${esc(u.first_name ? u.first_name+' '+(u.last_name||'') : u.username)}</div><div class="text-xs text-gray-400">${esc(u.email)}</div></div>
                    </div>
                    <div class="flex items-center gap-2">
                        ${P.can_edit_templates ? `<a href="#templates/${u.id}" class="flex items-center gap-2 px-3 py-2 rounded-lg bg-brand-500/15 text-brand-400 text-sm font-medium hover:bg-brand-500/25 transition-colors"><i class="fas fa-edit text-xs"></i> Edit Template</a>` : ''}
                        <button onclick="vaViewTemplate(${u.id})" class="flex items-center gap-2 px-3 py-2 rounded-lg bg-white/5 text-gray-300 text-sm font-medium hover:bg-white/10 transition-colors"><i class="fas fa-eye text-xs"></i> View</button>
                    </div>
                </div>
            `).join('')}</div>`}
        </div>`;
    };

    window.vaViewTemplate = async function(userId) {
        const username = (D.assigned_users || []).find(u => u.id == userId)?.username || '';
        if (username) {
            window.open('https://sales.kfdigitals.com/' + encodeURIComponent(username), '_blank');
        } else {
            alert('Cannot determine preview URL — no username found for this user.');
        }
    };

    // -- Template Editor Helpers --
    function vaPbSection(title, icon, contentHtml, open = false, fullSiteOnly = false) {
        const id = 'vapb-' + title.toLowerCase().replace(/[^a-z0-9]/g, '-');
        const badge = fullSiteOnly ? '<span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded ml-2">Full Site Only</span>' : '';
        return `
        <div class="pb-section rounded-xl border ${fullSiteOnly ? 'border-purple-500/20' : 'border-white/5'} overflow-hidden" id="${id}" data-full-site-only="${fullSiteOnly}">
            <button type="button" onclick="vaTogglePbSection('${id}')" class="w-full flex items-center justify-between p-4 bg-white/[0.03] hover:bg-white/[0.06] transition-colors text-left">
                <span class="flex items-center gap-2 text-sm font-semibold text-white"><i class="fas fa-${icon} ${fullSiteOnly ? 'text-purple-400' : 'text-brand-400'} text-xs"></i>${esc(title)}${badge}</span>
                <i class="fas fa-chevron-down text-xs text-gray-500 pb-chevron transition-transform ${open ? 'rotate-180' : ''}"></i>
            </button>
            <div class="pb-section-body p-4 space-y-3 ${open ? '' : 'hidden'}">
                ${contentHtml}
            </div>
        </div>`;
    }

    function vaPbField(label, path, value, type = 'text') {
        const v = esc(value || '');
        if (type === 'textarea') return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><textarea data-path="${path}" rows="3" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none">${v}</textarea></div>`;
        if (type === 'color') return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><div class="flex gap-2 items-center"><input type="color" data-path="${path}" value="${v || '#6366f1'}" class="pf w-10 h-10 rounded-lg border border-white/10 bg-transparent cursor-pointer"><input type="text" data-path="${path}-hex" value="${v || '#6366f1'}" class="w-28 px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white font-mono" oninput="this.previousElementSibling.value=this.value" readonly></div></div>`;
        return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><input data-path="${path}" type="${type}" value="${v}" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500"></div>`;
    }

    function vaGetNestedVal(obj, path) {
        return path.split('.').reduce((o, k) => {
            if (!o) return '';
            if (k.match(/^\d+$/)) return o[parseInt(k)] || '';
            return o[k] || '';
        }, obj);
    }

    window.vaTogglePbSection = function(id) {
        const sec = document.getElementById(id);
        if (!sec) return;
        const body = sec.querySelector('.pb-section-body');
        const chev = sec.querySelector('.pb-chevron');
        body.classList.toggle('hidden');
        chev.classList.toggle('rotate-180');
    };

    // -- Dynamic Form Builder (ported from admin.js) --
    const SECTION_ICONS = {
        meta: 'tag', branding: 'palette', hero: 'star', services: 'briefcase',
        about: 'user', testimonials: 'quote-right', stats: 'chart-bar',
        contact: 'phone-alt', faq: 'question-circle', social_links: 'share-alt',
        footer: 'flag-checkered', design: 'paint-brush'
    };
    const SECTION_LABELS = {
        meta: 'Branding & Meta', branding: 'Colors', hero: 'Hero Section', services: 'Services',
        about: 'About', testimonials: 'Testimonials', stats: 'Statistics',
        contact: 'Contact', faq: 'FAQ', social_links: 'Social Links',
        footer: 'Footer & CTA', design: 'Design'
    };

    function detectFieldType(key, value) {
        const k = key.toLowerCase();
        if (k.includes('color')) return 'color';
        if (k.includes('email')) return 'email';
        if (k.includes('phone') || k.includes('tel')) return 'tel';
        if (k.includes('url') || k.includes('image') || k.includes('logo') || k.includes('website')) return 'url';
        if (k.includes('bio') || k.includes('description') || k.includes('detail') || k.includes('text') || k.includes('subheading') || k.includes('subheadline')) return 'textarea';
        if (typeof value === 'boolean' || k.includes('show_')) return 'checkbox';
        if (typeof value === 'number' || k.includes('rating') || k.includes('years') || k.includes('cases')) return 'number';
        return 'text';
    }

    function humanize(key) {
        return key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function buildDynamicForm(baseContent, currentContent) {
        const g = (path) => {
            const val = vaGetNestedVal(currentContent || {}, path);
            if (Array.isArray(val)) return JSON.stringify(val);
            if (typeof val === 'object' && val !== null) return JSON.stringify(val);
            return val || '';
        };

        let html = '';
        const topKeys = Object.keys(baseContent);
        let isFirst = true;
        
        const isFullSite = baseContent.services?.items?.some(s => s.page_content) || 
                          baseContent.template_type === 'full-site' ||
                          currentContent?.template_type === 'full-site';
        
        if (isFullSite) {
            const pageStructure = currentContent?.page_structure || {};
            const buildToggle = (section, label) => {
                const showHome = pageStructure[section]?.show_on_homepage !== false;
                const showPage = pageStructure[section]?.show_as_page === true;
                return `
                <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                    <span class="text-xs font-medium text-white block mb-2">${label}</span>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2 text-sm text-gray-300">
                            <input type="checkbox" data-path="page_structure.${section}.show_on_homepage" class="pf rounded" ${showHome ? 'checked' : ''} value="true">
                            <span>Show on Homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-sm text-gray-300">
                            <input type="checkbox" data-path="page_structure.${section}.show_as_page" class="pf rounded" ${showPage ? 'checked' : ''} value="true">
                            <span>Show as Separate Page</span>
                        </label>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Uncheck both to hide this section entirely</p>
                </div>`;
            };
            
            html += vaPbSection('Page Structure', 'sitemap', `
                <p class="text-xs text-gray-400 mb-3">Control which sections appear on the homepage vs as separate pages.</p>
                ${buildToggle('about', 'About Section')}
                ${buildToggle('testimonials', 'Testimonials Section')}
                ${buildToggle('contact', 'Contact Section')}
            `, true);
            isFirst = false;
        }

        for (const sectionKey of topKeys) {
            const sectionVal = baseContent[sectionKey];
            if (sectionVal === null || sectionVal === undefined) continue;
            if (sectionKey === 'template_type' || sectionKey === 'user' || sectionKey === 'is_prospect') continue;

            const icon = SECTION_ICONS[sectionKey] || 'cog';
            const label = SECTION_LABELS[sectionKey] || humanize(sectionKey);

            if (typeof sectionVal !== 'object') {
                html += vaPbField(label, sectionKey, g(sectionKey), detectFieldType(sectionKey, sectionVal));
                continue;
            }

            if (Array.isArray(sectionVal)) {
                html += vaPbSection(label, icon, buildArrayFields(sectionKey, sectionVal, currentContent), isFirst);
                isFirst = false;
                continue;
            }

            let sectionHtml = '';
            const subKeys = Object.keys(sectionVal);
            const colorKeys = subKeys.filter(k => detectFieldType(k, sectionVal[k]) === 'color');
            const nonColorKeys = subKeys.filter(k => detectFieldType(k, sectionVal[k]) !== 'color');

            if (colorKeys.length > 0) {
                sectionHtml += `<div class="grid grid-cols-${Math.min(colorKeys.length, 3)} gap-3">`;
                for (const k of colorKeys) {
                    sectionHtml += vaPbField(humanize(k), `${sectionKey}.${k}`, g(`${sectionKey}.${k}`), 'color');
                }
                sectionHtml += '</div>';
            }

            let gridFields = [];
            for (const k of nonColorKeys) {
                const val = sectionVal[k];
                const path = `${sectionKey}.${k}`;

                if (typeof val === 'object' && val !== null && !Array.isArray(val)) {
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    const subObjKeys = Object.keys(val);
                    if (subObjKeys.length <= 3) {
                        sectionHtml += `<div class="grid grid-cols-${Math.min(subObjKeys.length, 2)} gap-3">`;
                        for (const sk of subObjKeys) {
                            sectionHtml += vaPbField(humanize(sk), `${path}.${sk}`, g(`${path}.${sk}`), detectFieldType(sk, val[sk]));
                        }
                        sectionHtml += '</div>';
                    } else {
                        for (const sk of subObjKeys) {
                            sectionHtml += vaPbField(humanize(sk), `${path}.${sk}`, g(`${path}.${sk}`), detectFieldType(sk, val[sk]));
                        }
                    }
                    continue;
                }

                if (Array.isArray(val)) {
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    sectionHtml += buildArrayFields(`${sectionKey}.${k}`, val, currentContent);
                    continue;
                }

                const ftype = detectFieldType(k, val);
                if (ftype === 'textarea') {
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    sectionHtml += vaPbField(humanize(k), path, g(path), 'textarea');
                } else {
                    gridFields.push(vaPbField(humanize(k), path, g(path), ftype));
                }
            }
            if (gridFields.length) {
                sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
            }

            // Inject extra fields for specific sections
            if (sectionKey === 'about' && !subKeys.includes('bio_full')) {
                sectionHtml += `<div><label class="block text-xs font-medium text-gray-400 mb-1">Bio Full <span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded ml-1">Full Site Only</span></label><textarea data-path="about.bio_full" rows="4" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Extended biography shown on the full site About page...">${esc(g('about.bio_full'))}</textarea></div>`;
            }
            if (sectionKey === 'contact' && !subKeys.includes('hours')) {
                sectionHtml += vaPbField('Business Hours', 'contact.hours', g('contact.hours'), 'text');
            }

            html += vaPbSection(label, icon, sectionHtml, isFirst);
            isFirst = false;
        }

        return html;
    }

    function buildArrayFields(basePath, schemaArray, currentContent) {
        let html = '';
        const currentArray = vaGetNestedVal(currentContent || {}, basePath);
        const arr = Array.isArray(currentArray) && currentArray.length > 0 ? currentArray : schemaArray;
        const itemLabel = basePath.split('.').pop().replace(/s$/, '').replace(/_/g, ' ');

        if (arr.length > 0 && typeof arr[0] === 'string') {
            const val = Array.isArray(currentArray) ? currentArray.join(', ') : (Array.isArray(schemaArray) ? schemaArray.join(', ') : '');
            return vaPbField(humanize(basePath.split('.').pop()) + ' (comma-separated)', basePath, val);
        }

        for (let i = 0; i < arr.length; i++) {
            const item = arr[i];
            if (typeof item !== 'object' || item === null) continue;

            html += `<div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                <span class="text-xs font-medium text-gray-500 block mb-2">${humanize(itemLabel)} ${i + 1}</span>`;

            const keys = Object.keys(item);
            let gridItems = [];

            for (const k of keys) {
                const val = item[k];
                const path = `${basePath}.${i}.${k}`;
                const currentVal = vaGetNestedVal(currentContent || {}, path) || val;

                if (k === 'page_content' && typeof val === 'object' && val !== null && !Array.isArray(val)) {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    html += `<div class="mt-3 p-3 rounded-lg bg-purple-500/5 border border-purple-500/10">
                        <span class="text-xs font-medium text-purple-400 block mb-2"><i class="fas fa-file-alt mr-1"></i>Service Page Content</span>`;
                    
                    const currentLayout = vaGetNestedVal(currentContent || {}, `${path}.layout`) || 'centered';
                    html += `<div class="mb-3">
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Layout Style</label>
                        <select data-path="${path}.layout" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                            <option value="centered" ${currentLayout === 'centered' ? 'selected' : ''}>Centered (Full Width)</option>
                            <option value="two-column" ${currentLayout === 'two-column' ? 'selected' : ''}>Two Column (Text + Image)</option>
                            <option value="sidebar" ${currentLayout === 'sidebar' ? 'selected' : ''}>Sidebar Layout</option>
                        </select>
                    </div>`;
                    
                    const pcKeys = Object.keys(val);
                    for (const pck of pcKeys) {
                        if (pck === 'layout') continue;
                        const pcVal = val[pck];
                        const pcPath = `${path}.${pck}`;
                        const pcCurrentVal = vaGetNestedVal(currentContent || {}, pcPath) || pcVal;
                        
                        if (Array.isArray(pcVal)) {
                            const arrVal = Array.isArray(pcCurrentVal) ? pcCurrentVal.join(', ') : (Array.isArray(pcVal) ? pcVal.join(', ') : '');
                            html += vaPbField(humanize(pck) + ' (comma-separated)', pcPath, arrVal);
                        } else {
                            const ftype = detectFieldType(pck, pcVal);
                            html += vaPbField(humanize(pck), pcPath, typeof pcCurrentVal === 'string' ? pcCurrentVal : (pcVal || ''), ftype);
                        }
                    }
                    html += '</div>';
                    continue;
                }

                if (typeof val === 'object' && val !== null && !Array.isArray(val)) continue;

                if (Array.isArray(val)) {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    const arrVal = Array.isArray(currentVal) ? currentVal.join(', ') : (Array.isArray(val) ? val.join(', ') : '');
                    html += vaPbField(humanize(k) + ' (comma-separated)', path, arrVal);
                    continue;
                }

                const ftype = detectFieldType(k, val);
                if (ftype === 'textarea') {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    html += vaPbField(humanize(k), path, typeof currentVal === 'string' ? currentVal : (val || ''), 'textarea');
                } else {
                    gridItems.push(vaPbField(humanize(k), path, typeof currentVal === 'string' ? currentVal : (val || ''), ftype));
                }
            }
            if (gridItems.length) {
                html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
            }
            html += '</div>';
        }
        return html;
    }

    function collectFormData(container) {
        const fields = container.querySelectorAll('.pf');
        const data = {};
        fields.forEach(f => {
            const path = f.dataset.path;
            if (!path || path.endsWith('-hex')) return;
            const parts = path.split('.');
            let obj = data;
            for (let i = 0; i < parts.length - 1; i++) {
                const part = parts[i];
                const nextPart = parts[i + 1];
                if (nextPart && nextPart.match(/^\d+$/)) {
                    if (!obj[part]) obj[part] = [];
                    obj = obj[part];
                } else if (part.match(/^\d+$/)) {
                    const idx = parseInt(part);
                    if (!obj[idx]) obj[idx] = {};
                    obj = obj[idx];
                } else {
                    if (!obj[part]) obj[part] = {};
                    obj = obj[part];
                }
            }
            const lastPart = parts[parts.length - 1];
            let value = f.value;
            
            if (f.type === 'checkbox') {
                value = f.checked;
            }
            
            if (value && typeof value === 'string' && (lastPart === 'features' || lastPart === 'badges' || lastPart === 'services')) {
                if (value.includes(',')) {
                    value = value.split(',').map(s => s.trim()).filter(Boolean);
                }
            }
            if (lastPart.match(/^\d+$/)) {
                obj[parseInt(lastPart)] = value;
            } else {
                obj[lastPart] = value;
            }
        });
        return data;
    }

    window.vaApplyColorPreset = function(preset) {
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
        alert('Color preset applied');
    };

    window.vaOpenMakeItForMe = function(userId, templateId) {
        // Create modal if it doesn't exist
        let modal = document.getElementById('va-ai-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'va-ai-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            modal.innerHTML = `
                <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-ai-modal').classList.add('hidden')"></div>
                <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                    <div class="p-4 border-b border-white/10 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h3>
                        <button onclick="document.getElementById('va-ai-modal').classList.add('hidden')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="ai-chat-container" class="flex-1 overflow-y-auto p-4 space-y-4"></div>
                    <div class="p-4 border-t border-white/10">
                        <div class="flex gap-2">
                            <textarea id="ai-input" rows="2" placeholder="Describe your business... e.g. 'I'm a criminal defense attorney in Atlanta with 15 years of experience'" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                            <button id="ai-send-btn" class="px-4 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-brand-500 text-white font-medium hover:opacity-90 transition-opacity"><i class="fas fa-paper-plane"></i></button>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Tell me about your business and I'll help fill in your template fields automatically.</p>
                        <button type="button" onclick="vaResetAiChat()" class="text-xs text-gray-500 hover:text-gray-300 underline mt-1 block">
                            Start Over
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Show modal
        modal.classList.remove('hidden');

        const chatContainer = document.getElementById('ai-chat-container');
        const form = document.getElementById('va-edit-tpl-form');

        if (window.MakeItForMe && form) {
            if (!window.vaAiInstance || window.vaAiInstance._userId !== userId) {
                chatContainer.innerHTML = '';
                window.vaAiInstance = new window.MakeItForMe({
                    form: form,
                    chatContainer: chatContainer,
                    inputField: document.getElementById('ai-input'),
                    sendButton: document.getElementById('ai-send-btn')
                });
                window.vaAiInstance._userId = userId;
            } else {
                window.vaAiInstance.targetForm = form;
                window.vaAiInstance.chatContainer = chatContainer;
                window.vaAiInstance.inputField = document.getElementById('ai-input');
                window.vaAiInstance.sendButton = document.getElementById('ai-send-btn');
                window.vaAiInstance._rebindListeners();
            }
            chatContainer.scrollTop = chatContainer.scrollHeight;
        } else if (!window.MakeItForMe) {
            chatContainer.innerHTML = '<div class="text-center text-gray-500 py-8">Loading AI assistant...</div>';
        }
    };

    // -- ChatGPT Prompt Tool Functions --
    window.vaGenerateChatGPTPrompt = function(formId) {
        formId = formId || 'va-edit-tpl-form';
        var isPageForm = formId === 'va-edit-page-form';
        var isCreateForm = formId === 'va-create-tpl-form';
        var form = document.getElementById(formId);
        if (!form) { alert('Form not found. Please open a template to edit first.'); return; }
        var fields = form.querySelectorAll('.pf');
        var paths = [];
        fields.forEach(function(f) {
            var p = f.dataset.path;
            if (p && !p.endsWith('-hex')) paths.push(p);
        });
        if (paths.length === 0) {
            // Expand all collapsed sections so fields become available
            form.querySelectorAll('.pb-section-body.hidden').forEach(function(el) { el.classList.remove('hidden'); });
            // Re-query after expanding
            form.querySelectorAll('.pf').forEach(function(f) {
                var p = f.dataset.path;
                if (p && !p.endsWith('-hex')) paths.push(p);
            });
        }
        // For name-based forms (e.g. create form), collect from [name] attributes
        if (paths.length === 0 && isCreateForm) {
            form.querySelectorAll('input[name], textarea[name], select[name]').forEach(function(f) {
                var n = f.name;
                if (!n || n === 'user_id' || n === 'template_id') return;
                if (f.type === 'color' || f.type === 'checkbox' || f.type === 'radio' || f.type === 'submit' || f.type === 'button') return;
                if (paths.indexOf(n) === -1) paths.push(n);
            });
        }
        if (paths.length === 0) { alert('No template fields found. The form may still be loading.'); return; }

        var businessName = '';
        var bnField = form.querySelector('[data-path="meta.business_name"]') || form.querySelector('[name="meta.business_name"]');
        if (bnField && bnField.value) businessName = bnField.value;

        var prompt = 'I need you to find business details' + (businessName ? ' for "' + businessName + '"' : '') + ' and return them in the following JSON format. Fill in every field as accurately as possible. If you cannot find a value, use a reasonable professional default. Return ONLY valid JSON, no explanation.\n\n{\n';
        var seen = {};
        paths.forEach(function(p) {
            if (seen[p]) return;
            seen[p] = true;
            prompt += '  "' + p + '": "",\n';
        });
        prompt += '}\n\nNotes:\n- For color fields (e.g. branding.primary_color), use hex codes like #1e3a8a\n- For array fields like services.items.0.title, fill in realistic service names\n- For features/badges (comma-separated), return a comma-separated string\n- For image_url fields, use placeholder URLs from unsplash (https://images.unsplash.com/...)\n- For bio/description fields, write 2-3 professional sentences';

        var suffix = isPageForm ? '-page' : (isCreateForm ? '-create' : '');
        var promptOutput = document.getElementById('va-gpt-prompt-output' + suffix);
        var promptArea = document.getElementById('va-gpt-prompt-area' + suffix);
        var pasteArea = document.getElementById('va-gpt-paste-area' + suffix);
        if (promptOutput) promptOutput.value = prompt;
        if (promptArea) promptArea.classList.remove('hidden');
        if (pasteArea) pasteArea.classList.add('hidden');
    };

    window.vaTogglePasteArea = function(suffix) {
        suffix = suffix || '';
        // Try page form first, then template form
        var pasteArea = document.getElementById('va-gpt-paste-area' + suffix) || document.getElementById('va-gpt-paste-area-page') || document.getElementById('va-gpt-paste-area');
        var promptArea = document.getElementById('va-gpt-prompt-area' + suffix) || document.getElementById('va-gpt-prompt-area-page') || document.getElementById('va-gpt-prompt-area');
        var statusEl = document.getElementById('va-gpt-apply-status' + suffix) || document.getElementById('va-gpt-apply-status-page') || document.getElementById('va-gpt-apply-status');
        if (pasteArea) pasteArea.classList.toggle('hidden');
        if (promptArea) promptArea.classList.add('hidden');
        if (statusEl) statusEl.textContent = '';
    };

    window.vaCopyPromptToClipboard = function(textareaId) {
        var ta = document.getElementById(textareaId || 'va-gpt-prompt-output');
        if (!ta) return;
        navigator.clipboard.writeText(ta.value).then(function() {
            var btn = ta.nextElementSibling;
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check mr-1"></i> Copied!';
            setTimeout(function() { btn.innerHTML = orig; }, 2000);
        });
    };

    window.vaApplyGPTResponse = function(formId, inputId) {
        formId = formId || 'va-edit-tpl-form';
        inputId = inputId || 'va-gpt-paste-input';
        var isPageForm = formId === 'va-edit-page-form';
        var isCreateForm = formId === 'va-create-tpl-form';
        var suffix = isPageForm ? '-page' : (isCreateForm ? '-create' : '');
        
        var raw = document.getElementById(inputId).value.trim();
        var statusEl = document.getElementById('va-gpt-apply-status' + suffix);
        if (!raw) { if (statusEl) statusEl.textContent = 'Paste a response first.'; return; }

        // Try to extract JSON from the response (ChatGPT may wrap in ```json blocks)
        var jsonStr = raw;
        var jsonMatch = raw.match(/```(?:json)?\s*([\s\S]*?)```/);
        if (jsonMatch) jsonStr = jsonMatch[1].trim();

        var data;
        try { data = JSON.parse(jsonStr); } catch(e) {
            if (statusEl) {
                statusEl.textContent = 'Invalid JSON. Make sure ChatGPT returned valid JSON.';
                statusEl.className = 'text-xs text-red-400 ml-2';
            }
            return;
        }

        var form = document.getElementById(formId);
        if (!form) return;

        var filled = 0, total = 0;
        Object.keys(data).forEach(function(path) {
            var val = data[path];
            if (val === null || val === undefined || val === '') return;
            total++;
            var el = form.querySelector('[data-path="' + path + '"]') || form.querySelector('[name="' + path + '"]');
            if (el) {
                if (el.type === 'checkbox') {
                    el.checked = !!val;
                } else if (el.type === 'color') {
                    el.value = val;
                    el.dispatchEvent(new Event('input'));
                    var hex = form.querySelector('[data-path="' + path + '-hex"]');
                    if (hex) hex.value = val;
                } else {
                    el.value = typeof val === 'object' ? JSON.stringify(val) : String(val);
                }
                filled++;
            }
        });

        if (statusEl) {
            statusEl.textContent = 'Filled ' + filled + ' of ' + total + ' fields.';
            statusEl.className = 'text-xs text-green-400 ml-2';
        }
    };

    // -- Make It For Me for Prospect Page --
    window.vaOpenMakeItForMeForProspect = function() {
        // Create modal if it doesn't exist
        let modal = document.getElementById('va-ai-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'va-ai-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            modal.innerHTML = `
                <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-ai-modal').classList.add('hidden')"></div>
                <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                    <div class="p-4 border-b border-white/10 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h3>
                        <button onclick="document.getElementById('va-ai-modal').classList.add('hidden')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="ai-chat-container" class="flex-1 overflow-y-auto p-4 space-y-4"></div>
                    <div class="p-4 border-t border-white/10">
                        <div class="flex gap-2">
                            <textarea id="ai-input" rows="2" placeholder="Describe the business... e.g. 'Criminal defense attorney in Atlanta with 15 years experience'" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                            <button id="ai-send-btn" class="px-4 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-brand-500 text-white font-medium hover:opacity-90 transition-opacity"><i class="fas fa-paper-plane"></i></button>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Tell me about the business and I'll help fill in the template fields automatically.</p>
                        <button type="button" onclick="vaResetAiChat()" class="text-xs text-gray-500 hover:text-gray-300 underline mt-1 block">Start Over</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Show modal
        modal.classList.remove('hidden');

        const chatContainer = document.getElementById('ai-chat-container');
        const form = document.getElementById('va-edit-page-form');

        if (window.MakeItForMe && form) {
            chatContainer.innerHTML = '';
            window.vaAiInstance = new window.MakeItForMe({
                form: form,
                chatContainer: chatContainer,
                inputField: document.getElementById('ai-input'),
                sendButton: document.getElementById('ai-send-btn')
            });
            chatContainer.scrollTop = chatContainer.scrollHeight;
        } else if (!window.MakeItForMe) {
            chatContainer.innerHTML = '<div class="text-center text-gray-500 py-8">Loading AI assistant...</div>';
        }
    };

    async function vaEditTemplate(userId) {
        if (!P.can_edit_templates) {
            content.innerHTML = `<div class="flex items-center justify-center h-64 text-gray-400"><div class="text-center"><i class="fas fa-lock text-4xl mb-4 opacity-50"></i><p class="text-lg font-medium">Template Editing Restricted</p></div></div>`;
            pageTitle.textContent = 'Restricted';
            return;
        }

        const assignedUser = (D.assigned_users || []).find(u => u.id == userId);
        const userName = assignedUser ? (assignedUser.first_name ? assignedUser.first_name + ' ' + (assignedUser.last_name||'') : assignedUser.username) : 'User #' + userId;
        pageTitle.textContent = 'Edit Template — ' + userName;

        content.innerHTML = '<div class="text-center py-12 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading template...</div>';

        // Fetch user template AND base template schema in parallel
        const [result, tplResult] = await Promise.all([
            api('get_user_template', { user_id: userId }, 'GET'),
            api('get_template', { id: null }, 'GET') // Will fetch based on user template
        ]);

        if (!result.success || !result.user_template) {
            content.innerHTML = `<div class="text-center py-12"><p class="text-red-400 mb-4">No template found for this user.</p><a href="#templates" class="text-brand-400 hover:underline"><i class="fas fa-arrow-left mr-1"></i>Back to Templates</a></div>`;
            return;
        }

        const ut = result.user_template;
        const templateId = ut.template_id;
        const slug = ut.slug || 'home';
        const tc = typeof ut.content === 'string' ? JSON.parse(ut.content || '{}') : (ut.content || {});

        // Fetch base template schema
        const tplSchemaResult = templateId ? await api('get_template', { id: templateId }, 'GET') : { success: false };
        const baseContent = (tplSchemaResult.success && tplSchemaResult.template?.base_content)
            ? (typeof tplSchemaResult.template.base_content === 'string' ? JSON.parse(tplSchemaResult.template.base_content) : tplSchemaResult.template.base_content)
            : tc;

        content.innerHTML = `
        <div class="mb-4">
            <a href="#templates" class="inline-flex items-center gap-2 text-sm text-gray-400 hover:text-white transition-colors"><i class="fas fa-arrow-left"></i> Back to Templates</a>
        </div>
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-6 border-b border-white/5 flex items-center justify-between">
                <h3 class="text-lg font-bold"><i class="fas fa-project-diagram mr-2 text-brand-400"></i>Edit: ${esc(ut.template_name || 'Project')}</h3>
                <button onclick="vaViewTemplate(${userId})" class="px-3 py-1.5 rounded-lg bg-white/5 text-gray-300 text-sm hover:bg-white/10 transition-colors"><i class="fas fa-eye mr-1"></i>Preview</button>
            </div>
            <div id="va-edit-tpl-body" class="p-6">
                <div class="space-y-3">
                    <form id="va-edit-tpl-form" class="space-y-3">
                        <input type="hidden" name="user_id" value="${userId}">
                        <input type="hidden" name="template_id" value="${templateId}">
                        <input type="hidden" name="slug" value="${esc(slug)}">

                        <!-- Make It For Me AI Button -->
                        <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h4>
                                    <p class="text-xs text-gray-400 mt-1">Let AI help you fill in the template content automatically</p>
                                </div>
                                <button type="button" onclick="vaOpenMakeItForMe(${userId}, ${templateId})" class="px-4 py-2 rounded-lg bg-gradient-to-r from-purple-500 to-brand-500 text-white text-sm font-medium hover:opacity-90 transition-opacity">
                                    <i class="fas fa-wand-magic-sparkles mr-1"></i> Make It For Me
                                </button>
                            </div>
                        </div>

                        <!-- ChatGPT Prompt Generator -->
                        <div class="p-4 rounded-xl bg-gradient-to-r from-cyan-500/10 to-green-500/10 border border-cyan-500/20">
                            <div class="flex items-center justify-between mb-2">
                                <div>
                                    <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-robot text-cyan-400"></i> ChatGPT Prompt Tool</h4>
                                    <p class="text-xs text-gray-400 mt-1">Generate a prompt for ChatGPT, then paste the response to auto-fill fields</p>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="vaGenerateChatGPTPrompt()" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                                        <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                                    </button>
                                    <button type="button" onclick="vaTogglePasteArea()" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                                        <i class="fas fa-paste mr-1"></i> Paste Response
                                    </button>
                                </div>
                            </div>
                            <div id="va-gpt-prompt-area" class="hidden mt-3">
                                <textarea id="va-gpt-prompt-output" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                                <button type="button" onclick="vaCopyPromptToClipboard()" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                            </div>
                            <div id="va-gpt-paste-area" class="hidden mt-3">
                                <textarea id="va-gpt-paste-input" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                                <button type="button" onclick="vaApplyGPTResponse()" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                                <span id="va-gpt-apply-status" class="text-xs text-gray-500 ml-2"></span>
                            </div>
                        </div>

                        ${buildDynamicForm(baseContent, tc)}

                        <!-- Color Presets -->
                        ${vaPbSection('Design Presets', 'paint-brush', `
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-2">Color Scheme Preset</label>
                                <div class="grid grid-cols-3 gap-2">
                                    ${[
                                        {name:'Professional Blue', val:'professional_blue', colors:['#1e40af','#3b82f6','#60a5fa']},
                                        {name:'Elegant Dark', val:'elegant_dark', colors:['#1f2937','#4b5563','#9ca3af']},
                                        {name:'Modern Purple', val:'modern_purple', colors:['#6d28d9','#8b5cf6','#a78bfa']},
                                        {name:'Forest Green', val:'forest_green', colors:['#065f46','#10b981','#34d399']},
                                        {name:'Warm Red', val:'warm_red', colors:['#991b1b','#ef4444','#fca5a5']},
                                        {name:'Gold & Black', val:'gold_black', colors:['#1a1a1a','#d4a017','#f5d060']}
                                    ].map(p => `
                                        <button type="button" onclick="vaApplyColorPreset('${p.val}')" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors text-left">
                                            <div class="flex gap-1 mb-1">${p.colors.map(c => `<span class="w-4 h-4 rounded-full" style="background:${c}"></span>`).join('')}</div>
                                            <span class="text-[10px] text-gray-400">${p.name}</span>
                                        </button>
                                    `).join('')}
                                </div>
                            </div>
                        `)}

                        <div class="flex gap-3 pt-2">
                            <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Changes</button>
                            <a href="#templates" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors text-center">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>`;

        // Sync color pickers
        const body = document.getElementById('va-edit-tpl-body');
        body.querySelectorAll('input[type="color"]').forEach(cp => {
            cp.addEventListener('input', () => {
                const hexInput = cp.nextElementSibling;
                if (hexInput) hexInput.value = cp.value;
            });
        });

        // Form submission
        document.getElementById('va-edit-tpl-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = collectFormData(body);
            const r = await api('save_user_template', {
                user_id: userId,
                template_id: templateId,
                slug: slug,
                content: JSON.stringify(data)
            });
            if (r.success) { alert('Template saved successfully!'); }
            else alert(r.message || 'Failed to save template');
        });
    }

    // ==========================================
    // PAGE: ACTIVITY LOG
    // ==========================================
    pages.activity = function() {
        pageTitle.textContent = 'Activity Log';
        const activity = D.recent_activity || [];

        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-bold mb-4">Recent Activity</h3>
            ${activity.length === 0 ? '<p class="text-gray-500 text-sm">No activity recorded yet.</p>' :
            `<div class="space-y-3">${activity.map(a => `
                <div class="flex items-start gap-3 py-3 border-b border-white/5 last:border-0">
                    <div class="w-9 h-9 rounded-full bg-white/5 flex items-center justify-center shrink-0"><i class="fas fa-circle text-[8px] text-gray-400"></i></div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm"><span class="font-medium text-white">${esc(a.username||'System')}</span> <span class="text-gray-400">${esc((a.action||'').replace(/_/g,' '))}</span></p>
                        ${a.details ? `<p class="text-xs text-gray-500 mt-1">${esc(a.details)}</p>` : ''}
                        <p class="text-xs text-gray-500 mt-1">${fmtDateTime(a.created_at)}</p>
                    </div>
                </div>
            `).join('')}</div>`}
        </div>`;
    };

    // ==========================================
    // PAGE: CALENDAR
    // ==========================================
    pages.calendar = function() {
        pageTitle.textContent = 'Calendar';
        const today = new Date();
        window._calYear = today.getFullYear();
        window._calMonth = today.getMonth();
        window._calEvents = [];

        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold" id="cal-title">${today.toLocaleString('default',{month:'long'})} ${today.getFullYear()}</h3>
                <div class="flex gap-2">
                    <button onclick="vaCalNav(-1)" class="p-2 rounded-lg bg-white/5 hover:bg-white/10"><i class="fas fa-chevron-left text-sm"></i></button>
                    <button onclick="vaCalNav(0)" class="px-3 py-2 rounded-lg bg-white/5 hover:bg-white/10 text-xs font-medium">Today</button>
                    <button onclick="vaCalNav(1)" class="p-2 rounded-lg bg-white/5 hover:bg-white/10"><i class="fas fa-chevron-right text-sm"></i></button>
                </div>
            </div>
            <div class="grid grid-cols-7 gap-px bg-white/5 rounded-xl overflow-hidden">
                ${['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(d => `<div class="p-2 text-center text-xs font-medium text-gray-400 bg-surface-900">${d}</div>`).join('')}
                <div id="cal-days" class="col-span-7 grid grid-cols-7 gap-px"></div>
            </div>
        </div>

        <!-- Upcoming Events -->
        <div class="mt-6 bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="font-semibold mb-4"><i class="fas fa-clock mr-2 text-brand-400"></i>Upcoming Events</h3>
            <div id="cal-upcoming" class="space-y-3"><div class="text-center py-4 text-gray-500 text-sm">Loading...</div></div>
        </div>

        <!-- Calendar Event Modal -->
        <div id="va-cal-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="vaCloseModal('va-cal-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-md">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="va-cal-modal-title">Event</h3>
                        <button onclick="vaCloseModal('va-cal-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="va-cal-modal-body" class="p-6"></div>
                </div>
            </div>
        </div>`;

        renderCal(window._calYear, window._calMonth);
    };

    window.vaOpenModal = function(id) { document.getElementById(id)?.classList.remove('hidden'); };
    window.vaCloseModal = function(id) { document.getElementById(id)?.classList.add('hidden'); };

    window.vaCalNav = function(dir) {
        if (dir === 0) {
            const t = new Date();
            window._calYear = t.getFullYear();
            window._calMonth = t.getMonth();
        } else {
            window._calMonth += dir;
            if (window._calMonth < 0) { window._calMonth = 11; window._calYear--; }
            if (window._calMonth > 11) { window._calMonth = 0; window._calYear++; }
        }
        renderCal(window._calYear, window._calMonth);
    };

    async function renderCal(y, m) {
        const title = document.getElementById('cal-title');
        const container = document.getElementById('cal-days');
        if (!title || !container) return;
        title.textContent = new Date(y, m).toLocaleString('default',{month:'long'}) + ' ' + y;

        // Fetch events
        const result = await api('get_calendar_events', { year: y, month: m + 1, user_id: D.user.id }, 'GET');
        const events = result.success ? (result.events || []) : [];
        window._calEvents = events;

        // Group by day
        const byDay = {};
        events.forEach(ev => {
            const day = new Date(ev.start_time).getDate();
            if (!byDay[day]) byDay[day] = [];
            byDay[day].push(ev);
        });

        const firstDay = new Date(y, m, 1).getDay();
        const days = new Date(y, m+1, 0).getDate();
        const today = new Date();
        let html = '';
        for (let i = 0; i < firstDay; i++) html += '<div class="p-3 min-h-[80px] bg-surface-950/50"></div>';
        for (let d = 1; d <= days; d++) {
            const isToday = d===today.getDate() && m===today.getMonth() && y===today.getFullYear();
            const dayEvts = byDay[d] || [];
            html += `<div class="p-2 min-h-[80px] bg-surface-900 hover:bg-white/[0.03] transition-colors cursor-pointer" onclick="vaCalDayClick(${y},${m},${d})">
                <div class="text-sm font-medium mb-1 ${isToday ? 'w-7 h-7 rounded-full gradient-accent flex items-center justify-center text-white' : 'text-gray-400'}">${d}</div>
                ${dayEvts.slice(0,3).map(ev => `
                    <div onclick="event.stopPropagation();vaViewCalEvent(${ev.id})" class="text-[10px] leading-tight px-1.5 py-0.5 rounded mb-0.5 truncate cursor-pointer hover:opacity-80" style="background:${ev.color||'#3b82f6'}25;color:${ev.color||'#3b82f6'}">${esc(ev.title)}</div>
                `).join('')}
                ${dayEvts.length > 3 ? `<div class="text-[10px] text-gray-500">+${dayEvts.length-3} more</div>` : ''}
            </div>`;
        }
        container.innerHTML = html;

        // Upcoming events
        const upcoming = document.getElementById('cal-upcoming');
        if (upcoming) {
            const now = new Date();
            const future = events.filter(ev => new Date(ev.start_time) >= now && ev.status !== 'completed').slice(0, 8);
            if (!future.length) {
                upcoming.innerHTML = '<div class="text-center py-4 text-gray-500 text-sm"><i class="fas fa-calendar-check text-2xl mb-2 block opacity-40"></i>No upcoming events this month</div>';
            } else {
                const icons = {call:'fa-phone',meeting:'fa-handshake',follow_up:'fa-redo',demo:'fa-desktop',task:'fa-tasks',other:'fa-calendar'};
                upcoming.innerHTML = future.map(ev => `
                    <div onclick="vaViewCalEvent(${ev.id})" class="flex items-center gap-3 p-3 rounded-xl bg-white/5 hover:bg-white/[0.07] cursor-pointer transition-colors">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" style="background:${ev.color||'#3b82f6'}20"><i class="fas ${icons[ev.event_type]||'fa-calendar'} text-xs" style="color:${ev.color||'#3b82f6'}"></i></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium truncate">${esc(ev.title)}</div>
                            <div class="text-xs text-gray-500">${fmtDateTime(ev.start_time)}${ev.lead_name ? ' · '+esc(ev.lead_name) : ''}</div>
                        </div>
                    </div>
                `).join('');
            }
        }
    }

    window.vaCalDayClick = function(y, m, d) {
        const dateStr = `${y}-${String(m+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
        vaOpenModal('va-cal-modal');
        document.getElementById('va-cal-modal-title').textContent = 'New Event';
        document.getElementById('va-cal-modal-body').innerHTML = `
        <form id="va-cal-form" class="space-y-4">
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Title *</label>
                <input name="title" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Date *</label>
                    <input name="start_date" type="date" value="${dateStr}" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Time</label>
                    <input name="start_time_val" type="time" value="09:00" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
            </div>
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Type</label>
                <select name="event_type" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="task">Task</option><option value="call">Call</option><option value="meeting">Meeting</option>
                    <option value="follow_up">Follow Up</option><option value="demo">Demo</option><option value="other">Other</option>
                </select></div>
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Description</label>
                <textarea name="description" rows="3" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea></div>
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Color</label>
                <div class="flex gap-2">${['#3b82f6','#22c55e','#f59e0b','#ef4444','#8b5cf6','#06b6d4'].map(c => `<button type="button" onclick="this.closest('form').querySelector('[name=color]').value='${c}';this.closest('.flex').querySelectorAll('button').forEach(b=>b.classList.remove('ring-2','ring-white'));this.classList.add('ring-2','ring-white')" class="w-7 h-7 rounded-full" style="background:${c}"></button>`).join('')}
                <input type="hidden" name="color" value="#3b82f6"></div></div>
            <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90"><i class="fas fa-plus mr-2"></i>Create Event</button>
        </form>`;
        document.getElementById('va-cal-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            data.start_time = `${data.start_date} ${data.start_time_val || '09:00'}:00`;
            const r = await api('create_calendar_event', data);
            if (r.success) { alert('Event created'); vaCloseModal('va-cal-modal'); renderCal(window._calYear, window._calMonth); }
            else alert(r.message || 'Failed');
        });
    };

    window.vaViewCalEvent = function(eventId) {
        const ev = window._calEvents?.find(e => e.id == eventId);
        if (!ev) return;
        vaOpenModal('va-cal-modal');
        document.getElementById('va-cal-modal-title').textContent = 'Event Details';
        const icons = {call:'fa-phone',meeting:'fa-handshake',follow_up:'fa-redo',demo:'fa-desktop',task:'fa-tasks',other:'fa-calendar'};
        document.getElementById('va-cal-modal-body').innerHTML = `
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:${ev.color||'#3b82f6'}20"><i class="fas ${icons[ev.event_type]||'fa-calendar'}" style="color:${ev.color||'#3b82f6'}"></i></div>
                <div><div class="font-bold text-lg">${esc(ev.title)}</div><div class="text-xs text-gray-400 capitalize">${(ev.event_type||'').replace(/_/g,' ')}</div></div>
            </div>
            <div class="grid grid-cols-2 gap-3 p-4 rounded-xl bg-white/5">
                <div><span class="text-xs text-gray-500">Date</span><div class="text-sm">${fmtDate(ev.start_time)}</div></div>
                <div><span class="text-xs text-gray-500">Time</span><div class="text-sm">${new Date(ev.start_time).toLocaleTimeString('en-US',{hour:'numeric',minute:'2-digit'})}</div></div>
                <div><span class="text-xs text-gray-500">Status</span><div class="mt-1">${statusBadge(ev.status||'scheduled')}</div></div>
                <div><span class="text-xs text-gray-500">Created by</span><div class="text-sm">${esc(ev.first_name?ev.first_name+' '+(ev.last_name||''):ev.username||'—')}</div></div>
            </div>
            ${ev.lead_name ? `<div class="flex items-center gap-2 text-sm"><i class="fas fa-building text-brand-400"></i><span class="text-gray-300">Lead: ${esc(ev.lead_name)}</span></div>` : ''}
            ${ev.description ? `<div class="p-3 rounded-xl bg-white/5"><p class="text-sm text-gray-300 whitespace-pre-wrap">${esc(ev.description)}</p></div>` : ''}
            <div class="flex gap-2 pt-2">
                <button onclick="vaCompleteEvent(${ev.id})" class="flex-1 py-2.5 rounded-xl bg-green-500/15 text-green-400 text-sm font-medium hover:bg-green-500/25 transition-colors"><i class="fas fa-check mr-1"></i>Complete</button>
                <button onclick="vaDeleteEvent(${ev.id})" class="flex-1 py-2.5 rounded-xl bg-red-500/15 text-red-400 text-sm font-medium hover:bg-red-500/25 transition-colors"><i class="fas fa-trash mr-1"></i>Delete</button>
            </div>
        </div>`;
    };

    window.vaCompleteEvent = async function(id) {
        const r = await api('update_calendar_event', { id, status: 'completed' });
        if (r.success) { alert('Event completed'); vaCloseModal('va-cal-modal'); renderCal(window._calYear, window._calMonth); }
        else alert(r.message || 'Failed');
    };

    window.vaDeleteEvent = async function(id) {
        if (!confirm('Delete this event?')) return;
        const r = await api('delete_calendar_event', { id });
        if (r.success) { alert('Event deleted'); vaCloseModal('va-cal-modal'); renderCal(window._calYear, window._calMonth); }
        else alert(r.message || 'Failed');
    };

    // ==========================================
    // PAGE: PROSPECTS
    // ==========================================
    let _vaAiGeneratedContent = {};

    pages.prospects = function() {
        pageTitle.textContent = 'Prospects';

        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-white/5">
                <div class="relative flex-1 max-w-sm">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="va-prospect-search" type="text" placeholder="Search prospects..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                </div>
            </div>
            <div class="overflow-x-auto"><table class="w-full text-sm">
                <thead><tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                    <th class="px-4 py-3 text-left">Business</th>
                    <th class="px-4 py-3 text-left">Contact</th>
                    <th class="px-4 py-3 text-left">Username</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Next Follow Up</th>
                    <th class="px-4 py-3 text-left">Actions</th>
                </tr></thead>
                <tbody id="va-prospects-body"><tr><td colspan="6" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
            </table></div>
        </div>

        <!-- Set Username Modal -->
        <div id="va-set-username-modal" class="fixed inset-0 z-[60] hidden">
            <div class="modal-overlay absolute inset-0" onclick="vaCloseModal('va-set-username-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-md shadow-2xl">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-at mr-2 text-brand-400"></i>Set Username</h3>
                        <button onclick="vaCloseModal('va-set-username-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="va-set-username-body" class="p-6"></div>
                </div>
            </div>
        </div>

        <!-- Create User Template Modal -->
        <div id="va-create-tpl-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="vaCloseModal('va-create-tpl-modal'); vaLoadProspects()"></div>
            <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                <div class="p-4 border-b border-white/10 flex items-center justify-between shrink-0">
                    <h3 class="text-lg font-bold"><i class="fas fa-plus-circle mr-2 text-brand-400"></i>Create User Template</h3>
                    <button onclick="vaCloseModal('va-create-tpl-modal'); vaLoadProspects()" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                </div>
                <div id="va-create-tpl-body" class="flex-1 overflow-y-auto p-6"></div>
            </div>
        </div>

        <!-- Edit Prospect Preview Modal -->
        <div id="va-edit-preview-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="vaCloseModal('va-edit-preview-modal')"></div>
            <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                <div class="p-4 border-b border-white/10 flex items-center justify-between shrink-0">
                    <h3 class="text-lg font-bold" id="va-edit-preview-title"><i class="fas fa-eye mr-2 text-purple-400"></i>Edit Preview</h3>
                    <button onclick="vaCloseModal('va-edit-preview-modal')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                </div>
                <div id="va-edit-preview-body" class="flex-1 overflow-y-auto p-6"></div>
            </div>
        </div>

        <!-- Sales Funnel Modal -->
        <div id="va-funnel-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="vaCloseModal('va-funnel-modal'); vaLoadProspects()"></div>
            <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                <div class="p-4 border-b border-white/10 flex items-center justify-between shrink-0">
                    <h3 class="text-lg font-bold"><i class="fas fa-chart-line mr-2 text-brand-400"></i>Sales Funnel</h3>
                    <button onclick="vaCloseModal('va-funnel-modal'); vaLoadProspects()" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                </div>
                <div id="va-funnel-body" class="flex-1 overflow-y-auto p-6"></div>
            </div>
        </div>`;

        vaLoadProspects();
        document.getElementById('va-prospect-search')?.addEventListener('input', debounce(vaLoadProspects, 300));
    };

    async function vaLoadProspects() {
        const search = document.getElementById('va-prospect-search')?.value || '';
        const result = await api('get_prospects', { search, assigned_va: D.user.id }, 'GET');
        const tbody = document.getElementById('va-prospects-body');
        if (!tbody) return;

        if (!result.success || !result.prospects?.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No prospects found</td></tr>`;
            return;
        }

        tbody.innerHTML = result.prospects.map(p => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02] transition-colors">
                <td class="px-4 py-3">
                    <div class="font-medium text-white">${esc(p.business_name)}</div>
                    <div class="text-xs text-gray-500">${esc(p.industry || p.target_niche || '')}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="text-gray-300">${esc(p.phone || '—')}</div>
                    <div class="text-xs text-gray-500">${esc(p.email || '')}</div>
                </td>
                <td class="px-4 py-3">
                    ${p.username ? `<span class="text-xs text-brand-400 font-mono">@${esc(p.username)}</span>` : '<span class="text-xs text-gray-500">—</span>'}
                    ${p.preview_id ? '<i class="fas fa-check-circle text-green-400 text-xs ml-1" title="Preview ready"></i>' : ''}
                </td>
                <td class="px-4 py-3">
                    ${statusBadge(p.lead_status)}
                    ${p.funnel_paused_until && new Date(p.funnel_paused_until) > new Date() ? '<span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] bg-amber-500/20 text-amber-400">Paused</span>' : ''}
                </td>
                <td class="px-4 py-3">
                    <div class="text-xs text-gray-400">${p.next_followup_date ? fmtDate(p.next_followup_date) : '—'}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="flex gap-1 flex-wrap">
                        ${!p.funnel_id && p.funnel_status !== 'active' && p.funnel_status !== 'nurture' ? `
                            <button onclick="vaStartSellFunnel(${p.id}, '${esc(p.business_name).replace(/'/g, "\\'")}')" class="px-2.5 py-1.5 rounded-lg bg-green-500/20 hover:bg-green-500/30 text-green-400 text-xs font-medium transition-colors" title="Start Sell Funnel"><i class="fas fa-play mr-1"></i>Start Funnel</button>
                        ` : ''}
                        ${p.funnel_status === 'active' ? `
                            <button onclick="vaContinueFunnel(${p.id})" class="px-2.5 py-1.5 rounded-lg ${p.funnel_paused_until && new Date(p.funnel_paused_until) > new Date() ? 'bg-amber-500/20 hover:bg-amber-500/30 text-amber-400' : 'bg-blue-500/20 hover:bg-blue-500/30 text-blue-400'} text-xs font-medium transition-colors" title="Continue Funnel"><i class="fas ${p.funnel_paused_until && new Date(p.funnel_paused_until) > new Date() ? 'fa-pause' : 'fa-forward'} mr-1"></i>${p.funnel_paused_until && new Date(p.funnel_paused_until) > new Date() ? 'Paused' : 'Continue'}</button>
                            ${p.preview_id ? `<button onclick="vaEditProspectPreview(${p.id})" class="px-2.5 py-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-green-400 text-xs font-medium transition-colors" title="Edit Template"><i class="fas fa-file-pen mr-1"></i>Edit</button>` : ''}
                            <button onclick="vaEndFunnel(${p.id}, '${esc(p.business_name).replace(/'/g, "\\'")}')" class="px-2.5 py-1.5 rounded-lg bg-red-500/20 hover:bg-red-500/30 text-red-400 text-xs font-medium transition-colors" title="End Funnel"><i class="fas fa-stop mr-1"></i>End</button>
                        ` : ''}
                        ${p.funnel_status === 'nurture' ? `
                            <button onclick="vaContinueFunnel(${p.id})" class="px-2.5 py-1.5 rounded-lg bg-yellow-500/20 hover:bg-yellow-500/30 text-yellow-400 text-xs font-medium transition-colors" title="Nurture"><i class="fas fa-inbox mr-1"></i>Nurture</button>
                            ${p.preview_id ? `<button onclick="vaEditProspectPreview(${p.id})" class="px-2.5 py-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-green-400 text-xs font-medium transition-colors" title="Edit Template"><i class="fas fa-file-pen mr-1"></i>Edit</button>` : ''}
                            <button onclick="vaRestartFunnel(${p.id})" class="px-2.5 py-1.5 rounded-lg bg-purple-500/20 hover:bg-purple-500/30 text-purple-400 text-xs font-medium transition-colors" title="Restart Funnel"><i class="fas fa-redo mr-1"></i>Restart</button>
                        ` : ''}
                        ${p.funnel_status === 'ended' ? `
                            <span class="px-2 py-1 rounded-full text-xs bg-gray-500/20 text-gray-400">Ended</span>
                            <button onclick="vaRestartFunnel(${p.id})" class="px-2.5 py-1.5 rounded-lg bg-purple-500/20 hover:bg-purple-500/30 text-purple-400 text-xs font-medium transition-colors" title="Restart Funnel"><i class="fas fa-redo mr-1"></i>Restart</button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `).join('');
    }

    // -- Set Username --
    window.vaSetProspectUsername = async function(prospectId, businessName) {
        vaOpenModal('va-set-username-modal');
        const body = document.getElementById('va-set-username-body');
        const suggestedUsername = businessName.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').substring(0, 30);

        const previewResult = await api('get_prospect_preview', { prospect_id: prospectId }, 'GET');
        const hasPreview = previewResult.success && previewResult.preview;
        const existingUsername = previewResult.preview?.username || '';

        body.innerHTML = `
        <div class="space-y-4">
            <p class="text-sm text-gray-400">Set a username for <strong class="text-white">${esc(businessName)}</strong>.</p>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Username</label>
                <input id="va-username-input" type="text" value="${existingUsername || suggestedUsername}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="e.g. smith_law">
                <p class="text-xs text-gray-500 mt-1">Preview URL: <span class="text-brand-400">sales.kfdigitals.com/<span id="va-username-preview">${existingUsername || suggestedUsername}</span></span></p>
            </div>
            <button onclick="vaSaveProspectUsername(${prospectId})" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Username</button>
            ${hasPreview ? `
            <div class="border-t border-white/10 pt-4">
                <p class="text-xs text-gray-500 mb-3">Template preview is ready. Send it to the prospect:</p>
                <button onclick="vaSendTemplateEmail(${prospectId})" class="w-full py-3 rounded-xl bg-green-500/20 hover:bg-green-500/30 text-green-400 text-sm font-bold transition-colors"><i class="fas fa-paper-plane mr-2"></i>Send Template Email</button>
            </div>
            ` : `
            <div class="border-t border-white/10 pt-4">
                <p class="text-xs text-gray-500 mb-2"><i class="fas fa-info-circle mr-1"></i>No template preview created yet.</p>
                <button onclick="vaCloseModal('va-set-username-modal'); vaOpenCreateUserTemplateModal()" class="w-full py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-gray-300 text-sm font-medium transition-colors"><i class="fas fa-plus mr-2"></i>Create Template Preview</button>
            </div>
            `}
        </div>`;

        document.getElementById('va-username-input')?.addEventListener('input', (e) => {
            const preview = document.getElementById('va-username-preview');
            if (preview) preview.textContent = e.target.value || suggestedUsername;
        });
    };

    window.vaSaveProspectUsername = async function(prospectId) {
        const username = document.getElementById('va-username-input')?.value?.trim();
        if (!username) { alert('Please enter a username'); return; }
        if (!/^[a-z0-9_]+$/.test(username)) { alert('Username must be lowercase letters, numbers, and underscores only'); return; }

        const result = await api('update_prospect', { id: prospectId, username });
        if (result.success) {
            alert('Username saved!');
            vaCloseModal('va-set-username-modal');
            vaLoadProspects();
        } else {
            alert(result.message || 'Failed to save username');
        }
    };

    window.vaSendTemplateEmail = async function(prospectId) {
        if (!confirm('Send the template preview email to this prospect?')) return;
        
        const btn = document.querySelector('[onclick*="vaSendTemplateEmail"]');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...'; }
        
        const result = await api('send_template_email', { 
            prospect_id: prospectId, 
            sender_type: 'va',
            sender_user_id: D.user?.id || 0
        });
        
        if (result.success) {
            alert('Email sent successfully!');
            vaCloseModal('va-set-username-modal');
        } else {
            alert(result.message || 'Failed to send email');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Send Template Email'; }
        }
    };

    // -- View Prospect Sites (opens home.php in new tab) --
    window.vaViewProspectSites = async function(prospectId, username) {
        // Generate a short-lived preview token so the sales portal grants access
        const result = await api('generate_preview_token', { username });
        if (!result.success || !result.token) {
            vaToast(result.message || 'Could not generate preview link', 'error');
            return;
        }
        window.open(`https://sales.kfdigitals.com/pages/${encodeURIComponent(username)}?pt=${encodeURIComponent(result.token)}`, '_blank');
    };

    // -- Start Sell Funnel --
    window.vaStartSellFunnel = async function(prospectId, businessName) {
        vaOpenModal('va-create-tpl-modal');
        const body = document.getElementById('va-create-tpl-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';
        _vaAiGeneratedContent = {};
        _vaServiceCount = 0;
        _vaTestimonialCount = 0;
        _vaCustomPageCount = 0;

        // Fetch lead details and templates in parallel
        const [leadResult, templatesResult] = await Promise.all([
            api('get_lead', { id: prospectId }, 'GET'),
            api('get_templates', {}, 'GET')
        ]);

        if (!leadResult.success || !leadResult.lead) {
            body.innerHTML = '<p class="text-red-400">Could not load lead details.</p>';
            return;
        }

        const lead = leadResult.lead;
        const allTemplates = templatesResult.success ? (templatesResult.templates || []) : [];

        // Deduplicate templates by name
        const seenNames = new Set();
        const templates = allTemplates.filter(t => {
            if (seenNames.has(t.name)) return false;
            seenNames.add(t.name);
            return true;
        });

        if (!templates.length) {
            body.innerHTML = '<p class="text-red-400">No templates available. Contact an admin to create templates first.</p>';
            return;
        }

        body.innerHTML = `
        <form id="va-create-tpl-form" class="space-y-4">
            <!-- Template Details Display (Read-only) -->
            <div class="p-4 rounded-xl bg-blue-500/5 border border-blue-500/10">
                <h4 class="text-sm font-semibold text-blue-400 mb-2"><i class="fas fa-palette mr-2"></i>Template Details</h4>
                <div class="text-sm text-gray-300">${lead.template_details ? esc(lead.template_details) : '<span class="text-gray-500 italic">No template details specified</span>'}</div>
            </div>

            <!-- Basic Selection -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Prospect</label>
                    <input type="hidden" name="user_id" value="prospect_${prospectId}">
                    <input type="text" value="${esc(businessName)}" disabled class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-400">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Base Template *</label>
                    <select id="va-tpl-select" name="template_id" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500" required>
                        <option value="">— Choose a template —</option>
                        ${templates.map(t => `<option value="${t.id}">${esc(t.name)}</option>`).join('')}
                    </select>
                </div>
            </div>

            <!-- AI Page Builder -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h4>
                        <p class="text-xs text-gray-400 mt-1">Describe the business and AI will pre-fill all fields.</p>
                    </div>
                    <button type="button" onclick="vaOpenAiAssistant()" class="px-4 py-2 rounded-xl bg-purple-500 hover:bg-purple-600 text-white text-sm font-bold transition-colors">
                        <i class="fas fa-magic mr-1"></i>Make it for me
                    </button>
                </div>
            </div>

            <!-- ChatGPT Prompt Tool -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-cyan-500/10 to-green-500/10 border border-cyan-500/20">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-robot text-cyan-400"></i> ChatGPT Prompt Tool</h4>
                        <p class="text-xs text-gray-400 mt-1">Generate a prompt for ChatGPT, then paste the response to auto-fill fields</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="vaGenerateChatGPTPrompt('va-create-tpl-form')" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                            <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                        </button>
                        <button type="button" onclick="vaTogglePasteArea('-create')" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                            <i class="fas fa-paste mr-1"></i> Paste Response
                        </button>
                    </div>
                </div>
                <div id="va-gpt-prompt-area-create" class="hidden mt-3">
                    <textarea id="va-gpt-prompt-output-create" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                    <button type="button" onclick="vaCopyPromptToClipboard('va-gpt-prompt-output-create')" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                </div>
                <div id="va-gpt-paste-area-create" class="hidden mt-3">
                    <textarea id="va-gpt-paste-input-create" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                    <button type="button" onclick="vaApplyGPTResponse('va-create-tpl-form', 'va-gpt-paste-input-create')" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                    <span id="va-gpt-apply-status-create" class="text-xs text-gray-500 ml-2"></span>
                </div>
            </div>

            <!-- Meta & Branding Section -->
            ${vaPbSection('Business Info & Branding', 'tag', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Business Name *</label>
                        <input type="text" name="meta.business_name" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Smith & Associates Law" value="${esc(lead.business_name || '')}" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Title</label>
                        <input type="text" name="meta.page_title" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Professional Legal Services">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Primary Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="branding.primary_color" value="#1e3a8a" class="w-10 h-10 rounded-lg border-0 cursor-pointer">
                            <input type="text" value="#1e3a8a" class="flex-1 px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Secondary Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="branding.secondary_color" value="#3730a3" class="w-10 h-10 rounded-lg border-0 cursor-pointer">
                            <input type="text" value="#3730a3" class="flex-1 px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Accent Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="branding.accent_color" value="#b8860b" class="w-10 h-10 rounded-lg border-0 cursor-pointer">
                            <input type="text" value="#b8860b" class="flex-1 px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white font-mono">
                        </div>
                    </div>
                </div>
            `, true)}

            <!-- Hero Section -->
            ${vaPbSection('Hero Section', 'star', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Tagline</label>
                        <input type="text" name="hero.tagline" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Trusted Legal Experts">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Headline *</label>
                        <input type="text" name="hero.headline" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Expert Legal Representation You Can Trust">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Subheadline</label>
                    <textarea name="hero.subheadline" rows="2" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Delivering exceptional services with integrity and personalized attention..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">CTA Button Text</label>
                        <input type="text" name="hero.cta_primary.text" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Schedule Consultation">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Contact Email</label>
                        <input type="email" name="hero.email" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="contact@example.com" value="${esc(lead.email || '')}">
                    </div>
                </div>
            `)}

            <!-- Services/Pages Section -->
            ${vaPbSection('Services & Pages', 'briefcase', `
                <p class="text-xs text-gray-400 mb-3">Add services that will appear on the homepage and as separate pages.</p>
                <div id="va-services-list" class="space-y-3"></div>
                <button type="button" onclick="vaAddServicePage()" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Service Page
                </button>
            `, true)}

            <!-- About Section -->
            ${vaPbSection('About Section', 'user', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Name</label>
                        <input type="text" name="about.name" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="John Smith">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Title</label>
                        <input type="text" name="about.title" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Senior Partner">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Short Bio (homepage)</label>
                    <textarea name="about.bio" rows="2" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Brief introduction for homepage..."></textarea>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Full Bio (About page)</label>
                    <textarea name="about.bio_full" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Detailed biography for the About page..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Image URL (Google, Facebook, etc.)</label>
                        <input type="url" name="about.image_url" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="https://... (any external image URL)">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Badges (comma-separated)</label>
                        <input type="text" name="about.badges" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Bar Certified, 20+ Years, Award-Winning">
                    </div>
                </div>
            `)}

            <!-- Custom Pages Section (Full Site Only) -->
            ${vaPbSection('Custom Pages', 'file-alt', `
                <p class="text-xs text-gray-400 mb-3">Add up to 5 custom pages to your site (e.g., Privacy Policy, Terms of Service).</p>
                <div id="va-custom-pages-list" class="space-y-3"></div>
                <button type="button" onclick="vaAddCustomPage()" id="va-add-custom-page-btn" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Custom Page
                </button>
                <p class="text-xs text-gray-500 mt-2"><span id="va-custom-pages-count">0</span>/5 custom pages</p>
            `, false, true)}

            <!-- Testimonials Section (Full Site Only) -->
            ${vaPbSection('Testimonials', 'quote-right', `
                <div id="va-testimonials-list" class="space-y-3"></div>
                <button type="button" onclick="vaAddTestimonial()" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Testimonial
                </button>
            `, false, true)}

            <!-- Stats Section (Full Site Only) -->
            ${vaPbSection('Statistics', 'chart-bar', `
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Years Experience</label>
                        <input type="number" name="stats.years_experience" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="20">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Cases/Projects</label>
                        <input type="number" name="stats.cases_won" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Success Rate %</label>
                        <input type="number" name="stats.success_rate" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="98">
                    </div>
                </div>
            `, false, true)}

            <!-- Contact Section -->
            ${vaPbSection('Contact Information', 'phone-alt', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Phone</label>
                        <input type="tel" name="contact.phone" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="(555) 123-4567" value="${esc(lead.phone || '')}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Email</label>
                        <input type="email" name="contact.email" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="contact@example.com" value="${esc(lead.email || '')}">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Address</label>
                        <input type="text" name="contact.address.line1" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="123 Main St, City, ST 12345">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Hours</label>
                        <input type="text" name="contact.hours" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Mon-Fri: 9AM-6PM">
                    </div>
                </div>
            `)}

            <!-- Footer Section -->
            ${vaPbSection('Footer & CTA', 'flag-checkered', `
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Footer Message</label>
                    <textarea name="footer.message" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Footer tagline or message..."></textarea>
                </div>
            `)}

            <!-- Page Structure (Full Site Only) -->
            ${vaPbSection('Page Structure', 'sitemap', `
                <p class="text-xs text-gray-400 mb-3">Choose which sections appear on homepage vs as separate pages.</p>
                <div class="grid grid-cols-3 gap-3">
                    <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-sm font-medium text-white mb-2">About</div>
                        <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                            <input type="checkbox" name="page_structure.about.show_on_homepage" checked class="w-3.5 h-3.5 rounded">
                            <span>Show on homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-gray-400">
                            <input type="checkbox" name="page_structure.about.show_as_page" class="w-3.5 h-3.5 rounded">
                            <span>Separate page</span>
                        </label>
                    </div>
                    <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-sm font-medium text-white mb-2">Testimonials</div>
                        <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                            <input type="checkbox" name="page_structure.testimonials.show_on_homepage" checked class="w-3.5 h-3.5 rounded">
                            <span>Show on homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-gray-400">
                            <input type="checkbox" name="page_structure.testimonials.show_as_page" class="w-3.5 h-3.5 rounded">
                            <span>Separate page</span>
                        </label>
                    </div>
                    <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-sm font-medium text-white mb-2">Contact</div>
                        <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                            <input type="checkbox" name="page_structure.contact.show_on_homepage" checked class="w-3.5 h-3.5 rounded">
                            <span>Show on homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-gray-400">
                            <input type="checkbox" name="page_structure.contact.show_as_page" class="w-3.5 h-3.5 rounded">
                            <span>Separate page</span>
                        </label>
                    </div>
                </div>
            `, false, true)}

            <!-- Navigation Settings (Full Site Only) -->
            ${vaPbSection('Navigation Settings', 'compass', `
                <p class="text-xs text-gray-400 mb-3">Choose which navigation item gets a dropdown menu.</p>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Dropdown Menu Location</label>
                    <select name="navigation.dropdown_section" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                        <option value="services">Services (default)</option>
                        <option value="about">About</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Service pages and custom pages will appear under this dropdown.</p>
                </div>
            `, false, true)}

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-play mr-2"></i>Create Template & Start Funnel</button>
                <button type="button" onclick="vaCloseModal('va-create-tpl-modal')" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
            </div>
        </form>`;

        // Initialize with one service page and testimonial
        vaAddServicePage();
        vaAddTestimonial();

        // Sync color pickers with text inputs
        body.querySelectorAll('input[type="color"]').forEach(cp => {
            cp.addEventListener('input', () => {
                const hexInput = cp.nextElementSibling;
                if (hexInput && hexInput.type === 'text') hexInput.value = cp.value;
            });
        });

        // Handle form submission - create template AND start funnel
        document.getElementById('va-create-tpl-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(e.target);
            const templateId = fd.get('template_id');
            if (!templateId) { alert('Please select a template'); return; }

            // Disable submit button
            const submitBtn = e.target.querySelector('button[type="submit"]');
            if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...'; }

            try {
                // Fetch base template content
                const tplResult = await api('get_template', { id: templateId }, 'GET');
                let baseContent = tplResult.success && tplResult.template ? (tplResult.template.base_content || {}) : {};
                if (typeof baseContent === 'string') baseContent = JSON.parse(baseContent);
                const templateType = (tplResult.success && tplResult.template?.template_type) || baseContent.template_type || 'landing-page';

                // Collect form data
                const formData = vaCollectFormData(e.target);

                // Process services
                if (formData.services?.items) {
                    formData.services.items = Object.values(formData.services.items).map(s => {
                        if (typeof s.features === 'string') s.features = s.features.split(',').map(f => f.trim()).filter(Boolean);
                        if (s.page_content?.services && typeof s.page_content.services === 'string') s.page_content.services = s.page_content.services.split(',').map(f => f.trim()).filter(Boolean);
                        if (!s.slug && s.title) s.slug = s.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                        return s;
                    });
                }
                if (formData.testimonials?.items) formData.testimonials.items = Object.values(formData.testimonials.items);
                if (formData.custom_pages) formData.custom_pages = Object.values(formData.custom_pages).map(p => { if (!p.slug && p.title) p.slug = p.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); return p; });
                if (formData.about?.badges && typeof formData.about.badges === 'string') formData.about.badges = formData.about.badges.split(',').map(b => b.trim()).filter(Boolean);
                if (formData.featured_categories) formData.featured_categories = Object.values(formData.featured_categories).map(cat => { if (cat.page_content?.services && typeof cat.page_content.services === 'string') cat.page_content.services = cat.page_content.services.split(',').map(f => f.trim()).filter(Boolean); return cat; });
                if (formData.featured_products) formData.featured_products = Object.values(formData.featured_products);
                if (formData.trust_badges) formData.trust_badges = Object.values(formData.trust_badges);

                // Merge into base content
                baseContent = vaDeepMerge(baseContent, formData);
                if (Object.keys(_vaAiGeneratedContent).length > 0) baseContent = vaDeepMerge(baseContent, _vaAiGeneratedContent);
                const contentJson = JSON.stringify(baseContent);

                // Save prospect preview (creates the template)
                const saveResult = await api('save_prospect_preview', {
                    prospect_id: prospectId,
                    template_id: templateId,
                    preview_content: contentJson,
                    template_type: templateType
                });

                if (!saveResult.success) {
                    alert(saveResult.message || 'Failed to create template');
                    return;
                }

                // Start the sales funnel
                const funnelResult = await api('start_sales_funnel', { lead_id: prospectId });
                if (!funnelResult.success) {
                    alert('Template created but failed to start funnel: ' + (funnelResult.message || ''));
                    return;
                }

                // Success - close modal and open funnel
                _vaAiGeneratedContent = {};
                vaCloseModal('va-create-tpl-modal');
                vaContinueFunnel(prospectId);
            } catch (err) {
                console.error('Start funnel error:', err);
                alert('An error occurred. Please try again.');
            } finally {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = '<i class="fas fa-play mr-2"></i>Create Template & Start Funnel'; }
            }
        });
    };

    // -- Create User Template Modal --
    window.vaOpenCreateUserTemplateModal = async function() {
        vaOpenModal('va-create-tpl-modal');
        const body = document.getElementById('va-create-tpl-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';
        _vaAiGeneratedContent = {};
        _vaServiceCount = 0;
        _vaTestimonialCount = 0;
        _vaCustomPageCount = 0;

        // Fetch prospects (leads assigned to VA) and templates in parallel
        const [prospectsResult, templatesResult] = await Promise.all([
            api('get_prospects', { assigned_va: D.user.id }, 'GET'),
            api('get_templates', {}, 'GET')
        ]);

        const prospects = prospectsResult.success ? (prospectsResult.prospects || []) : [];
        const allTemplates = templatesResult.success ? (templatesResult.templates || []) : [];
        
        // Deduplicate templates by name - show only one entry per unique name
        // This handles cases where same template exists as both landing-page and full-site
        const seenNames = new Set();
        const templates = allTemplates.filter(t => {
            if (seenNames.has(t.name)) return false;
            seenNames.add(t.name);
            return true;
        });

        if (!templates.length) {
            body.innerHTML = '<p class="text-red-400">No templates available. Contact an admin to create templates first.</p>';
            return;
        }

        body.innerHTML = `
        <form id="va-create-tpl-form" class="space-y-4">
            <!-- Basic Selection -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Select Prospect *</label>
                    <select name="user_id" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500" required>
                        <option value="">— Choose a prospect —</option>
                        ${prospects.map(p => `<option value="prospect_${p.id}">${esc(p.business_name)} ${p.username ? '(@' + esc(p.username) + ')' : ''}</option>`).join('')}
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Base Template *</label>
                    <select id="va-tpl-select" name="template_id" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500" required>
                        <option value="">— Choose a template —</option>
                        ${templates.map(t => `<option value="${t.id}">${esc(t.name)}</option>`).join('')}
                    </select>
                </div>
            </div>

            <!-- AI Page Builder -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h4>
                        <p class="text-xs text-gray-400 mt-1">Describe the business and AI will pre-fill all fields.</p>
                    </div>
                    <button type="button" onclick="vaOpenAiAssistant()" class="px-4 py-2 rounded-xl bg-purple-500 hover:bg-purple-600 text-white text-sm font-bold transition-colors">
                        <i class="fas fa-magic mr-1"></i>Make it for me
                    </button>
                </div>
            </div>

            <!-- ChatGPT Prompt Tool -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-cyan-500/10 to-green-500/10 border border-cyan-500/20">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-robot text-cyan-400"></i> ChatGPT Prompt Tool</h4>
                        <p class="text-xs text-gray-400 mt-1">Generate a prompt for ChatGPT, then paste the response to auto-fill fields</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="vaGenerateChatGPTPrompt('va-create-tpl-form')" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                            <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                        </button>
                        <button type="button" onclick="vaTogglePasteArea('-create')" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                            <i class="fas fa-paste mr-1"></i> Paste Response
                        </button>
                    </div>
                </div>
                <div id="va-gpt-prompt-area-create" class="hidden mt-3">
                    <textarea id="va-gpt-prompt-output-create" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                    <button type="button" onclick="vaCopyPromptToClipboard('va-gpt-prompt-output-create')" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                </div>
                <div id="va-gpt-paste-area-create" class="hidden mt-3">
                    <textarea id="va-gpt-paste-input-create" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                    <button type="button" onclick="vaApplyGPTResponse('va-create-tpl-form', 'va-gpt-paste-input-create')" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                    <span id="va-gpt-apply-status-create" class="text-xs text-gray-500 ml-2"></span>
                </div>
            </div>

            <!-- Meta & Branding Section -->
            ${vaPbSection('Business Info & Branding', 'tag', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Business Name *</label>
                        <input type="text" name="meta.business_name" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Smith & Associates Law" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Title</label>
                        <input type="text" name="meta.page_title" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Professional Legal Services">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Primary Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="branding.primary_color" value="#1e3a8a" class="w-10 h-10 rounded-lg border-0 cursor-pointer">
                            <input type="text" value="#1e3a8a" class="flex-1 px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Secondary Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="branding.secondary_color" value="#3730a3" class="w-10 h-10 rounded-lg border-0 cursor-pointer">
                            <input type="text" value="#3730a3" class="flex-1 px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Accent Color</label>
                        <div class="flex gap-2">
                            <input type="color" name="branding.accent_color" value="#b8860b" class="w-10 h-10 rounded-lg border-0 cursor-pointer">
                            <input type="text" value="#b8860b" class="flex-1 px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white font-mono">
                        </div>
                    </div>
                </div>
            `, true)}

            <!-- Hero Section -->
            ${vaPbSection('Hero Section', 'star', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Tagline</label>
                        <input type="text" name="hero.tagline" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Trusted Legal Experts">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Headline *</label>
                        <input type="text" name="hero.headline" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Expert Legal Representation You Can Trust">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Subheadline</label>
                    <textarea name="hero.subheadline" rows="2" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Delivering exceptional services with integrity and personalized attention..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">CTA Button Text</label>
                        <input type="text" name="hero.cta_primary.text" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Schedule Consultation">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Contact Email</label>
                        <input type="email" name="hero.email" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="contact@example.com">
                    </div>
                </div>
            `)}

            <!-- Services/Pages Section -->
            ${vaPbSection('Services & Pages', 'briefcase', `
                <p class="text-xs text-gray-400 mb-3">Add services that will appear on the homepage and as separate pages.</p>
                <div id="va-services-list" class="space-y-3"></div>
                <button type="button" onclick="vaAddServicePage()" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Service Page
                </button>
            `, true)}

            <!-- About Section -->
            ${vaPbSection('About Section', 'user', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Name</label>
                        <input type="text" name="about.name" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="John Smith">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Title</label>
                        <input type="text" name="about.title" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Senior Partner">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Short Bio (homepage)</label>
                    <textarea name="about.bio" rows="2" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Brief introduction for homepage..."></textarea>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Full Bio (About page)</label>
                    <textarea name="about.bio_full" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Detailed biography for the About page..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Image URL (Google, Facebook, etc.)</label>
                        <input type="url" name="about.image_url" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="https://... (any external image URL)">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Badges (comma-separated)</label>
                        <input type="text" name="about.badges" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Bar Certified, 20+ Years, Award-Winning">
                    </div>
                </div>
            `)}

            <!-- Custom Pages Section (Full Site Only) -->
            ${vaPbSection('Custom Pages', 'file-alt', `
                <p class="text-xs text-gray-400 mb-3">Add up to 5 custom pages to your site (e.g., Privacy Policy, Terms of Service).</p>
                <div id="va-custom-pages-list" class="space-y-3"></div>
                <button type="button" onclick="vaAddCustomPage()" id="va-add-custom-page-btn" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Custom Page
                </button>
                <p class="text-xs text-gray-500 mt-2"><span id="va-custom-pages-count">0</span>/5 custom pages</p>
            `, false, true)}

            <!-- Testimonials Section (Full Site Only) -->
            ${vaPbSection('Testimonials', 'quote-right', `
                <div id="va-testimonials-list" class="space-y-3"></div>
                <button type="button" onclick="vaAddTestimonial()" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Testimonial
                </button>
            `, false, true)}

            <!-- Stats Section (Full Site Only) -->
            ${vaPbSection('Statistics', 'chart-bar', `
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Years Experience</label>
                        <input type="number" name="stats.years_experience" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="20">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Cases/Projects</label>
                        <input type="number" name="stats.cases_won" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Success Rate %</label>
                        <input type="number" name="stats.success_rate" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="98">
                    </div>
                </div>
            `, false, true)}

            <!-- Contact Section -->
            ${vaPbSection('Contact Information', 'phone-alt', `
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Phone</label>
                        <input type="tel" name="contact.phone" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="(555) 123-4567">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Email</label>
                        <input type="email" name="contact.email" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="contact@example.com">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Address</label>
                        <input type="text" name="contact.address.line1" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="123 Main St, City, ST 12345">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Hours</label>
                        <input type="text" name="contact.hours" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Mon-Fri: 9AM-6PM">
                    </div>
                </div>
            `)}

            <!-- Footer Section -->
            ${vaPbSection('Footer & CTA', 'flag-checkered', `
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Footer Message</label>
                    <textarea name="footer.message" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Footer tagline or message..."></textarea>
                </div>
            `)}

            <!-- Page Structure (Full Site Only) -->
            ${vaPbSection('Page Structure', 'sitemap', `
                <p class="text-xs text-gray-400 mb-3">Choose which sections appear on homepage vs as separate pages.</p>
                <div class="grid grid-cols-3 gap-3">
                    <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-sm font-medium text-white mb-2">About</div>
                        <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                            <input type="checkbox" name="page_structure.about.show_on_homepage" checked class="w-3.5 h-3.5 rounded">
                            <span>Show on homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-gray-400">
                            <input type="checkbox" name="page_structure.about.show_as_page" class="w-3.5 h-3.5 rounded">
                            <span>Separate page</span>
                        </label>
                    </div>
                    <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-sm font-medium text-white mb-2">Testimonials</div>
                        <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                            <input type="checkbox" name="page_structure.testimonials.show_on_homepage" checked class="w-3.5 h-3.5 rounded">
                            <span>Show on homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-gray-400">
                            <input type="checkbox" name="page_structure.testimonials.show_as_page" class="w-3.5 h-3.5 rounded">
                            <span>Separate page</span>
                        </label>
                    </div>
                    <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                        <div class="text-sm font-medium text-white mb-2">Contact</div>
                        <label class="flex items-center gap-2 text-xs text-gray-400 mb-1">
                            <input type="checkbox" name="page_structure.contact.show_on_homepage" checked class="w-3.5 h-3.5 rounded">
                            <span>Show on homepage</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-gray-400">
                            <input type="checkbox" name="page_structure.contact.show_as_page" class="w-3.5 h-3.5 rounded">
                            <span>Separate page</span>
                        </label>
                    </div>
                </div>
            `, false, true)}

            <!-- Navigation Settings (Full Site Only) -->
            ${vaPbSection('Navigation Settings', 'compass', `
                <p class="text-xs text-gray-400 mb-3">Choose which navigation item gets a dropdown menu.</p>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Dropdown Menu Location</label>
                    <select name="navigation.dropdown_section" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                        <option value="services">Services (default)</option>
                        <option value="about">About</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Service pages and custom pages will appear under this dropdown.</p>
                </div>
            `, false, true)}

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-plus mr-2"></i>Create Template</button>
                <button type="button" onclick="vaCloseModal('va-create-tpl-modal')" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
            </div>
        </form>`;

        // Initialize with one service page
        vaAddServicePage();
        vaAddTestimonial();

        // Sync color pickers with text inputs
        body.querySelectorAll('input[type="color"]').forEach(cp => {
            cp.addEventListener('input', () => {
                const hexInput = cp.nextElementSibling;
                if (hexInput && hexInput.type === 'text') hexInput.value = cp.value;
            });
        });

        // Handle form submission
        document.getElementById('va-create-tpl-form')?.addEventListener('submit', vaHandleCreateUserTemplate);
    };

    // Service page counter for unique IDs
    let _vaServiceCount = 0;
    let _vaTestimonialCount = 0;

    // Add a new service page form
    window.vaAddServicePage = function() {
        const list = document.getElementById('va-services-list');
        if (!list) return;
        
        const idx = _vaServiceCount++;
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-white/5 border border-white/10 relative';
        div.id = `va-service-${idx}`;
        div.innerHTML = `
            <button type="button" onclick="vaRemoveServicePage(${idx})" class="absolute top-2 right-2 w-6 h-6 rounded-full bg-red-500/20 hover:bg-red-500/30 text-red-400 text-xs transition-colors">
                <i class="fas fa-times"></i>
            </button>
            <div class="grid grid-cols-3 gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Service Title *</label>
                    <input type="text" name="services.items.${idx}.title" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Criminal Defense">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Icon (FontAwesome)</label>
                    <input type="text" name="services.items.${idx}.icon" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="fas fa-gavel" value="fas fa-briefcase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">URL Slug</label>
                    <input type="text" name="services.items.${idx}.slug" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="criminal-defense">
                </div>
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-400 mb-1">Short Description (homepage)</label>
                <input type="text" name="services.items.${idx}.description" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Aggressive defense representation for criminal charges.">
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-400 mb-1"></label>
                <input type="text" name="services.items.${idx}.features" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="DUI/DWI Defense, Felony & Misdemeanor, Appeals">
            </div>
            <div class="p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                <div class="text-xs font-medium text-blue-400 mb-2"><i class="fas fa-file-alt mr-1"></i>Service Page Content</div>
                <div class="mb-2">
                    <label class="block text-xs font-medium text-gray-400 mb-1">Page Hero Image URL</label>
                    <input type="url" name="services.items.${idx}.page_content.image_url" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="https://images.unsplash.com/... or Google/Facebook image URL">
                </div>
                <div class="grid grid-cols-2 gap-3 mb-2">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Hero Text</label>
                        <input type="text" name="services.items.${idx}.page_content.hero_text" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Experienced Criminal Defense">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Services (comma-sep)</label>
                        <input type="text" name="services.items.${idx}.page_content.services" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="DUI Defense, Drug Crimes, Assault">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Page Detail Text</label>
                    <textarea name="services.items.${idx}.page_content.detail" rows="2" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Detailed description for the service page..."></textarea>
                </div>
            </div>
        `;
        list.appendChild(div);
    };

    window.vaRemoveServicePage = function(idx) {
        const el = document.getElementById(`va-service-${idx}`);
        if (el) el.remove();
    };

    // Add a new testimonial form
    window.vaAddTestimonial = function() {
        const list = document.getElementById('va-testimonials-list');
        if (!list) return;
        
        const idx = _vaTestimonialCount++;
        const div = document.createElement('div');
        div.className = 'p-3 rounded-lg bg-white/5 border border-white/10 relative';
        div.id = `va-testimonial-${idx}`;
        div.innerHTML = `
            <button type="button" onclick="vaRemoveTestimonial(${idx})" class="absolute top-2 right-2 w-5 h-5 rounded-full bg-red-500/20 hover:bg-red-500/30 text-red-400 text-[10px] transition-colors">
                <i class="fas fa-times"></i>
            </button>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Name</label>
                    <input type="text" name="testimonials.items.${idx}.name" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="John Doe">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Type/Title</label>
                    <input type="text" name="testimonials.items.${idx}.type" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Business Client">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Rating</label>
                    <select name="testimonials.items.${idx}.rating" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500">
                        <option value="5">5 Stars</option>
                        <option value="4">4 Stars</option>
                        <option value="3">3 Stars</option>
                    </select>
                </div>
            </div>
            <div class="mt-2">
                <label class="block text-xs font-medium text-gray-400 mb-1">Testimonial Text</label>
                <textarea name="testimonials.items.${idx}.text" rows="2" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Great service! Highly recommend..."></textarea>
            </div>
        `;
        list.appendChild(div);
    };

    window.vaRemoveTestimonial = function(idx) {
        const el = document.getElementById(`va-testimonial-${idx}`);
        if (el) el.remove();
    };

    // Custom page counter for unique IDs
    let _vaCustomPageCount = 0;
    const VA_MAX_CUSTOM_PAGES = 5;

    // Update custom page count display and button state
    function vaUpdateCustomPageCount() {
        const list = document.getElementById('va-custom-pages-list');
        const countEl = document.getElementById('va-custom-pages-count');
        const btn = document.getElementById('va-add-custom-page-btn');
        if (!list) return;
        
        const count = list.querySelectorAll('.va-custom-page-item').length;
        if (countEl) countEl.textContent = count;
        if (btn) {
            if (count >= VA_MAX_CUSTOM_PAGES) {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                btn.disabled = false;
                btn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
    }

    // Add a new custom page form
    window.vaAddCustomPage = function() {
        const list = document.getElementById('va-custom-pages-list');
        if (!list) return;
        
        // Check max limit
        const currentCount = list.querySelectorAll('.va-custom-page-item').length;
        if (currentCount >= VA_MAX_CUSTOM_PAGES) {
            alert('Maximum of 5 custom pages allowed.');
            return;
        }
        
        const idx = _vaCustomPageCount++;
        const div = document.createElement('div');
        div.className = 'va-custom-page-item p-4 rounded-xl bg-white/5 border border-white/10 relative';
        div.id = `va-custom-page-${idx}`;
        div.innerHTML = `
            <button type="button" onclick="vaRemoveCustomPage(${idx})" class="absolute top-2 right-2 w-6 h-6 rounded-full bg-red-500/20 hover:bg-red-500/30 text-red-400 text-xs transition-colors">
                <i class="fas fa-times"></i>
            </button>
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Page Title *</label>
                    <input type="text" name="custom_pages.${idx}.title" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Privacy Policy">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">URL Slug</label>
                    <input type="text" name="custom_pages.${idx}.slug" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="privacy-policy">
                </div>
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-400 mb-1">Navigation Placement</label>
                <select name="custom_pages.${idx}.nav_placement" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500">
                    <option value="dropdown">Under Dropdown Menu</option>
                    <option value="footer">Footer Only</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-400 mb-2">Page Layout</label>
                <div class="grid grid-cols-4 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="custom_pages.${idx}.layout" value="text-columns" class="sr-only peer" checked>
                        <div class="p-2 rounded-lg border border-white/10 peer-checked:border-purple-500 peer-checked:bg-purple-500/10 transition-colors">
                            <div class="h-12 flex gap-1 mb-1">
                                <div class="flex-1 bg-gray-600 rounded"></div>
                                <div class="flex-1 bg-gray-600 rounded"></div>
                            </div>
                            <span class="text-xs text-gray-400 block text-center">Columns</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="custom_pages.${idx}.layout" value="text-rows" class="sr-only peer">
                        <div class="p-2 rounded-lg border border-white/10 peer-checked:border-purple-500 peer-checked:bg-purple-500/10 transition-colors">
                            <div class="h-12 flex flex-col gap-1 mb-1">
                                <div class="flex-1 bg-gray-600 rounded"></div>
                                <div class="flex-1 bg-gray-600 rounded"></div>
                                <div class="flex-1 bg-gray-600 rounded"></div>
                            </div>
                            <span class="text-xs text-gray-400 block text-center">Rows</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="custom_pages.${idx}.layout" value="bullet-points" class="sr-only peer">
                        <div class="p-2 rounded-lg border border-white/10 peer-checked:border-purple-500 peer-checked:bg-purple-500/10 transition-colors">
                            <div class="h-12 flex flex-col gap-1 mb-1 px-1">
                                <div class="flex items-center gap-1"><div class="w-1.5 h-1.5 bg-purple-400 rounded-full"></div><div class="flex-1 bg-gray-600 rounded h-2"></div></div>
                                <div class="flex items-center gap-1"><div class="w-1.5 h-1.5 bg-purple-400 rounded-full"></div><div class="flex-1 bg-gray-600 rounded h-2"></div></div>
                                <div class="flex items-center gap-1"><div class="w-1.5 h-1.5 bg-purple-400 rounded-full"></div><div class="flex-1 bg-gray-600 rounded h-2"></div></div>
                            </div>
                            <span class="text-xs text-gray-400 block text-center">Bullets</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="custom_pages.${idx}.layout" value="text-photo" class="sr-only peer">
                        <div class="p-2 rounded-lg border border-white/10 peer-checked:border-purple-500 peer-checked:bg-purple-500/10 transition-colors">
                            <div class="h-12 flex gap-1 mb-1">
                                <div class="flex-1 bg-gray-600 rounded"></div>
                                <div class="w-8 bg-purple-500/30 rounded flex items-center justify-center"><i class="fas fa-image text-purple-400 text-xs"></i></div>
                            </div>
                            <span class="text-xs text-gray-400 block text-center">+ Photo</span>
                        </div>
                    </label>
                </div>
            </div>
            <div class="mb-3 layout-photo-field hidden">
                <label class="block text-xs font-medium text-gray-400 mb-1">Page Image URL</label>
                <input type="url" name="custom_pages.${idx}.image_url" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="https://... (Google, Facebook, or any image URL)">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Page Content</label>
                <textarea name="custom_pages.${idx}.content" rows="4" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Enter the page content here..."></textarea>
            </div>
        `;
        list.appendChild(div);
        
        // Show/hide image field based on layout selection
        div.querySelectorAll('input[name="custom_pages.' + idx + '.layout"]').forEach(radio => {
            radio.addEventListener('change', () => {
                const photoField = div.querySelector('.layout-photo-field');
                if (photoField) {
                    photoField.classList.toggle('hidden', radio.value !== 'text-photo');
                }
            });
        });
        
        vaUpdateCustomPageCount();
    };

    window.vaRemoveCustomPage = function(idx) {
        const el = document.getElementById(`va-custom-page-${idx}`);
        if (el) el.remove();
        vaUpdateCustomPageCount();
    };

    async function vaHandleCreateUserTemplate(e) {
        e.preventDefault();
        const fd = new FormData(e.target);
        let userId = fd.get('user_id');
        const templateId = fd.get('template_id');

        if (!userId || !templateId) { alert('Please select a prospect and template'); return; }

        // Fetch the base template content
        const tplResult = await api('get_template', { id: templateId }, 'GET');
        let baseContent = tplResult.success && tplResult.template ? (tplResult.template.base_content || {}) : {};
        if (typeof baseContent === 'string') baseContent = JSON.parse(baseContent);
        const templateType = (tplResult.success && tplResult.template?.template_type) || baseContent.template_type || 'landing-page';

        // Collect form data from extended fields
        const formData = vaCollectFormData(e.target);
        
        // Process services array - convert comma-separated features to arrays
        if (formData.services?.items) {
            formData.services.items = Object.values(formData.services.items).map(s => {
                if (typeof s.features === 'string') {
                    s.features = s.features.split(',').map(f => f.trim()).filter(Boolean);
                }
                if (s.page_content?.services && typeof s.page_content.services === 'string') {
                    s.page_content.services = s.page_content.services.split(',').map(f => f.trim()).filter(Boolean);
                }
                // Auto-generate slug if not provided
                if (!s.slug && s.title) {
                    s.slug = s.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                }
                return s;
            });
        }

        // Process testimonials array
        if (formData.testimonials?.items) {
            formData.testimonials.items = Object.values(formData.testimonials.items);
        }

        // Process custom pages array
        if (formData.custom_pages) {
            formData.custom_pages = Object.values(formData.custom_pages).map(p => {
                // Auto-generate slug if not provided
                if (!p.slug && p.title) {
                    p.slug = p.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                }
                return p;
            });
        }

        // Process badges
        if (formData.about?.badges && typeof formData.about.badges === 'string') {
            formData.about.badges = formData.about.badges.split(',').map(b => b.trim()).filter(Boolean);
        }

        // Process ecommerce-specific arrays
        if (formData.featured_categories) {
            formData.featured_categories = Object.values(formData.featured_categories).map(cat => {
                if (cat.page_content?.services && typeof cat.page_content.services === 'string') {
                    cat.page_content.services = cat.page_content.services.split(',').map(f => f.trim()).filter(Boolean);
                }
                return cat;
            });
        }
        if (formData.featured_products) {
            formData.featured_products = Object.values(formData.featured_products);
        }
        if (formData.trust_badges) {
            formData.trust_badges = Object.values(formData.trust_badges);
        }
        
        // Merge form data into base content
        baseContent = vaDeepMerge(baseContent, formData);

        // Merge AI-generated content if available
        if (Object.keys(_vaAiGeneratedContent).length > 0) {
            baseContent = vaDeepMerge(baseContent, _vaAiGeneratedContent);
        }
        const contentJson = JSON.stringify(baseContent);

        // Prospects start with 'prospect_'
        if (typeof userId === 'string' && userId.startsWith('prospect_')) {
            const prospectId = parseInt(userId.replace('prospect_', ''));

            const result = await api('save_prospect_preview', {
                prospect_id: prospectId,
                template_id: templateId,
                preview_content: contentJson,
                template_type: templateType
            });

            if (result.success) {
                alert('Prospect preview created!');
                vaCloseModal('va-create-tpl-modal');
                e.target.reset();
                _vaAiGeneratedContent = {};
                location.hash = '#prospects';
            } else {
                alert(result.message || 'Failed to create prospect preview');
            }
        } else {
            // Regular user - save to user_templates
            const result = await api('save_user_template', {
                user_id: userId,
                template_id: templateId,
                slug: slug,
                content: contentJson,
                template_type: templateType
            });

            if (result.success) {
                alert('User template created!');
                vaCloseModal('va-create-tpl-modal');
                e.target.reset();
                _vaAiGeneratedContent = {};
                location.hash = '#prospects';
            } else {
                alert(result.message || 'Failed to create user template');
            }
        }
    }

    // -- AI Assistant for VA --
    window.vaOpenAiAssistant = function() {
        let modal = document.getElementById('va-ai-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'va-ai-modal';
            modal.className = 'fixed inset-0 z-[60] hidden';
            modal.innerHTML = `
                <div class="modal-overlay absolute inset-0" onclick="document.getElementById('va-ai-modal').classList.add('hidden')"></div>
                <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                    <div class="p-4 border-b border-white/10 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h3>
                        <button onclick="document.getElementById('va-ai-modal').classList.add('hidden')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="va-ai-chat-container" class="flex-1 overflow-y-auto p-4 space-y-4"></div>
                    <div class="p-4 border-t border-white/10">
                        <div class="flex gap-2">
                            <textarea id="va-ai-input" rows="2" placeholder="Describe the business... e.g. 'Criminal defense attorney in Atlanta with 15 years experience'" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                            <button id="va-ai-send-btn" class="px-4 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-brand-500 text-white font-medium hover:opacity-90 transition-opacity"><i class="fas fa-paper-plane"></i></button>
                        </div>
                        <div class="flex items-center justify-between mt-3">
                            <p class="text-xs text-gray-500">Tell me about the business and I'll help fill in the template fields automatically.</p>
                            <button type="button" onclick="vaApplyAIContent()" class="px-4 py-2 rounded-xl gradient-accent text-white text-sm font-bold hover:opacity-90 transition-opacity shrink-0 ml-3">
                                <i class="fas fa-check mr-1.5"></i>Apply &amp; Continue
                            </button>
                        </div>
                        <button type="button" onclick="vaResetAiChat()" class="text-xs text-gray-500 hover:text-gray-300 underline mt-1 block">Start Over</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        modal.classList.remove('hidden');
        const chatContainer = document.getElementById('va-ai-chat-container');

        if (window.MakeItForMe) {
            const createForm = document.getElementById('va-create-tpl-form');
            if (!window._vaAiInstance) {
                chatContainer.innerHTML = '';
                window._vaAiInstance = new window.MakeItForMe({
                    form: createForm,
                    chatContainer: chatContainer,
                    inputField: document.getElementById('va-ai-input'),
                    sendButton: document.getElementById('va-ai-send-btn')
                });
            } else {
                window._vaAiInstance.targetForm = createForm;
                window._vaAiInstance.chatContainer = chatContainer;
                window._vaAiInstance.inputField = document.getElementById('va-ai-input');
                window._vaAiInstance.sendButton = document.getElementById('va-ai-send-btn');
                window._vaAiInstance._rebindListeners();
            }
            chatContainer.scrollTop = chatContainer.scrollHeight;
        } else {
            chatContainer.innerHTML = '<div class="text-center text-gray-500 py-8"><i class="fas fa-robot text-2xl mb-2 block opacity-40"></i><p>AI assistant not available. Please fill in the form manually.</p></div>';
        }
    };

    window.vaResetAiChat = function() {
        if (!confirm('Start over and clear this AI chat and extracted data?')) return;
        window.vaAiInstance = null;
        window._vaAiInstance = null;
        document.getElementById('va-ai-modal')?.classList.add('hidden');
        if (window.KFDigitals?.Toast) {
            window.KFDigitals.Toast.success('Chat cleared. Open "Make It For Me" to start fresh.');
        }
    };

    // -- Apply AI Content to VA Create Form --
    window.vaApplyAIContent = function() {
        const instance = window._vaAiInstance;
        if (!instance) {
            alert('No AI content generated yet. Describe the business first.');
            return;
        }

        const raw = instance.getData();
        const unpacked = instance.unpackArrayFields(raw);
        const all = { ...raw, ...unpacked };

        // Check if we have anything to apply
        const fieldKeys = Object.keys(all).filter(k => !k.startsWith('_'));
        if (fieldKeys.length === 0) {
            alert('No content generated yet. Describe the business first.');
            return;
        }

        // Ensure enough service slots exist on the create form
        if (raw._services?.length) {
            const needed = raw._services.length;
            const existing = document.querySelectorAll('#va-services-list > div').length;
            for (let i = existing; i < needed; i++) {
                vaAddServicePage();
            }
        }

        // Ensure enough testimonial slots exist on the create form
        if (raw._testimonials?.length) {
            const needed = raw._testimonials.length;
            const existing = document.querySelectorAll('#va-testimonials-list > div').length;
            for (let i = existing; i < needed; i++) {
                vaAddTestimonial();
            }
        }

        const form = document.getElementById('va-create-tpl-form');

        // Populate each field
        for (const [key, value] of Object.entries(all)) {
            if (key.startsWith('_') || (!value && value !== 0)) continue;

            // Find input by name on the create form, then fallback to document-wide
            let input = null;
            if (form) input = form.querySelector(`[name="${key}"]`);
            if (!input && form) input = form.querySelector(`[data-path="${key}"]`);
            if (!input) input = document.querySelector(`[name="${key}"]`);
            if (!input) input = document.querySelector(`[data-path="${key}"]`);
            if (!input) continue;

            if (input.type === 'checkbox') {
                input.checked = !!value;
            } else if (input.type === 'color') {
                input.value = value;
                const hexInput = input.nextElementSibling;
                if (hexInput && hexInput.tagName === 'INPUT' && hexInput.type === 'text') hexInput.value = value;
            } else {
                input.value = value;
            }

            // Flash animation
            const parent = input.closest('div') || input;
            parent.classList.add('field-filling');
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            setTimeout(() => parent.classList.remove('field-filling'), 600);
        }

        // Close the AI modal
        const modal = document.getElementById('va-ai-modal');
        if (modal) modal.classList.add('hidden');

        // Show success feedback
        if (window.KFDigitals?.Toast) {
            window.KFDigitals.Toast.success('AI content applied to form!');
        } else {
            alert('AI content applied to form!');
        }
    };

    // -- Edit Prospect Preview (VA version) --
    window.vaEditProspectPreview = async function(prospectId) {
        vaOpenModal('va-edit-preview-modal');
        const body = document.getElementById('va-edit-preview-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading prospect preview...</div>';

        const result = await api('get_prospect_preview', { prospect_id: prospectId }, 'GET');
        if (!result.success || !result.preview) {
            body.innerHTML = '<p class="text-red-400">Could not load prospect preview. Create a template first.</p>';
            return;
        }

        const pp = result.preview;
        const tc = typeof pp.preview_content === 'string' ? JSON.parse(pp.preview_content || '{}') : (pp.preview_content || {});

        // Fetch the base template schema
        const tplResult = pp.template_id ? await api('get_template', { id: pp.template_id }, 'GET') : { success: false };
        const baseContent = (tplResult.success && tplResult.template?.base_content)
            ? (typeof tplResult.template.base_content === 'string' ? JSON.parse(tplResult.template.base_content) : tplResult.template.base_content)
            : tc;

        document.getElementById('va-edit-preview-title').innerHTML = `<i class="fas fa-eye mr-2 text-purple-400"></i>Edit Preview: ${esc(pp.business_name || pp.template_name || 'Prospect')}`;

        // Pre-compute dynamic form with error handling so tools above always render
        let formFieldsHtml;
        try { formFieldsHtml = vaBuildDynamicForm(baseContent, tc); }
        catch(e) { console.error('vaBuildDynamicForm error:', e); formFieldsHtml = `<p class="text-red-400 text-sm p-4"><i class="fas fa-exclamation-triangle mr-2"></i>Error loading form fields: ${esc(e.message)}</p>`; }

        body.innerHTML = `
        <div class="space-y-3">
            <!-- Prospect Info Banner -->
            <div class="p-4 rounded-xl bg-purple-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-user-tag mr-2 text-purple-400"></i>Prospect Preview</h4>
                        <p class="text-xs text-gray-400 mt-1">${esc(pp.business_name || 'Unnamed')} ${pp.username ? '(@' + esc(pp.username) + ')' : ''}</p>
                    </div>
                    ${pp.username ? `<a href="https://sales.kfdigitals.com/pages/home.php?prospect_username=${esc(pp.username)}" target="_blank" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-medium transition-colors"><i class="fas fa-external-link-alt mr-1"></i>View Preview</a>` : ''}
                </div>
            </div>

            <!-- Make It For Me Button -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h4>
                        <p class="text-xs text-gray-400 mt-1">Let AI fill in template content automatically.</p>
                    </div>
                    <button type="button" onclick="vaOpenMakeItForMe(${pp.prospect_id || prospectId}, ${pp.template_id})" class="px-4 py-2 rounded-xl bg-purple-500 hover:bg-purple-600 text-white text-sm font-bold transition-colors">
                        <i class="fas fa-magic mr-1"></i>Make it for me
                    </button>
                </div>
            </div>

            <form id="va-edit-prospect-form" class="space-y-3">
                <input type="hidden" name="prospect_id" value="${prospectId}">
                <input type="hidden" name="template_id" value="${pp.template_id}">

                
                <!-- ChatGPT Prompt Tool -->
                <div class="p-4 rounded-xl bg-gradient-to-r from-cyan-500/10 to-green-500/10 border border-cyan-500/20">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-robot text-cyan-400"></i> ChatGPT Prompt Tool</h4>
                            <p class="text-xs text-gray-400 mt-1">Generate a prompt for ChatGPT, then paste the response to auto-fill fields</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="vaGenerateChatGPTPrompt('va-edit-prospect-form')" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                                <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                            </button>
                            <button type="button" onclick="vaTogglePasteArea('-edit-preview')" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                                <i class="fas fa-paste mr-1"></i> Paste Response
                            </button>
                        </div>
                    </div>
                    <div id="va-gpt-prompt-area-edit-preview" class="hidden mt-3">
                        <textarea id="va-gpt-prompt-output-edit-preview" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                        <button type="button" onclick="vaCopyPromptToClipboard('va-gpt-prompt-output-edit-preview')" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                    </div>
                    <div id="va-gpt-paste-area-edit-preview" class="hidden mt-3">
                        <textarea id="va-gpt-paste-input-edit-preview" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                        <button type="button" onclick="vaApplyGPTResponse('va-edit-prospect-form', 'va-gpt-paste-input-edit-preview')" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                        <span id="va-gpt-apply-status-edit-preview" class="text-xs text-gray-500 ml-2"></span>
                    </div>
                </div>

                ${formFieldsHtml}

                <!-- Color Scheme Presets -->
                ${vaPbSection('Design Presets', 'paint-brush', `
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-2">Color Scheme Preset</label>
                        <div class="grid grid-cols-3 gap-2">
                            ${[
                                {name:'Professional Blue', val:'professional_blue', colors:['#1e40af','#3b82f6','#60a5fa']},
                                {name:'Elegant Dark', val:'elegant_dark', colors:['#1f2937','#4b5563','#9ca3af']},
                                {name:'Modern Purple', val:'modern_purple', colors:['#6d28d9','#8b5cf6','#a78bfa']},
                                {name:'Forest Green', val:'forest_green', colors:['#065f46','#10b981','#34d399']},
                                {name:'Warm Red', val:'warm_red', colors:['#991b1b','#ef4444','#fca5a5']},
                                {name:'Gold & Black', val:'gold_black', colors:['#1a1a1a','#d4a017','#f5d060']}
                            ].map(p => `
                                <button type="button" onclick="vaApplyColorPreset('${p.val}')" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors text-left">
                                    <div class="flex gap-1 mb-1">${p.colors.map(c => `<span class="w-4 h-4 rounded-full" style="background:${c}"></span>`).join('')}</div>
                                    <span class="text-[10px] text-gray-400">${p.name}</span>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                `)}

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Preview</button>
                    <button type="button" onclick="vaCloseModal('va-edit-preview-modal')" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
                </div>
            </form>
        </div>`;

        // Sync color pickers
        body.querySelectorAll('input[type="color"]').forEach(cp => {
            cp.addEventListener('input', () => {
                const hexInput = cp.nextElementSibling;
                if (hexInput) hexInput.value = cp.value;
            });
        });

        document.getElementById('va-edit-prospect-form')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const data = vaCollectFormData(body);
            const r = await api('save_prospect_preview', {
                prospect_id: prospectId,
                template_id: pp.template_id,
                preview_content: JSON.stringify(data)
            });
            if (r.success) { alert('Prospect preview saved!'); vaCloseModal('va-edit-preview-modal'); vaLoadProspects(); }
            else alert(r.message || 'Failed to save');
        });
    };

    // ==========================================
    // VA DYNAMIC FORM BUILDER (mirrors admin.js)
    // ==========================================
    const VA_SECTION_ICONS = {
        meta: 'tag', branding: 'palette', hero: 'star', services: 'briefcase',
        about: 'user', testimonials: 'quote-right', stats: 'chart-bar',
        contact: 'phone-alt', faq: 'question-circle', social_links: 'share-alt',
        footer: 'flag-checkered', design: 'paint-brush'
    };
    const VA_SECTION_LABELS = {
        meta: 'Branding & Meta', branding: 'Colors', hero: 'Hero Section', services: 'Services',
        about: 'About', testimonials: 'Testimonials', stats: 'Statistics',
        contact: 'Contact', faq: 'FAQ', social_links: 'Social Links',
        footer: 'Footer & CTA', design: 'Design'
    };

    function vaDetectFieldType(key, value) {
        const k = key.toLowerCase();
        if (k.includes('color')) return 'color';
        if (k.includes('email')) return 'email';
        if (k.includes('phone') || k.includes('tel')) return 'tel';
        if (k.includes('url') || k.includes('image') || k.includes('logo') || k.includes('website')) return 'url';
        if (k.includes('bio') || k.includes('description') || k.includes('detail') || k.includes('text') || k.includes('css') || k.includes('subheading') || k.includes('subheadline')) return 'textarea';
        if (typeof value === 'boolean' || k.includes('show_')) return 'checkbox';
        if (typeof value === 'number' || k.includes('rating') || k.includes('years') || k.includes('cases')) return 'number';
        return 'text';
    }

    function vaHumanize(key) {
        return key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function vaBuildDynamicForm(baseContent, currentContent) {
        const g = (path) => {
            const val = vaGetNestedVal(currentContent || {}, path);
            if (Array.isArray(val)) return JSON.stringify(val);
            if (typeof val === 'object' && val !== null) return JSON.stringify(val);
            return val || '';
        };

        const DEFAULT_BASE_SCHEMA = {
            meta:     { business_name: '', page_title: '', tagline: '', logo_url: '', phone: '', email: '', website: '' },
            branding: { primary_color: '#1e3a8a', secondary_color: '#3730a3', accent_color: '#b8860b' },
            hero:     { tagline: '', headline: '', subheadline: '', cta_primary: { text: '', url: '' }, email: '' },
            services: { items: [{ title: '', description: '' }, { title: '', description: '' }, { title: '', description: '' }] },
            about:    { name: '', title: '', bio: '', image_url: '' },
            contact:  { phone: '', email: '', address: '', hours: '' }
        };
        const effectiveBase = Object.assign({}, DEFAULT_BASE_SCHEMA, baseContent);

        let html = '';
        const topKeys = Object.keys(effectiveBase);
        let isFirst = true;
        
        // Define section order for consistent layout
        const SECTION_ORDER = ['meta', 'branding', 'hero', 'services', 'about', 'contact', 'testimonials', 'stats', 'faq', 'social_links', 'footer'];
        
        // Sort keys by defined order, unknown keys go to end
        const sortedKeys = [...topKeys].sort((a, b) => {
            const aIdx = SECTION_ORDER.indexOf(a);
            const bIdx = SECTION_ORDER.indexOf(b);
            if (aIdx === -1 && bIdx === -1) return 0;
            if (aIdx === -1) return 1;
            if (bIdx === -1) return -1;
            return aIdx - bIdx;
        });

        for (const sectionKey of sortedKeys) {
            const sectionVal = effectiveBase[sectionKey];
            if (sectionVal === null || sectionVal === undefined) continue;
            if (sectionKey === 'template_type' || sectionKey === 'user' || sectionKey === 'is_prospect') continue;

            const icon = VA_SECTION_ICONS[sectionKey] || 'cog';
            const label = VA_SECTION_LABELS[sectionKey] || vaHumanize(sectionKey);

            if (typeof sectionVal !== 'object') {
                html += vaPbField(label, sectionKey, g(sectionKey), vaDetectFieldType(sectionKey, sectionVal));
                continue;
            }

            if (Array.isArray(sectionVal)) {
                html += vaPbSection(label, icon, vaBuildArrayFields(sectionKey, sectionVal, currentContent), isFirst);
                isFirst = false;
                continue;
            }

            let sectionHtml = '';
            const subKeys = Object.keys(sectionVal);
            const colorKeys = subKeys.filter(k => vaDetectFieldType(k, sectionVal[k]) === 'color');
            const nonColorKeys = subKeys.filter(k => vaDetectFieldType(k, sectionVal[k]) !== 'color');

            if (colorKeys.length > 0) {
                sectionHtml += `<div class="grid grid-cols-${Math.min(colorKeys.length, 3)} gap-3">`;
                for (const k of colorKeys) {
                    sectionHtml += vaPbField(vaHumanize(k), `${sectionKey}.${k}`, g(`${sectionKey}.${k}`), 'color');
                }
                sectionHtml += '</div>';
            }

            let gridFields = [];
            for (const k of nonColorKeys) {
                const val = sectionVal[k];
                const path = `${sectionKey}.${k}`;

                if (typeof val === 'object' && val !== null && !Array.isArray(val)) {
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    const subObjKeys = Object.keys(val);
                    sectionHtml += `<div class="grid grid-cols-${Math.min(subObjKeys.length, 2)} gap-3">`;
                    for (const sk of subObjKeys) {
                        sectionHtml += vaPbField(vaHumanize(sk), `${path}.${sk}`, g(`${path}.${sk}`), vaDetectFieldType(sk, val[sk]));
                    }
                    sectionHtml += '</div>';
                    continue;
                }

                if (Array.isArray(val)) {
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    sectionHtml += vaBuildArrayFields(`${sectionKey}.${k}`, val, currentContent);
                    continue;
                }

                const ftype = vaDetectFieldType(k, val);
                if (ftype === 'textarea') {
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    sectionHtml += vaPbField(vaHumanize(k), path, g(path), 'textarea');
                } else {
                    gridFields.push(vaPbField(vaHumanize(k), path, g(path), ftype));
                }
            }
            if (gridFields.length) {
                sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
            }

            // Inject extra fields for specific sections
            if (sectionKey === 'about' && !subKeys.includes('bio_full')) {
                sectionHtml += `<div><label class="block text-xs font-medium text-gray-400 mb-1">Bio Full <span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded ml-1">Full Site Only</span></label><textarea data-path="about.bio_full" rows="4" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Extended biography shown on the full site About page...">${esc(g('about.bio_full'))}</textarea></div>`;
            }
            if (sectionKey === 'contact' && !subKeys.includes('hours')) {
                sectionHtml += vaPbField('Business Hours', 'contact.hours', g('contact.hours'), 'text');
            }

            html += vaPbSection(label, icon, sectionHtml, isFirst);
            isFirst = false;
        }

        // Always add Full Site Only sections if they don't exist
        // Testimonials section if not already in template
        if (!sortedKeys.includes('testimonials')) {
            html += vaPbSection('Testimonials', 'quote-right', `
                <p class="text-xs text-gray-400 mb-3">Add client testimonials to build trust.</p>
                <div class="space-y-3">
                    ${[1,2,3].map(i => `
                        <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                            <span class="text-xs font-medium text-gray-500 block mb-2">Testimonial ${i}</span>
                            <div class="grid grid-cols-2 gap-3 mb-2">
                                <div><label class="block text-xs font-medium text-gray-400 mb-1">Name</label><input type="text" data-path="testimonials.items.${i-1}.name" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white" placeholder="Client Name"></div>
                                <div><label class="block text-xs font-medium text-gray-400 mb-1">Rating</label><input type="number" data-path="testimonials.items.${i-1}.rating" min="1" max="5" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white" placeholder="5"></div>
                            </div>
                            <div><label class="block text-xs font-medium text-gray-400 mb-1">Testimonial</label><textarea data-path="testimonials.items.${i-1}.text" rows="2" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white resize-none" placeholder="What the client said..."></textarea></div>
                        </div>
                    `).join('')}
                </div>
            `, false, true);
        }
        
        // Footer section if not already in template
        if (!sortedKeys.includes('footer')) {
            html += vaPbSection('Footer & CTA', 'flag-checkered', `
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Footer Message</label><textarea data-path="footer.message" rows="3" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Footer tagline or message...">${esc(g('footer.message'))}</textarea></div>
            `);
        }
        
        // Stats section if not already in template
        if (!sortedKeys.includes('stats')) {
            html += vaPbSection('Statistics', 'chart-bar', `
                <p class="text-xs text-gray-400 mb-3">Showcase impressive numbers and achievements.</p>
                <div class="grid grid-cols-2 gap-3">
                    ${[
                        {label: 'Stat 1 Number', path: 'stats.items.0.number', placeholder: '500+'},
                        {label: 'Stat 1 Label', path: 'stats.items.0.label', placeholder: 'Cases Won'},
                        {label: 'Stat 2 Number', path: 'stats.items.1.number', placeholder: '25+'},
                        {label: 'Stat 2 Label', path: 'stats.items.1.label', placeholder: 'Years Experience'},
                        {label: 'Stat 3 Number', path: 'stats.items.2.number', placeholder: '98%'},
                        {label: 'Stat 3 Label', path: 'stats.items.2.label', placeholder: 'Success Rate'},
                        {label: 'Stat 4 Number', path: 'stats.items.3.number', placeholder: '1000+'},
                        {label: 'Stat 4 Label', path: 'stats.items.3.label', placeholder: 'Happy Clients'}
                    ].map(f => `<div><label class="block text-xs font-medium text-gray-400 mb-1">${f.label}</label><input type="text" data-path="${f.path}" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white" placeholder="${f.placeholder}"></div>`).join('')}
                </div>
            `, false, true);
        }
        
        // Page Structure section (always show with badge)
        const pageStructure = currentContent?.page_structure || {};
        const buildToggle = (section, label) => {
            const showHome = pageStructure[section]?.show_on_homepage !== false;
            const showPage = pageStructure[section]?.show_as_page === true;
            return `
            <div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                <span class="text-xs font-medium text-white block mb-2">${label}</span>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" data-path="page_structure.${section}.show_on_homepage" class="pf rounded" ${showHome ? 'checked' : ''} value="true">
                        <span>Show on Homepage</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" data-path="page_structure.${section}.show_as_page" class="pf rounded" ${showPage ? 'checked' : ''} value="true">
                        <span>Show as Separate Page</span>
                    </label>
                </div>
            </div>`;
        };
        
        html += vaPbSection('Page Structure', 'sitemap', `
            <p class="text-xs text-gray-400 mb-3">Control which sections appear on the homepage vs as separate pages in the navigation.</p>
            ${buildToggle('about', 'About Section')}
            ${buildToggle('testimonials', 'Testimonials Section')}
            ${buildToggle('contact', 'Contact Section')}
        `, false, true);
        
        // Navigation Settings section (always show with badge)
        const navDropdown = currentContent?.navigation?.dropdown_section || 'services';
        html += vaPbSection('Navigation Settings', 'compass', `
            <p class="text-xs text-gray-400 mb-3">Choose which navigation item gets a dropdown menu.</p>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Dropdown Menu Location</label>
                <select data-path="navigation.dropdown_section" class="pf w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                    <option value="services" ${navDropdown === 'services' ? 'selected' : ''}>Services (default)</option>
                    <option value="about" ${navDropdown === 'about' ? 'selected' : ''}>About</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">Service pages and custom pages will appear under this dropdown.</p>
            </div>
        `, false, true);
        
        // Custom Pages section (always show with badge)
        html += vaPbSection('Custom Pages', 'file-alt', `
            <p class="text-xs text-gray-400 mb-3">Add up to 5 custom pages to your site (e.g., Privacy Policy, Terms of Service).</p>
            <div id="va-custom-pages-list" class="space-y-3"></div>
            <button type="button" onclick="vaAddCustomPage()" id="va-add-custom-page-btn" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                <i class="fas fa-plus mr-2"></i>Add Custom Page
            </button>
            <p class="text-xs text-gray-500 mt-2"><span id="va-custom-pages-count">0</span>/5 custom pages</p>
        `, false, true);
        
        return html;
    }

    function vaBuildArrayFields(basePath, schemaArray, currentContent) {
        let html = '';
        const currentArray = vaGetNestedVal(currentContent || {}, basePath);
        const arr = Array.isArray(currentArray) && currentArray.length > 0 ? currentArray : schemaArray;
        const itemLabel = basePath.split('.').pop().replace(/s$/, '').replace(/_/g, ' ');

        if (arr.length > 0 && typeof arr[0] === 'string') {
            const val = Array.isArray(currentArray) ? currentArray.join(', ') : (Array.isArray(schemaArray) ? schemaArray.join(', ') : '');
            return vaPbField(vaHumanize(basePath.split('.').pop()) + ' (comma-separated)', basePath, val);
        }

        for (let i = 0; i < arr.length; i++) {
            const item = arr[i];
            if (typeof item !== 'object' || item === null) continue;

            html += `<div class="p-3 rounded-lg bg-white/[0.02] border border-white/5">
                <span class="text-xs font-medium text-gray-500 block mb-2">${vaHumanize(itemLabel)} ${i + 1}</span>`;

            const keys = Object.keys(item);
            let gridItems = [];

            for (const k of keys) {
                const val = item[k];
                const path = `${basePath}.${i}.${k}`;
                const currentVal = vaGetNestedVal(currentContent || {}, path) || val;

                // Handle page_content object for full-site service pages
                if (k === 'page_content' && typeof val === 'object' && val !== null && !Array.isArray(val)) {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    html += `<div class="mt-3 p-3 rounded-lg bg-purple-500/5 border border-purple-500/10">
                        <span class="text-xs font-medium text-purple-400 block mb-2"><i class="fas fa-file-alt mr-1"></i>Service Page Content</span>`;
                    
                    // Layout style selector
                    const currentLayout = vaGetNestedVal(currentContent || {}, `${path}.layout`) || 'centered';
                    html += `<div class="mb-3">
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Layout Style</label>
                        <select data-path="${path}.layout" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white">
                            <option value="centered" ${currentLayout === 'centered' ? 'selected' : ''}>Centered</option>
                            <option value="two-column" ${currentLayout === 'two-column' ? 'selected' : ''}>Two Column</option>
                            <option value="sidebar" ${currentLayout === 'sidebar' ? 'selected' : ''}>Sidebar</option>
                        </select>
                    </div>`;
                    
                    // Render page_content fields
                    for (const pck of Object.keys(val)) {
                        if (pck === 'layout') continue;
                        const pcVal = val[pck];
                        const pcPath = `${path}.${pck}`;
                        const pcCurrentVal = vaGetNestedVal(currentContent || {}, pcPath) || pcVal;
                        
                        if (Array.isArray(pcVal)) {
                            const arrVal = Array.isArray(pcCurrentVal) ? pcCurrentVal.join(', ') : pcVal.join(', ');
                            html += vaPbField(vaHumanize(pck) + ' (comma-separated)', pcPath, arrVal);
                        } else {
                            html += vaPbField(vaHumanize(pck), pcPath, pcCurrentVal || pcVal || '', vaDetectFieldType(pck, pcVal));
                        }
                    }
                    html += '</div>';
                    continue;
                }

                // Skip other nested objects (but not page_content which we handled above)
                if (typeof val === 'object' && val !== null && !Array.isArray(val)) continue;

                if (Array.isArray(val)) {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    const arrVal = Array.isArray(currentVal) ? currentVal.join(', ') : (Array.isArray(val) ? val.join(', ') : '');
                    html += vaPbField(vaHumanize(k) + ' (comma-separated)', path, arrVal);
                    continue;
                }

                const ftype = vaDetectFieldType(k, val);
                if (ftype === 'textarea') {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    html += vaPbField(vaHumanize(k), path, typeof currentVal === 'string' ? currentVal : (val || ''), 'textarea');
                } else {
                    gridItems.push(vaPbField(vaHumanize(k), path, typeof currentVal === 'string' ? currentVal : (val || ''), ftype));
                }
            }
            if (gridItems.length) {
                html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
            }
            
            // Always add page_content section for services.items (even if not in schema)
            if (basePath === 'services.items') {
                const pcPath = `${basePath}.${i}.page_content`;
                const currentLayout = vaGetNestedVal(currentContent || {}, `${pcPath}.layout`) || 'centered';
                const currentHeroText = vaGetNestedVal(currentContent || {}, `${pcPath}.hero_text`) || '';
                const currentDetail = vaGetNestedVal(currentContent || {}, `${pcPath}.detail`) || '';
                const currentServices = vaGetNestedVal(currentContent || {}, `${pcPath}.services`);
                const servicesVal = Array.isArray(currentServices) ? currentServices.join(', ') : (currentServices || '');
                
                html += `<div class="mt-3 p-3 rounded-lg bg-purple-500/5 border border-purple-500/10">
                    <span class="text-xs font-medium text-purple-400 block mb-2"><i class="fas fa-file-alt mr-1"></i>Service Page Content</span>
                    <div class="mb-3">
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Layout Style</label>
                        <select data-path="${pcPath}.layout" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                            <option value="centered" ${currentLayout === 'centered' ? 'selected' : ''}>Centered (Full Width)</option>
                            <option value="two-column" ${currentLayout === 'two-column' ? 'selected' : ''}>Two Column (Text + Image)</option>
                            <option value="sidebar" ${currentLayout === 'sidebar' ? 'selected' : ''}>Sidebar Layout</option>
                        </select>
                    </div>`;
                html += vaPbField('Hero Text', `${pcPath}.hero_text`, currentHeroText);
                html += vaPbField('Detail', `${pcPath}.detail`, currentDetail, 'textarea');
                html += vaPbField('Services (comma-separated)', `${pcPath}.services`, servicesVal);
                html += '</div>';
            }
            
            html += '</div>';
        }
        return html;
    }

    function vaCollectFormData(container) {
        const data = {};
        
        // Collect from .pf class elements (dynamic form builder)
        const pfFields = container.querySelectorAll('.pf');
        pfFields.forEach(f => {
            const path = f.dataset.path;
            if (!path || path.endsWith('-hex')) return;
            vaSetNestedVal(data, path, f.value);
        });
        
        // Collect from named inputs (extended form fields)
        const namedFields = container.querySelectorAll('input[name], textarea[name], select[name]');
        namedFields.forEach(f => {
            const name = f.name;
            if (!name || name === 'user_id' || name === 'template_id' || name === 'template_type') return;
            
            let value;
            if (f.type === 'checkbox') {
                value = f.checked;
            } else if (f.type === 'color') {
                value = f.value;
            } else {
                value = f.value;
            }
            
            // Only set if value is not empty
            if (value !== '' && value !== false) {
                vaSetNestedVal(data, name, value);
            }
        });
        
        return data;
    }

    function vaSetNestedVal(obj, path, value) {
        const parts = path.split('.');
        let current = obj;
        for (let i = 0; i < parts.length - 1; i++) {
            const part = parts[i];
            const nextPart = parts[i + 1];
            if (nextPart && nextPart.match(/^\d+$/)) {
                if (!current[part]) current[part] = [];
                current = current[part];
            } else if (part.match(/^\d+$/)) {
                const idx = parseInt(part);
                if (!current[idx]) current[idx] = {};
                current = current[idx];
            } else {
                if (!current[part]) current[part] = {};
                current = current[part];
            }
        }
        const lastPart = parts[parts.length - 1];
        // Convert comma-separated strings back to arrays for known array fields
        if (value && typeof value === 'string' && (lastPart === 'features' || lastPart === 'badges' || lastPart === 'services' || lastPart === 'featured_categories' || lastPart === 'featured_products' || lastPart === 'trust_badges' || lastPart === 'testimonials')) {
            if (value.includes(',')) {
                value = value.split(',').map(s => s.trim()).filter(Boolean);
            }
        }
        if (lastPart.match(/^\d+$/)) {
            current[parseInt(lastPart)] = value;
        } else {
            current[lastPart] = value;
        }
    }

    function vaDeepMerge(target, source) {
        const result = { ...target };
        for (const key in source) {
            if (source[key] && typeof source[key] === 'object' && !Array.isArray(source[key])) {
                result[key] = vaDeepMerge(result[key] || {}, source[key]);
            } else if (source[key] !== undefined && source[key] !== '') {
                result[key] = source[key];
            }
        }
        return result;
    }

    // -- Edit Prospect Page (Full Editor with Dynamic Form) --
    window.vaEditProspectPage = async function(prospectId, username) {
        vaOpenModal('va-edit-preview-modal');
        const body = document.getElementById('va-edit-preview-body');
        const title = document.getElementById('va-edit-preview-title');
        
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading prospect page...</div>';

        const result = await api('get_prospect_preview', { prospect_id: prospectId }, 'GET');
        if (!result.success || !result.preview) {
            body.innerHTML = '<p class="text-red-400">Could not load prospect preview. Create a template first.</p>';
            return;
        }

        const pp = result.preview;
        const tc = typeof pp.preview_content === 'string' ? JSON.parse(pp.preview_content || '{}') : (pp.preview_content || {});

        // Fetch the base template schema to drive form fields
        const tplResult = pp.template_id ? await api('get_template', { id: pp.template_id }, 'GET') : { success: false };
        const baseContent = (tplResult.success && tplResult.template?.base_content)
            ? (typeof tplResult.template.base_content === 'string' ? JSON.parse(tplResult.template.base_content) : tplResult.template.base_content)
            : tc;

        title.innerHTML = `<i class="fas fa-file-pen mr-2 text-cyan-400"></i>Edit Page: ${esc(pp.business_name || pp.template_name || 'Prospect')}`;

        body.innerHTML = `
        <div class="space-y-3">
            <!-- Prospect Info Banner -->
            <div class="p-4 rounded-xl bg-cyan-500/10 border border-cyan-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-user-tag mr-2 text-cyan-400"></i>Prospect Page Editor</h4>
                        <p class="text-xs text-gray-400 mt-1">${esc(pp.business_name || 'Unnamed')} ${pp.username ? '(@' + esc(pp.username) + ')' : ''}</p>
                    </div>
                    ${pp.username ? `<a href="https://sales.kfdigitals.com/${esc(pp.username)}" target="_blank" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-medium transition-colors"><i class="fas fa-external-link-alt mr-1"></i>View Live</a>` : ''}
                </div>
            </div>

            <!-- Make It For Me Button -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h4>
                        <p class="text-xs text-gray-400 mt-1">Let AI fill in template content automatically.</p>
                    </div>
                    <button type="button" onclick="vaOpenMakeItForMeForProspect()" class="px-4 py-2 rounded-xl bg-purple-500 hover:bg-purple-600 text-white text-sm font-bold transition-colors">
                        <i class="fas fa-magic mr-1"></i>Make it for me
                    </button>
                </div>
            </div>

            <!-- ChatGPT Prompt Generator -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-cyan-500/10 to-green-500/10 border border-cyan-500/20">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <h4 class="text-sm font-semibold text-white flex items-center gap-2"><i class="fas fa-robot text-cyan-400"></i> ChatGPT Prompt Tool</h4>
                        <p class="text-xs text-gray-400 mt-1">Generate a prompt for ChatGPT, then paste the response to auto-fill fields</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="vaGenerateChatGPTPrompt('va-edit-page-form')" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                            <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                        </button>
                        <button type="button" onclick="vaTogglePasteArea()" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                            <i class="fas fa-paste mr-1"></i> Paste Response
                        </button>
                    </div>
                </div>
                <div id="va-gpt-prompt-area-page" class="hidden mt-3">
                    <textarea id="va-gpt-prompt-output-page" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                    <button type="button" onclick="vaCopyPromptToClipboard('va-gpt-prompt-output-page')" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                </div>
                <div id="va-gpt-paste-area-page" class="hidden mt-3">
                    <textarea id="va-gpt-paste-input-page" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                    <button type="button" onclick="vaApplyGPTResponse('va-edit-page-form', 'va-gpt-paste-input-page')" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                    <span id="va-gpt-apply-status-page" class="text-xs text-gray-500 ml-2"></span>
                </div>
            </div>

            <form id="va-edit-page-form" class="space-y-3">
                <input type="hidden" name="prospect_id" value="${prospectId}">
                <input type="hidden" name="template_id" value="${pp.template_id}">

                ${vaBuildDynamicForm(baseContent, tc)}

                <!-- Color Scheme Presets -->
                ${vaPbSection('Design Presets', 'paint-brush', `
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-2">Color Scheme Preset</label>
                        <div class="grid grid-cols-3 gap-2">
                            ${[
                                {name:'Professional Blue', val:'professional_blue', colors:['#1e40af','#3b82f6','#60a5fa']},
                                {name:'Elegant Dark', val:'elegant_dark', colors:['#1f2937','#4b5563','#9ca3af']},
                                {name:'Modern Purple', val:'modern_purple', colors:['#6d28d9','#8b5cf6','#a78bfa']},
                                {name:'Forest Green', val:'forest_green', colors:['#065f46','#10b981','#34d399']},
                                {name:'Warm Red', val:'warm_red', colors:['#991b1b','#ef4444','#fca5a5']},
                                {name:'Gold & Black', val:'gold_black', colors:['#1a1a1a','#d4a017','#f5d060']}
                            ].map(p => `
                                <button type="button" onclick="vaApplyColorPreset('${p.val}')" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors text-left">
                                    <div class="flex gap-1 mb-1">${p.colors.map(c => `<span class="w-4 h-4 rounded-full" style="background:${c}"></span>`).join('')}</div>
                                    <span class="text-[10px] text-gray-400">${p.name}</span>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                `)}

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Changes</button>
                    <button type="button" onclick="vaCloseModal('va-edit-preview-modal')" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
                </div>
            </form>
        </div>`;

        // Sync color pickers with hex displays
        body.querySelectorAll('input[type="color"]').forEach(cp => {
            cp.addEventListener('input', () => {
                const hexInput = cp.nextElementSibling;
                if (hexInput) hexInput.value = cp.value;
            });
        });

        document.getElementById('va-edit-page-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = vaCollectFormData(body);
            const r = await api('update_prospect_preview', {
                prospect_id: prospectId,
                template_id: pp.template_id,
                content: JSON.stringify(data)
            });
            if (r.success) { 
                vaToast('Page saved successfully'); 
                vaCloseModal('va-edit-preview-modal'); 
                navigate(); // Refresh current page
            } else {
                vaToast(r.message || 'Failed to save', 'error');
            }
        });
    };

    // ==========================================
    // ADD LEAD (VA)
    // ==========================================
    window.vaOpenAddLeadModal = function() {
        const modal = document.getElementById('va-add-lead-modal');
        if (!modal) return;
        document.getElementById('va-add-lead-form')?.reset();
        modal.classList.remove('hidden');
    };

    window.vaSubmitAddLead = async function(e) {
        e.preventDefault();
        const form = document.getElementById('va-add-lead-form');
        const btn = form.querySelector('[type="submit"]');
        const origHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';

        const data = {
            business_name: form.querySelector('[name="business_name"]').value.trim(),
            phone:         form.querySelector('[name="phone"]').value.trim(),
            email:         form.querySelector('[name="email"]').value.trim(),
            website:       form.querySelector('[name="website"]').value.trim(),
            address:       form.querySelector('[name="address"]').value.trim(),
            industry:      form.querySelector('[name="industry"]').value,
            contact_priority: form.querySelector('[name="contact_priority"]').value,
            lead_status:   form.querySelector('[name="lead_status"]').value,
            notes:         form.querySelector('[name="notes"]').value.trim(),
            assigned_va:   D.user.id
        };

        const result = await api('create_lead', data);
        btn.disabled = false;
        btn.innerHTML = origHTML;

        if (result.success) {
            document.getElementById('va-add-lead-modal').classList.add('hidden');
            vaToast('Lead added successfully!');
            loadVALeads();
        } else {
            vaToast(result.message || 'Failed to add lead', 'error');
        }
    };

    // ==========================================
    // INIT
    // ==========================================
    console.log('VA Dashboard: Initializing, calling navigate()');
    navigate();
    console.log('VA Dashboard: Initialization complete');

    // -- Continue Funnel Modal --
    window.vaContinueFunnel = async function(prospectId) {
        vaOpenModal('va-funnel-modal');
        const body = document.getElementById('va-funnel-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading funnel...</div>';

        // Store prospectId on the modal for refresh
        document.getElementById('va-funnel-modal').dataset.prospectId = prospectId;

        const result = await api('get_sales_funnel', { lead_id: prospectId }, 'GET');
        if (!result.success || !result.funnel) {
            body.innerHTML = '<p class="text-red-400">Could not load funnel data.</p>';
            return;
        }

        const funnel = result.funnel;
        const actions = result.actions || [];
        const isPaused = funnel.paused_until && new Date(funnel.paused_until) > new Date();
        const pausedUntilStr = funnel.paused_until ? fmtDateTime(funnel.paused_until) : '';

        // Define funnel days
        const funnelDays = [
            { day: 0, title: 'Day 0 - VA Outreach', owner: 'VA', actions: ['sms', 'call', 'email'], description: 'Send SMS, Call, Email template' },
            { day: 1, title: 'Day 1 - ME Authority', owner: 'ME', actions: ['email', 'sms'], description: 'Email: "I made that site yesterday, want me to launch it this week?"' },
            { day: 2, title: 'Day 2 - VA Follow-up', owner: 'VA', actions: ['call', 'sms'], description: 'Call + SMS: "Should I keep this reserved or release it?"' },
            { day: 3, title: 'Day 3 - ME Scarcity', owner: 'ME', actions: ['call', 'email'], description: 'Call + Email: "About to release this to someone else in your area"' },
            { day: 4, title: 'Day 4 - VA Final Push', owner: 'VA', actions: ['email'], description: 'Email: "Last call, releasing today if I don\'t hear back"' },
            { day: 5, title: 'Day 5 - Recycle', owner: 'System', actions: [], description: 'Move to LONG TERM NURTURE' }
        ];

        body.innerHTML = `
        ${isPaused ? `
        <div class="mb-6 p-4 rounded-xl bg-amber-500/10 border border-amber-500/20">
            <div class="flex items-center gap-3">
                <i class="fas fa-pause-circle text-amber-400 text-lg"></i>
                <div>
                    <h4 class="text-sm font-semibold text-amber-400">Funnel Paused</h4>
                    <p class="text-xs text-gray-400">Lead requested follow-up on <strong class="text-amber-300">${pausedUntilStr}</strong>. Next funnel phase will resume after this date.</p>
                </div>
                <button onclick="vaResumeFunnel(${prospectId})" class="ml-auto px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium transition-colors shrink-0">
                    <i class="fas fa-play mr-1"></i>Resume Now
                </button>
            </div>
        </div>
        ` : ''}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Day Stepper -->
            <div class="lg:col-span-1">
                <h4 class="text-sm font-semibold text-gray-400 mb-4">Funnel Progress</h4>
                <div class="space-y-2">
                    ${funnelDays.map(day => {
                        const dayActions = actions.filter(a => a.day === day.day);
                        const isCompleted = dayActions.length > 0 && dayActions.every(a => a.completed_at);
                        const isCurrent = funnel.current_day === day.day && funnel.status === 'active';
                        const isLocked = day.day > funnel.current_day;
                        const isMeDay = day.owner === 'ME';
                        
                        return `
                        <div class="p-3 rounded-xl border ${
                            isCompleted ? 'bg-green-500/10 border-green-500/20' :
                            isCurrent && isPaused ? 'bg-amber-500/10 border-amber-500/20' :
                            isCurrent ? 'bg-blue-500/10 border-blue-500/20' :
                            isLocked ? 'bg-gray-500/5 border-gray-500/10' :
                            'bg-white/5 border-white/10'
                        }">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-2">
                                    ${isCompleted ? '<i class="fas fa-check-circle text-green-400"></i>' :
                                      isCurrent && isPaused ? '<i class="fas fa-pause-circle text-amber-400"></i>' :
                                      isCurrent ? '<i class="fas fa-play-circle text-blue-400"></i>' :
                                      isLocked ? '<i class="fas fa-lock text-gray-500"></i>' :
                                      '<i class="fas fa-circle text-gray-400"></i>'}
                                    <span class="text-sm font-medium ${isCurrent ? 'text-white' : 'text-gray-400'}">${day.title}</span>
                                </div>
                                ${isMeDay ? '<span class="px-2 py-0.5 rounded-full text-xs bg-yellow-500/20 text-yellow-400">ME</span>' :
                                  day.owner === 'VA' ? '<span class="px-2 py-0.5 rounded-full text-xs bg-purple-500/20 text-purple-400">VA</span>' :
                                  '<span class="px-2 py-0.5 rounded-full text-xs bg-gray-500/20 text-gray-400">System</span>'}
                            </div>
                            <p class="text-xs text-gray-500">${day.description}</p>
                            ${dayActions.length > 0 ? `
                                <div class="mt-2 flex gap-2">
                                    ${dayActions.map(action => `
                                        <span class="text-xs px-2 py-1 rounded ${
                                            action.completed_at ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/10 text-gray-400'
                                        }">
                                            ${action.action_type.toUpperCase()}
                                        </span>
                                    `).join('')}
                                </div>
                            ` : ''}
                        </div>`;
                    }).join('')}
                </div>
                ${funnel.status === 'nurture' ? `
                <div class="mt-4 p-3 rounded-xl bg-yellow-500/10 border border-yellow-500/20">
                    <div class="flex items-center gap-2 mb-2">
                        <i class="fas fa-inbox text-yellow-400"></i>
                        <span class="text-sm font-medium text-yellow-400">Long-Term Nurture</span>
                    </div>
                    <p class="text-xs text-gray-400">Follow up every 2-3 weeks with new templates or offers.</p>
                </div>
                ` : ''}
            </div>

            <!-- Current Day Actions -->
            <div class="lg:col-span-2">
                ${funnel.current_day === 0 ? `
                    <div class="mb-4 p-4 rounded-xl bg-gradient-to-r from-blue-500/10 to-purple-500/10 border border-blue-500/20">
                        <h4 class="text-sm font-semibold text-blue-400 mb-3"><i class="fas fa-rocket mr-2"></i>Day 0 Setup</h4>
                        <div class="grid grid-cols-2 gap-3">
                            <button onclick="vaSetProspectUsername(${prospectId}, '${esc(funnel.business_name || '').replace(/'/g, "\\'")}')" class="px-3 py-2.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-medium transition-colors">
                                <i class="fas fa-at mr-1"></i>Set Username
                            </button>
                            <button onclick="vaSendTemplateEmail(${prospectId})" class="px-3 py-2.5 rounded-lg bg-green-500/20 hover:bg-green-500/30 text-green-400 text-xs font-medium transition-colors">
                                <i class="fas fa-paper-plane mr-1"></i>Send Template Email
                            </button>
                        </div>
                    </div>
                ` : ''}
                ${funnel.status === 'active' ? `
                    <h4 class="text-sm font-semibold text-gray-400 mb-4">Current Actions - Day ${funnel.current_day} ${isPaused ? '<span class="text-amber-400">(Paused)</span>' : ''}</h4>
                    <div class="space-y-3">
                        ${actions.filter(a => a.day === funnel.current_day).map(action => {
                            const isCompleted = !!action.completed_at;
                            const isMeDay = [1, 3].includes(action.day);
                            const canComplete = !isCompleted && (!isMeDay || D.user.role === 'admin');
                            
                            return `
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full ${
                                            isCompleted ? 'bg-green-500/20' : 
                                            action.action_type === 'sms' ? 'bg-blue-500/20' :
                                            action.action_type === 'call' ? 'bg-purple-500/20' : 'bg-cyan-500/20'
                                        } flex items-center justify-center">
                                            <i class="fas ${
                                                isCompleted ? 'fa-check text-green-400' :
                                                action.action_type === 'sms' ? 'fa-sms text-blue-400' :
                                                action.action_type === 'call' ? 'fa-phone text-purple-400' : 'fa-envelope text-cyan-400'
                                            }"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-white">${action.action_type.toUpperCase()}</div>
                                            ${isCompleted ? `
                                                <div class="text-xs text-gray-400">Completed by ${action.completed_by_username || 'Unknown'} &bull; ${fmtDateTime(action.completed_at)}</div>
                                            ` : isMeDay && D.user.role === 'va' ? `
                                                <div class="text-xs text-yellow-400">Waiting for Admin</div>
                                            ` : ''}
                                        </div>
                                    </div>
                                    ${canComplete ? `
                                        <button onclick="vaShowCompleteForm(${action.id}, ${prospectId})" class="px-3 py-1.5 rounded-lg bg-brand-500 hover:bg-brand-600 text-white text-xs font-medium transition-colors">
                                            Mark Complete
                                        </button>
                                    ` : ''}
                                </div>
                                <!-- Inline complete form (hidden by default) -->
                                <div id="va-complete-form-${action.id}" class="hidden mt-3 p-3 rounded-lg bg-white/5 border border-white/10 space-y-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-400 mb-1">Notes (optional)</label>
                                        <input type="text" id="va-action-notes-${action.id}" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Any notes about this action...">
                                    </div>
                                    <div class="p-3 rounded-lg bg-amber-500/5 border border-amber-500/10">
                                        <label class="flex items-center gap-2 text-xs font-medium text-amber-400 mb-2 cursor-pointer">
                                            <input type="checkbox" id="va-action-followup-toggle-${action.id}" onchange="document.getElementById('va-action-followup-fields-${action.id}').classList.toggle('hidden', !this.checked)" class="w-3.5 h-3.5 rounded">
                                            <i class="fas fa-calendar-alt"></i> Lead requested a follow-up date
                                        </label>
                                        <div id="va-action-followup-fields-${action.id}" class="hidden grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs text-gray-400 mb-1">Date</label>
                                                <input type="date" id="va-action-followup-date-${action.id}" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-amber-500">
                                            </div>
                                            <div>
                                                <label class="block text-xs text-gray-400 mb-1">Time</label>
                                                <input type="time" id="va-action-followup-time-${action.id}" value="09:00" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-amber-500">
                                            </div>
                                            <p class="col-span-2 text-xs text-gray-500"><i class="fas fa-info-circle mr-1"></i>Funnel will pause until this date. A calendar event will be created.</p>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        <button onclick="vaCompleteFunnelAction(${action.id}, ${prospectId})" class="flex-1 py-2 rounded-lg bg-green-500 hover:bg-green-600 text-white text-xs font-bold transition-colors">
                                            <i class="fas fa-check mr-1"></i>Confirm Complete
                                        </button>
                                        <button onclick="document.getElementById('va-complete-form-${action.id}').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-white/5 hover:bg-white/10 text-gray-400 text-xs font-medium transition-colors">Cancel</button>
                                    </div>
                                </div>
                                ${isCompleted && action.notes ? `
                                    <div class="text-xs text-gray-400 mt-2 p-2 rounded bg-white/5">
                                        <strong>Notes:</strong> ${esc(action.notes)}
                                    </div>
                                ` : ''}
                            </div>`;
                        }).join('')}
                    </div>
                    
                    ${funnel.current_day === 0 && actions.filter(a => a.day === 0).every(a => a.completed_at) ? `
                    <div class="mt-4 p-4 rounded-xl bg-green-500/10 border border-green-500/20">
                        <h5 class="text-sm font-semibold text-green-400 mb-2">Day 0 Complete!</h5>
                        <p class="text-xs text-gray-400 mb-3">All actions completed. Send the template email to the prospect.</p>
                        <button onclick="vaSendTemplateEmail(${prospectId})" class="w-full py-2.5 rounded-lg bg-green-500 hover:bg-green-600 text-white text-sm font-bold transition-colors">
                            <i class="fas fa-paper-plane mr-2"></i>Send Template Email
                        </button>
                    </div>
                    ` : ''}
                ` : funnel.status === 'nurture' ? `
                    <div class="p-4 rounded-xl bg-yellow-500/10 border border-yellow-500/20">
                        <h4 class="text-sm font-semibold text-yellow-400 mb-2">Long-Term Nurture Mode</h4>
                        <p class="text-xs text-gray-400 mb-3">This prospect is in long-term nurture. Follow up every 2-3 weeks with new templates or limited offers.</p>
                        <div class="space-y-2">
                            <button onclick="vaSendNurtureEmail(${prospectId})" class="w-full py-2.5 rounded-lg bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-medium transition-colors">
                                <i class="fas fa-envelope mr-2"></i>Send Nurture Email
                            </button>
                            <button onclick="vaRestartFunnel(${prospectId})" class="w-full py-2.5 rounded-lg bg-purple-500 hover:bg-purple-600 text-white text-sm font-medium transition-colors">
                                <i class="fas fa-redo mr-2"></i>Restart Funnel
                            </button>
                        </div>
                    </div>
                ` : funnel.status === 'ended' ? `
                    <div class="p-4 rounded-xl bg-gray-500/10 border border-gray-500/20">
                        <h4 class="text-sm font-semibold text-gray-400 mb-2">Funnel Ended</h4>
                        <p class="text-xs text-gray-400">This sales funnel has been ended. The prospect status was set to "not interested".</p>
                    </div>
                ` : ''}
            </div>
        </div>`;
    };

    // -- Show Complete Form (inline) --
    window.vaShowCompleteForm = function(actionId, prospectId) {
        const form = document.getElementById(`va-complete-form-${actionId}`);
        if (form) form.classList.toggle('hidden');
    };

    // -- Complete Funnel Action (with follow-up support) --
    window.vaCompleteFunnelAction = async function(actionId, prospectId) {
        const notes = document.getElementById(`va-action-notes-${actionId}`)?.value || '';
        const hasFollowup = document.getElementById(`va-action-followup-toggle-${actionId}`)?.checked;
        const followupDate = hasFollowup ? document.getElementById(`va-action-followup-date-${actionId}`)?.value : '';
        const followupTime = hasFollowup ? (document.getElementById(`va-action-followup-time-${actionId}`)?.value || '09:00') : '';

        if (hasFollowup && !followupDate) {
            alert('Please select a follow-up date');
            return;
        }

        const payload = { action_id: actionId, notes };
        if (followupDate) {
            payload.followup_date = followupDate;
            payload.followup_time = followupTime;
        }

        const result = await api('complete_funnel_action', payload);
        
        if (result.success) {
            vaContinueFunnel(prospectId);
        } else {
            alert(result.message || 'Failed to complete action');
        }
    };

    // -- Resume Funnel (clear pause) --
    window.vaResumeFunnel = async function(prospectId) {
        if (!confirm('Resume the sales funnel now? This will clear the scheduled follow-up pause.')) return;
        
        const result = await api('resume_sales_funnel', { lead_id: prospectId });
        if (result.success) {
            vaContinueFunnel(prospectId);
        } else {
            alert(result.message || 'Failed to resume funnel');
        }
    };

    // -- End Funnel --
    window.vaEndFunnel = async function(prospectId, businessName) {
        if (!confirm(`End the sales funnel for ${businessName}? This will mark them as "not interested".`)) return;
        
        const result = await api('end_sales_funnel', { lead_id: prospectId });
        if (result.success) {
            alert('Sales funnel ended successfully');
            vaLoadProspects();
        } else {
            alert(result.message || 'Failed to end funnel');
        }
    };

    // -- Restart Funnel --
    window.vaRestartFunnel = async function(prospectId) {
        if (!confirm('Restart the sales funnel for this prospect? This will delete the old funnel and start fresh from Day 0.')) return;
        
        const result = await api('restart_sales_funnel', { lead_id: prospectId });
        if (result.success) {
            vaCloseModal('va-funnel-modal');
            vaLoadProspects();
            vaContinueFunnel(prospectId);
        } else {
            alert(result.message || 'Failed to restart funnel');
        }
    };

    // -- Send Nurture Email --
    window.vaSendNurtureEmail = async function(prospectId) {
        if (!confirm('Send a nurture email to this prospect?')) return;
        
        // This would integrate with existing email functionality
        alert('Nurture email functionality would be implemented here');
    };

})();