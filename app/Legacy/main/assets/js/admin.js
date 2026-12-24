/**
 * KF Digitals 2.0 - Admin Dashboard Module
 * SPA-style hash routing with modular page renderers
 */
(function() {
    'use strict';

    console.log('Admin Dashboard: Script loaded');
    
    const D = window.DASHBOARD_DATA || {};
    const API = D.api_url || '/assets/php/router.php';
    const CSRF = D.csrf_token || document.querySelector('meta[name="csrf_token"]')?.content || '';
    const content = document.getElementById('page-content');
    const pageTitle = document.getElementById('page-title');

    console.log('Admin Dashboard: Elements found', { 
        content: !!content, 
        pageTitle: !!pageTitle,
        hasData: !!window.DASHBOARD_DATA 
    });

    if (!content || !pageTitle) {
        console.error('Admin Dashboard: Required elements not found', { content: !!content, pageTitle: !!pageTitle });
        return;
    }

    // ==========================================
    // API HELPER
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
            console.error('API error:', e);
            return { success: false, message: 'Network error' };
        }
    }

    function toast(msg, type = 'success') {
        if (window.KFDigitals?.Toast) {
            window.KFDigitals.Toast[type](msg);
        } else {
            alert(msg);
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '—';
        return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function formatDateTime(dateStr) {
        if (!dateStr) return '—';
        return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function statusBadge(status) {
        const label = status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium status-${status}">${label}</span>`;
    }

    function priorityBadge(p) {
        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium priority-${p}">${p.charAt(0).toUpperCase() + p.slice(1)}</span>`;
    }

    // ==========================================
    // SIDEBAR / ROUTING
    // ==========================================
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const sidebarToggle = document.getElementById('sidebar-toggle');

    window.toggleSidebar = function() {
        sidebar.classList.toggle('-translate-x-full');
        sidebarOverlay.classList.toggle('hidden');
    };
    sidebarToggle?.addEventListener('click', toggleSidebar);

    // Logout
    document.getElementById('logout-btn')?.addEventListener('click', async () => {
        if (confirm('Are you sure you want to log out?')) {
            try { await api('logout'); } catch(e) {}
            window.location.href = '/login.php';
        }
    });

    // Hash routing
    function getPage() {
        return (location.hash || '#dashboard').replace('#', '').split('/')[0];
    }

    function getSubRoute() {
        const parts = (location.hash || '').replace('#', '').split('/');
        return parts.length > 1 ? parts.slice(1).join('/') : null;
    }

    function navigate() {
        console.log('Admin Dashboard: navigate() called', { hash: location.hash });
        
        if (!content || !pageTitle) {
            console.error('Admin Dashboard: Cannot navigate - elements not found');
            return;
        }
        const page = getPage();
        console.log('Admin Dashboard: Navigating to page:', page);
        
        // Update active sidebar link
        document.querySelectorAll('.sidebar-link').forEach(l => {
            l.classList.toggle('active', l.dataset.page === page);
        });
        // Close mobile sidebar
        if (window.innerWidth < 1024) {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        }
        // Render page
        console.log('Admin Dashboard: Calling renderPage for:', page);
        renderPage(page);
    }

    window.addEventListener('hashchange', navigate);

    const pages = {};

    function renderPage(page) {
        const renderer = pages[page];
        if (renderer) {
            renderer();
        } else {
            content.innerHTML = `<div class="flex items-center justify-center h-64 text-gray-400"><div class="text-center"><i class="fas fa-hard-hat text-4xl mb-4 opacity-50"></i><p class="text-lg font-medium">Page "${escapeHtml(page)}" is under construction</p><p class="text-sm mt-1">This feature is coming soon.</p></div></div>`;
            pageTitle.textContent = page.charAt(0).toUpperCase() + page.slice(1);
        }
    }

    // ==========================================
    // PAGE: DASHBOARD
    // ==========================================
    pages.dashboard = function() {
        pageTitle.textContent = 'Dashboard';
        const s = D.stats || {};
        const ls = s.lead_stats || {};
        const activity = D.recent_activity || [];

        content.innerHTML = `
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-4 mb-8">
            ${statCard('Users', s.users, 'fas fa-users', 'from-indigo-500 to-purple-500')}
            ${statCard('VAs', s.vas, 'fas fa-user-tie', 'from-emerald-500 to-teal-500')}
            ${statCard('Leads', s.leads, 'fas fa-crosshairs', 'from-orange-500 to-amber-500')}
            ${statCard('Templates', s.templates, 'fas fa-palette', 'from-cyan-500 to-blue-500')}
            ${statCard('Prospects', s.prospects, 'fas fa-user-plus', 'from-rose-500 to-pink-500')}
            ${statCard('Open Tickets', s.open_tickets, 'fas fa-headset', 'from-red-500 to-orange-500')}
            ${statCard('New Contacts', s.pending_contacts, 'fas fa-envelope-open', 'from-violet-500 to-purple-500')}
        </div>

        <!-- Lead Pipeline -->
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6 mb-8">
            <h3 class="text-lg font-bold mb-4">Lead Pipeline</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                ${pipelineCard('New', ls.new, 'bg-blue-500/15 text-blue-400')}
                ${pipelineCard('Contacted', ls.contacted, 'bg-yellow-500/15 text-yellow-400')}
                ${pipelineCard('Qualified', ls.qualified, 'bg-green-500/15 text-green-400')}
                ${pipelineCard('Proposal', ls.proposal_sent, 'bg-purple-500/15 text-purple-400')}
                ${pipelineCard('Needs Template', ls.needs_template, 'bg-pink-500/15 text-pink-400')}
                ${pipelineCard('Won', ls.won, 'bg-emerald-500/15 text-emerald-400')}
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Recent Activity -->
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Recent Activity</h3>
                <div class="space-y-3 max-h-80 overflow-y-auto">
                    ${activity.length === 0 ? '<p class="text-gray-500 text-sm">No recent activity</p>' :
                    activity.slice(0, 10).map(a => `
                        <div class="flex items-start gap-3 py-2 border-b border-white/5 last:border-0">
                            <div class="w-8 h-8 rounded-full bg-white/5 flex items-center justify-center shrink-0">
                                <i class="fas ${activityIcon(a.action)} text-xs text-gray-400"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm"><span class="font-medium text-white">${escapeHtml(a.username || 'System')}</span> <span class="text-gray-400">${escapeHtml((a.action||'').replace(/_/g, ' '))}</span></p>
                                <p class="text-xs text-gray-500">${formatDateTime(a.created_at)}</p>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Quick Actions</h3>
                <div class="grid grid-cols-2 gap-3">
                    <button onclick="location.hash='#users'; setTimeout(()=>openModal('add-user-modal'),300)" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                        <i class="fas fa-user-plus text-xl"></i><span class="text-xs font-medium">Add User</span>
                    </button>
                    <button onclick="location.hash='#leads'; setTimeout(()=>openModal('search-leads-modal'),300)" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                        <i class="fas fa-crosshairs text-xl"></i><span class="text-xs font-medium">Search Leads</span>
                    </button>
                    <button onclick="location.hash='#support'" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                        <i class="fas fa-headset text-xl"></i><span class="text-xs font-medium">Support</span>
                    </button>
                    <button onclick="location.hash='#analytics'" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-white/5 hover:bg-brand-500/15 text-gray-400 hover:text-brand-400 transition-all">
                        <i class="fas fa-chart-bar text-xl"></i><span class="text-xs font-medium">View Analytics</span>
                    </button>
                </div>
            </div>
        </div>`;
    };

    function statCard(label, value, icon, gradient) {
        return `<div class="bg-surface-900 rounded-xl border border-white/5 p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br ${gradient} flex items-center justify-center shrink-0"><i class="${icon} text-white"></i></div>
            <div><div class="text-2xl font-bold">${value ?? 0}</div><div class="text-xs text-gray-400">${label}</div></div>
        </div>`;
    }

    function pipelineCard(label, count, cls) {
        return `<div class="rounded-xl p-4 ${cls} text-center">
            <div class="text-2xl font-bold">${count ?? 0}</div><div class="text-xs font-medium mt-1">${label}</div>
        </div>`;
    }

    function activityIcon(action) {
        const icons = { login_success:'fa-sign-in-alt', logout:'fa-sign-out-alt', user_registered:'fa-user-plus', template_saved:'fa-save', template_published:'fa-globe' };
        return icons[action] || 'fa-circle';
    }

    // ==========================================
    // PAGE: LEADS / CRM
    // ==========================================
    let leadsData = { items: [], page: 1, total: 0, filters: { status: '', priority: '', search: '' } };

    pages.leads = function() {
        pageTitle.textContent = 'Leads / CRM';
        content.innerHTML = `
        <!-- Lead Stats -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            ${statCard('Total Leads', D.stats?.leads || 0, 'fas fa-crosshairs', 'from-blue-500 to-indigo-500')}
            ${statCard('New', D.stats?.lead_stats?.new || 0, 'fas fa-sparkles', 'from-cyan-500 to-blue-500')}
            ${statCard('Qualified', D.stats?.lead_stats?.qualified || 0, 'fas fa-check-circle', 'from-green-500 to-emerald-500')}
            ${statCard('Won', D.stats?.lead_stats?.won || 0, 'fas fa-trophy', 'from-yellow-500 to-amber-500')}
        </div>

        <!-- Toolbar -->
        <div class="bg-surface-900 rounded-2xl border border-white/5 mb-6">
            <div class="p-4 flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="leads-search" type="text" placeholder="Search leads..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 transition-colors">
                </div>
                <select id="leads-status-filter" class="px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="">All Statuses</option>
                    <option value="new">New</option>
                    <option value="contacted">Contacted</option>
                    <option value="qualified">Qualified</option>
                    <option value="proposal_sent">Proposal Sent</option>
                    <option value="needs_template">Needs Template</option>
                    <option value="won">Won</option>
                    <option value="lost">Lost</option>
                    <option value="not_interested">Not Interested</option>
                </select>
                <select id="leads-priority-filter" class="px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="">All Priorities</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
                <button onclick="openModal('search-leads-modal')" class="px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 transition-opacity flex items-center gap-2">
                    <i class="fas fa-search-location"></i> Search New
                </button>
                <button onclick="openAddLeadModal()" class="px-4 py-2.5 bg-white/10 border border-white/10 rounded-xl text-sm font-semibold hover:bg-white/15 transition-colors flex items-center gap-2">
                    <i class="fas fa-plus"></i> Add Lead
                </button>
            </div>

            <!-- Leads Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-t border-white/5 text-gray-400 text-xs uppercase tracking-wider">
                            <th class="px-4 py-3 text-left font-medium">Business</th>
                            <th class="px-4 py-3 text-left font-medium">Contact</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Priority</th>
                            <th class="px-4 py-3 text-left font-medium">Last Contact</th>
                            <th class="px-4 py-3 text-left font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="leads-table-body">
                        <tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading leads...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div id="leads-pagination" class="p-4 border-t border-white/5 flex items-center justify-between text-sm text-gray-400"></div>
        </div>

        <!-- Search Leads Modal (Google Places) -->
        <div id="search-leads-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('search-leads-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-search-location mr-2 text-brand-400"></i>Search New Leads</h3>
                        <button onclick="closeModal('search-leads-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="flex-1 overflow-y-auto">
                        <div class="p-6 space-y-4">
                            <!-- Info banner -->
                            <div class="p-3 rounded-xl bg-green-500/10 border border-green-500/20 text-xs text-gray-300">
                                <div class="flex items-center gap-2 mb-1"><i class="fas fa-bullseye text-green-400"></i><strong class="text-green-300">Enhanced Targeted Lead Search</strong></div>
                                Find businesses with website issues (no website, broken, or outdated). Excludes businesses with good websites.
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-400 mb-1">ZIP Code *</label>
                                    <input id="gp-location" type="text" placeholder="e.g. 30301" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-400 mb-1">Search Radius</label>
                                    <select id="gp-radius" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                        <option value="5">5 miles</option>
                                        <option value="10" selected>10 miles</option>
                                        <option value="15">15 miles</option>
                                        <option value="20">20 miles</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Target Niche</label>
                                <select id="gp-niche" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="legal">Legal Professionals (Lawyers, Attorneys, Law Firms)</option>
                                    <option value="medical">Medical Professionals (Physicians, Dentists, Chiropractors)</option>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">System exclusively searches for professionals with website issues in a 10-mile radius.</p>
                            </div>

                            <!-- Action buttons -->
                            <div class="grid grid-cols-2 gap-3">
                                <button onclick="searchLeads('browse')" id="gp-browse-btn" class="py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-search mr-2"></i>Search & Browse</button>
                                <button onclick="searchLeads('bulk')" id="gp-bulk-btn" class="py-3 rounded-xl text-sm font-bold bg-purple-600 hover:bg-purple-700 transition-colors"><i class="fas fa-bolt mr-2"></i>Auto-Import All</button>
                            </div>

                            <!-- Progress bar (hidden by default) -->
                            <div id="gp-progress" class="hidden">
                                <div class="w-full bg-white/5 rounded-full h-2 overflow-hidden">
                                    <div id="gp-progress-bar" class="h-full gradient-accent rounded-full transition-all duration-500" style="width:0%"></div>
                                </div>
                                <p id="gp-progress-text" class="text-xs text-gray-400 mt-2 text-center"><i class="fas fa-spinner fa-spin mr-1"></i>Initializing search...</p>
                            </div>

                            <!-- Results stats (hidden by default) -->
                            <div id="gp-stats" class="hidden">
                                <div class="grid grid-cols-4 gap-3">
                                    <div class="p-3 rounded-xl bg-white/5 text-center">
                                        <div id="gp-stat-found" class="text-lg font-bold text-brand-400">0</div>
                                        <div class="text-xs text-gray-500">Found</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-white/5 text-center">
                                        <div id="gp-stat-added" class="text-lg font-bold text-green-400">0</div>
                                        <div class="text-xs text-gray-500">Added</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-white/5 text-center">
                                        <div id="gp-stat-dupes" class="text-lg font-bold text-yellow-400">0</div>
                                        <div class="text-xs text-gray-500">Duplicates</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-white/5 text-center">
                                        <div id="gp-stat-cost" class="text-lg font-bold text-cyan-400">$0</div>
                                        <div class="text-xs text-gray-500">API Cost</div>
                                    </div>
                                </div>
                                <div id="gp-summary" class="hidden mt-3 p-3 rounded-xl bg-green-500/10 border border-green-500/20 text-sm text-green-300">
                                    <i class="fas fa-check-circle mr-2"></i><strong>Search Complete!</strong> Found <span id="gp-summary-count">0</span> qualified leads with website issues.
                                </div>
                            </div>
                        </div>

                        <!-- Browse results area -->
                        <div id="gp-results" class="px-6 pb-6 space-y-3"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Lead Modal -->
        <div id="add-lead-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('add-lead-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-lg max-h-[80vh] overflow-y-auto">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-plus mr-2 text-brand-400"></i>Add Lead Manually</h3>
                        <button onclick="closeModal('add-lead-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <form id="add-lead-form" class="p-6 space-y-4">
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
                                <select name="industry" id="lead-industry-select" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="">Select Industry...</option>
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
                                    <option value="won">Won</option>
                                    <option value="lost">Lost</option>
                                    <option value="not_interested">Not Interested</option>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Assign to VA</label>
                                <select name="assigned_va" id="lead-va-select" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="">— Unassigned —</option>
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
        </div>

        <!-- Lead Detail Modal -->
        <div id="lead-detail-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('lead-detail-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="lead-detail-title"><i class="fas fa-building mr-2 text-brand-400"></i>Lead Details</h3>
                        <button onclick="closeModal('lead-detail-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="lead-detail-body" class="flex-1 overflow-y-auto p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lead Status Modal -->
        <div id="lead-status-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('lead-status-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-sm">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-exchange-alt mr-2 text-brand-400"></i>Update Status</h3>
                        <button onclick="closeModal('lead-status-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="lead-status-body" class="p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assign VA Modal -->
        <div id="assign-va-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('assign-va-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-sm">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-user-tie mr-2 text-brand-400"></i>Assign to VA</h3>
                        <button onclick="closeModal('assign-va-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="assign-va-body" class="p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>`;

        // Bind events
        loadLeads();
        document.getElementById('leads-search')?.addEventListener('input', debounce(() => { leadsData.page = 1; loadLeads(); }, 300));
        document.getElementById('leads-status-filter')?.addEventListener('change', () => { leadsData.page = 1; loadLeads(); });
        document.getElementById('leads-priority-filter')?.addEventListener('change', () => { leadsData.page = 1; loadLeads(); });
        document.getElementById('add-lead-form')?.addEventListener('submit', handleAddLead);
    };

    async function loadLeads() {
        const search = document.getElementById('leads-search')?.value || '';
        const status = document.getElementById('leads-status-filter')?.value || '';
        const priority = document.getElementById('leads-priority-filter')?.value || '';

        const result = await api('get_leads', { search, status, priority, page: leadsData.page, limit: 15 }, 'GET');
        const tbody = document.getElementById('leads-table-body');
        if (!tbody) return;

        if (!result.success || !result.leads?.length) {
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No leads found. Use "Search New" or "Add Lead" to get started.</td></tr>`;
            document.getElementById('leads-pagination').innerHTML = '';
            return;
        }

        leadsData.items = result.leads;
        leadsData.total = result.total || result.leads.length;

        tbody.innerHTML = result.leads.map(l => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02] transition-colors">
                <td class="px-4 py-3">
                    <div class="font-medium text-white">${escapeHtml(l.business_name)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(l.industry || '')}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="text-gray-300">${escapeHtml(l.phone || '—')}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(l.email || '')}</div>
                </td>
                <td class="px-4 py-3">${statusBadge(l.lead_status)}</td>
                <td class="px-4 py-3">${priorityBadge(l.contact_priority)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(l.last_contact_date)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="viewLead(${l.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors" title="View"><i class="fas fa-eye text-xs"></i></button>
                        <button onclick="updateLeadStatus(${l.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Update Status"><i class="fas fa-edit text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');

        // Pagination
        const totalPages = Math.ceil(leadsData.total / 15);
        document.getElementById('leads-pagination').innerHTML = leadsData.total > 0 ? `
            <span>Showing ${((leadsData.page-1)*15)+1}–${Math.min(leadsData.page*15, leadsData.total)} of ${leadsData.total}</span>
            <div class="flex gap-1">
                <button onclick="leadsPage(${leadsData.page-1})" ${leadsData.page<=1?'disabled':''} class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"><i class="fas fa-chevron-left text-xs"></i></button>
                <button onclick="leadsPage(${leadsData.page+1})" ${leadsData.page>=totalPages?'disabled':''} class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"><i class="fas fa-chevron-right text-xs"></i></button>
            </div>
        ` : '';
    }

    window.leadsPage = function(p) { leadsData.page = p; loadLeads(); };

    window.openAddLeadModal = async function() {
        openModal('add-lead-modal');
        // Populate VA dropdown
        const sel = document.getElementById('lead-va-select');
        if (sel && sel.options.length <= 1) {
            const r = await api('get_users', { role: 'va' }, 'GET');
            if (r.success && r.users) {
                r.users.forEach(u => {
                    const opt = document.createElement('option');
                    opt.value = u.id;
                    opt.textContent = (u.first_name ? u.first_name + ' ' + (u.last_name || '') : u.username).trim();
                    sel.appendChild(opt);
                });
            }
        }
        // Populate Industry dropdown
        const indSel = document.getElementById('lead-industry-select');
        if (indSel && indSel.options.length <= 1) {
            const r = await api('get_industries', {}, 'GET');
            if (r.success && r.industries) {
                r.industries.forEach(i => {
                    const opt = document.createElement('option');
                    opt.value = i.name;
                    opt.textContent = i.name;
                    indSel.appendChild(opt);
                });
                // Add "Other" option
                const other = document.createElement('option');
                other.value = 'Other';
                other.textContent = 'Other';
                indSel.appendChild(other);
            }
        }
    };

    async function handleAddLead(e) {
        e.preventDefault();
        const fd = new FormData(e.target);
        const data = Object.fromEntries(fd);
        const result = await api('create_lead', data);
        if (result.success) {
            toast('Lead added successfully');
            closeModal('add-lead-modal');
            e.target.reset();
            loadLeads();
        } else {
            toast(result.message || 'Failed to add lead', 'error');
        }
    }

    window.viewLead = async function(id) {
        openModal('lead-detail-modal');
        const body = document.getElementById('lead-detail-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';

        const result = await api('get_lead', { id }, 'GET');
        if (!result.success || !result.lead) { body.innerHTML = '<p class="text-red-400">Lead not found</p>'; return; }

        const l = result.lead;
        const kp = result.key_people || [];
        const acts = result.activity || [];
        const statuses = ['new', 'contacted', 'qualified', 'proposal_sent', 'needs_template', 'won', 'lost', 'not_interested'];
        const statusOptions = statuses
            .map(s => {
                const selected = l.lead_status === s ? 'selected' : '';
                const label = s.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                return `<option value="${s}" ${selected}>${label}</option>`;
            })
            .join('');

        document.getElementById('lead-detail-title').innerHTML = `<i class="fas fa-building mr-2 text-brand-400"></i>${escapeHtml(l.business_name)}`;

        body.innerHTML = `
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4 p-4 rounded-xl bg-white/5">
                <div>
                    <span class="text-xs text-gray-500">Phone</span>
                    <div id="lead-contact-phone" class="text-sm font-medium flex items-center gap-2 group">
                        <span class="contact-value">${escapeHtml(l.phone || '—')}</span>
                        <button type="button" onclick="adminEditContactField(${l.id}, 'phone')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>
                    </div>
                </div>
                <div>
                    <span class="text-xs text-gray-500">Email</span>
                    <div id="lead-contact-email" class="text-sm text-brand-400 flex items-center gap-2 group">
                        <span class="contact-value">${escapeHtml(l.email || '—')}</span>
                        <button type="button" onclick="adminEditContactField(${l.id}, 'email')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>
                    </div>
                </div>
                <div><span class="text-xs text-gray-500">Website</span><div class="text-sm">${l.website ? `<a href="${escapeHtml(l.website)}" target="_blank" class="text-brand-400 hover:underline">${escapeHtml(l.website)}</a>` : '—'}</div></div>
                <div><span class="text-xs text-gray-500">Industry</span><div class="text-sm">${escapeHtml(l.industry || l.target_niche || '—')}</div></div>
                <div><span class="text-xs text-gray-500">Address</span><div class="text-sm">${escapeHtml(l.address || '—')}</div></div>
                <div>
                    <span class="text-xs text-gray-500">Status</span>
                    <div class="mt-1">${statusBadge(l.lead_status)}</div>
                    <div class="mt-2 flex items-center gap-2">
                        <select id="lead-status-select" class="px-2.5 py-1.5 bg-white/5 border border-white/10 rounded-lg text-xs text-gray-300 focus:outline-none focus:border-brand-500">
                            ${statusOptions}
                        </select>
                        <button onclick="saveLeadDetailStatus(${l.id})" class="px-2.5 py-1.5 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-medium hover:bg-brand-500/30 transition-colors">
                            <i class="fas fa-save mr-1"></i>Save
                        </button>
                    </div>
                </div>
                <div><span class="text-xs text-gray-500">Priority</span><div class="mt-1">${priorityBadge(l.contact_priority || 'medium')}</div></div>
                <div><span class="text-xs text-gray-500">Next Follow-up</span><div class="text-sm">${l.next_followup_date ? formatDateTime(l.next_followup_date) : '—'}</div></div>
            </div>

            <!-- Editable Notes -->
            <div class="p-4 rounded-xl bg-yellow-500/5 border border-yellow-500/10">
                <span class="text-xs text-yellow-400 block mb-2"><i class="fas fa-sticky-note mr-1"></i>Notes</span>
                <textarea id="lead-notes-input" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Add notes about this lead...">${escapeHtml(l.notes || '')}</textarea>
                <button onclick="saveLeadNotes(${l.id})" class="mt-2 px-4 py-1.5 gradient-accent rounded-lg text-xs font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-1"></i>Save Notes</button>
            </div>

            <!-- Editable Template Details -->
            <div class="p-4 rounded-xl bg-blue-500/5 border border-blue-500/10">
                <span class="text-xs text-blue-400 block mb-2"><i class="fas fa-palette mr-1"></i>Template Details</span>
                <textarea id="lead-template-details-input" rows="3" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Describe the template that will be created for this user...">${escapeHtml(l.template_details || '')}</textarea>
                <button onclick="saveLeadTemplateDetails(${l.id})" class="mt-2 px-4 py-1.5 gradient-accent rounded-lg text-xs font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-1"></i>Save Template Details</button>
            </div>

            <!-- Follow-up Scheduler -->
            <div class="p-4 rounded-xl bg-green-500/5 border border-green-500/10">
                <span class="text-xs text-green-400 block mb-2"><i class="fas fa-calendar-check mr-1"></i>Schedule Follow-up</span>
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <input id="lead-followup-date" type="datetime-local" value="${l.next_followup_date ? l.next_followup_date.replace(' ', 'T').substring(0,16) : ''}" class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                    </div>
                    <button onclick="saveLeadFollowup(${l.id})" class="px-4 py-2 gradient-accent rounded-lg text-xs font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-calendar-plus mr-1"></i>Set</button>
                </div>
            </div>

            ${l.google_maps_url ? `<a href="${escapeHtml(l.google_maps_url)}" target="_blank" class="inline-flex items-center gap-2 text-sm text-brand-400 hover:underline"><i class="fas fa-map-marker-alt"></i>View on Google Maps</a>` : ''}

            ${kp.length > 0 ? `
            <div>
                <h4 class="text-sm font-semibold text-gray-400 mb-3">Key People (${kp.length})</h4>
                <div class="space-y-2">
                    ${kp.map(p => `
                        <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                            <div>
                                <div class="text-sm font-medium">${escapeHtml(p.name)} ${p.title ? `<span class="text-xs text-gray-500">— ${escapeHtml(p.title)}</span>` : ''}</div>
                                <div class="text-xs text-gray-400">${escapeHtml(p.phone || '')} ${escapeHtml(p.email || '')}</div>
                            </div>
                            ${p.is_primary_contact ? '<span class="px-2 py-0.5 rounded-full text-xs bg-brand-500/15 text-brand-400">Primary</span>' : ''}
                        </div>
                    `).join('')}
                </div>
            </div>` : ''}

            ${l.website ? `
            <div>
                <h4 class="text-sm font-semibold text-gray-400 mb-3"><i class="fas fa-globe mr-1"></i>Website Preview</h4>
                <div class="bg-surface-900 rounded-2xl border border-white/5 overflow-hidden">
                    <div class="p-3 border-b border-white/5 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex gap-1.5"><div class="w-2.5 h-2.5 rounded-full bg-red-500/70"></div><div class="w-2.5 h-2.5 rounded-full bg-yellow-500/70"></div><div class="w-2.5 h-2.5 rounded-full bg-green-500/70"></div></div>
                            <span class="text-xs text-gray-400 font-mono truncate max-w-[250px]">${escapeHtml(l.website)}</span>
                        </div>
                        <a href="${escapeHtml(l.website)}" target="_blank" class="text-xs text-brand-400 hover:underline flex items-center gap-1"><i class="fas fa-external-link-alt text-[10px]"></i> Open</a>
                    </div>
                    <iframe src="${escapeHtml(l.website)}" class="w-full" style="height:300px;border:none;" title="Website Preview" sandbox="allow-scripts allow-same-origin" loading="lazy"></iframe>
                </div>
            </div>` : ''}

            <div>
                <h4 class="text-sm font-semibold text-gray-400 mb-3">Activity Log (${acts.length})</h4>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    ${acts.length === 0 ? '<p class="text-sm text-gray-500">No activity recorded</p>' :
                    acts.map(a => `
                        <div class="flex items-start gap-3 py-2 border-b border-white/5 last:border-0">
                            <div class="w-7 h-7 rounded-full bg-white/5 flex items-center justify-center shrink-0"><i class="fas fa-${a.activity_type === 'call' ? 'phone' : a.activity_type === 'email' ? 'envelope' : a.activity_type === 'status_change' ? 'exchange-alt' : 'clipboard'} text-[10px] text-gray-400"></i></div>
                            <div class="min-w-0">
                                <p class="text-xs"><span class="font-medium text-white">${escapeHtml(a.username || 'System')}</span> <span class="text-gray-400 capitalize">${escapeHtml((a.activity_type||'').replace(/_/g,' '))}</span></p>
                                ${a.description ? `<p class="text-xs text-gray-500">${escapeHtml(a.description)}</p>` : ''}
                                <p class="text-xs text-gray-600">${formatDateTime(a.created_at)}</p>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="border-t border-white/5 pt-4">
                <div class="flex flex-wrap gap-2 mb-3">
                    <button onclick="closeModal('lead-detail-modal'); updateLeadStatus(${l.id})" class="px-3 py-2 rounded-lg bg-brand-500/15 text-brand-400 text-xs font-medium hover:bg-brand-500/25 transition-colors"><i class="fas fa-edit mr-1"></i>Change Status</button>
                    <button onclick="closeModal('lead-detail-modal'); openAssignVAModal(${l.id})" class="px-3 py-2 rounded-lg bg-purple-500/15 text-purple-400 text-xs font-medium hover:bg-purple-500/25 transition-colors"><i class="fas fa-user-tie mr-1"></i>${l.assigned_va ? 'Reassign VA' : 'Assign to VA'}</button>
                    <button onclick="showLogActivityForm(${l.id}, 'call')" class="px-3 py-2 rounded-lg bg-green-500/15 text-green-400 text-xs font-medium hover:bg-green-500/25 transition-colors"><i class="fas fa-phone mr-1"></i>Log Call</button>
                    <button onclick="showLogActivityForm(${l.id}, 'email')" class="px-3 py-2 rounded-lg bg-blue-500/15 text-blue-400 text-xs font-medium hover:bg-blue-500/25 transition-colors"><i class="fas fa-envelope mr-1"></i>Log Email</button>
                </div>
                <div id="log-activity-form" class="hidden p-3 rounded-xl bg-white/5 border border-white/10">
                    <div class="flex items-center gap-2 mb-2">
                        <i id="log-activity-icon" class="fas fa-phone text-sm text-green-400"></i>
                        <span id="log-activity-label" class="text-xs font-medium text-gray-300">Log Call</span>
                    </div>
                    <textarea id="log-activity-desc" rows="2" placeholder="Enter details..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none mb-2"></textarea>
                    <div class="flex gap-2">
                        <button id="log-activity-submit" class="px-4 py-1.5 gradient-accent rounded-lg text-xs font-semibold hover:opacity-90"><i class="fas fa-check mr-1"></i>Save</button>
                        <button onclick="document.getElementById('log-activity-form').classList.add('hidden')" class="px-4 py-1.5 bg-white/5 border border-white/10 rounded-lg text-xs font-medium hover:bg-white/10">Cancel</button>
                    </div>
                </div>
            </div>
        </div>`;
    };

    window.showLogActivityForm = function(leadId, type) {
        const form = document.getElementById('log-activity-form');
        const icon = document.getElementById('log-activity-icon');
        const label = document.getElementById('log-activity-label');
        const desc = document.getElementById('log-activity-desc');
        const submit = document.getElementById('log-activity-submit');
        if (!form) return;

        form.classList.remove('hidden');
        desc.value = '';
        desc.focus();

        if (type === 'call') {
            icon.className = 'fas fa-phone text-sm text-green-400';
            label.textContent = 'Log Call';
        } else {
            icon.className = 'fas fa-envelope text-sm text-blue-400';
            label.textContent = 'Log Email';
        }

        submit.onclick = async function() {
            const description = desc.value.trim();
            if (!description) { toast('Please enter details', 'warning'); return; }
            const result = await api('log_lead_activity', { lead_id: leadId, activity_type: type, description });
            if (result.success) { toast('Activity logged'); viewLead(leadId); }
            else toast(result.message || 'Failed', 'error');
        };
    };

    window.saveLeadNotes = async function(leadId) {
        const notes = document.getElementById('lead-notes-input')?.value || '';
        const result = await api('update_lead', { id: leadId, notes });
        if (result.success) toast('Notes saved');
        else toast(result.message || 'Failed to save notes', 'error');
    };

    window.saveLeadTemplateDetails = async function(leadId) {
        const templateDetails = document.getElementById('lead-template-details-input')?.value || '';
        const result = await api('update_lead', { id: leadId, template_details: templateDetails });
        if (result.success) toast('Template details saved');
        else toast(result.message || 'Failed to save template details', 'error');
    };

    window.saveLeadFollowup = async function(leadId) {
        const dateVal = document.getElementById('lead-followup-date')?.value;
        if (!dateVal) { toast('Please select a date and time', 'warning'); return; }
        const followup = dateVal.replace('T', ' ') + ':00';
        const result = await api('update_lead', { id: leadId, next_followup_date: followup });
        if (result.success) { toast('Follow-up scheduled & calendar event created'); viewLead(leadId); }
        else toast(result.message || 'Failed', 'error');
    };

    window.saveLeadDetailStatus = async function(leadId) {
        const sel = document.getElementById('lead-status-select');
        if (!sel) return;
        const status = sel.value;
        const result = await api('update_lead_status', { id: leadId, lead_status: status });
        if (result.success) {
            toast('Status updated');
            if (document.getElementById('leads-table-body')) loadLeads();
            viewLead(leadId);
        } else {
            toast(result.message || 'Failed', 'error');
        }
    };

    window.adminEditContactField = function(leadId, field) {
        const wrapper = document.getElementById('lead-contact-' + field);
        if (!wrapper) return;
        const current = wrapper.querySelector('.contact-value')?.textContent || '';
        const isEmail = field === 'email';
        wrapper.innerHTML = `
            <input type="${isEmail ? 'email' : 'text'}" id="lead-contact-${field}-input" value="${current === '—' ? '' : escapeHtml(current)}" class="flex-1 px-2 py-1 bg-white/5 border border-white/10 rounded text-sm text-white focus:outline-none focus:border-brand-500" placeholder="${isEmail ? 'email@example.com' : 'Phone'}">
            <button type="button" onclick="adminSaveContactField(${leadId}, '${field}')" class="text-xs text-green-400 hover:text-green-300"><i class="fas fa-check"></i></button>
            <button type="button" onclick="adminCancelContactField(${leadId}, '${field}', '${escapeHtml(current)}')" class="text-xs text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        `;
        const input = document.getElementById('lead-contact-' + field + '-input');
        input.focus();
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); adminSaveContactField(leadId, field); }
            if (e.key === 'Escape') { e.preventDefault(); adminCancelContactField(leadId, field, current); }
        });
    };

    window.adminCancelContactField = function(leadId, field, originalValue) {
        const wrapper = document.getElementById('lead-contact-' + field);
        if (!wrapper) return;
        const isEmail = field === 'email';
        wrapper.innerHTML = `
            <span class="contact-value">${escapeHtml(originalValue || '—')}</span>
            <button type="button" onclick="adminEditContactField(${leadId}, '${field}')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>
        `;
    };

    window.adminSaveContactField = async function(leadId, field) {
        const input = document.getElementById('lead-contact-' + field + '-input');
        if (!input) return;
        const value = input.value.trim();
        const payload = { id: leadId };
        payload[field] = value;
        const result = await api('update_lead', payload);
        if (result.success) {
            toast(field === 'email' ? 'Email updated' : 'Phone updated');
            const wrapper = document.getElementById('lead-contact-' + field);
            if (wrapper) {
                const isEmail = field === 'email';
                wrapper.innerHTML = `
                    <span class="contact-value">${escapeHtml(value || '—')}</span>
                    <button type="button" onclick="adminEditContactField(${leadId}, '${field}')" class="opacity-60 hover:opacity-100 text-xs text-gray-400 hover:text-brand-400 transition-opacity"><i class="fas fa-pencil-alt"></i></button>
                `;
            }
        } else {
            toast(result.message || 'Failed to update', 'error');
        }
    };

    window.updateLeadStatus = async function(id) {
        openModal('lead-status-modal');
        document.getElementById('lead-status-body').innerHTML = `
        <div class="space-y-3">
            ${['new','contacted','qualified','proposal_sent','needs_template','won','lost','not_interested'].map(s => `
                <button onclick="applyLeadStatus(${id}, '${s}')" class="w-full text-left p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors flex items-center justify-between">
                    <span class="text-sm">${statusBadge(s)}</span>
                    <i class="fas fa-chevron-right text-xs text-gray-600"></i>
                </button>
            `).join('')}
        </div>`;
    };

    window.applyLeadStatus = async function(id, status) {
        const result = await api('update_lead_status', { id, lead_status: status });
        if (result.success) {
            toast('Status updated');
            closeModal('lead-status-modal');
            // Refresh whichever page is active
            if (document.getElementById('leads-table-body')) loadLeads();
            if (document.getElementById('prospects-table-body')) loadProspects();
        }
        else toast(result.message || 'Failed', 'error');
    };

    window.openAssignVAModal = async function(leadId) {
        openModal('assign-va-modal');
        const body = document.getElementById('assign-va-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading VAs...</div>';

        // Fetch VAs list
        const vaResult = await api('get_users', { role: 'va', limit: 50 }, 'GET');
        // Fetch current lead info
        const leadResult = await api('get_lead', { id: leadId }, 'GET');
        const currentVA = leadResult.success ? (leadResult.lead?.assigned_va || null) : null;

        if (!vaResult.success || !vaResult.users || vaResult.users.length === 0) {
            body.innerHTML = '<p class="text-gray-400 text-sm text-center py-4">No Virtual Assistants found. Add a VA first in the Users section.</p>';
            return;
        }

        body.innerHTML = `
        <div class="space-y-3">
            <p class="text-sm text-gray-400 mb-3">Select a VA to assign this lead to:</p>
            ${currentVA ? `<button onclick="assignLeadToVA(${leadId}, null)" class="w-full text-left p-3 rounded-xl bg-red-500/10 hover:bg-red-500/20 transition-colors flex items-center justify-between border border-red-500/20">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-red-500/20 flex items-center justify-center"><i class="fas fa-user-slash text-xs text-red-400"></i></div>
                    <span class="text-sm text-red-400 font-medium">Unassign Current VA</span>
                </div>
                <i class="fas fa-times text-xs text-red-400"></i>
            </button>` : ''}
            ${vaResult.users.map(va => `
                <button onclick="assignLeadToVA(${leadId}, ${va.id})" class="w-full text-left p-3 rounded-xl ${va.id == currentVA ? 'bg-brand-500/15 border border-brand-500/30' : 'bg-white/5 hover:bg-white/10'} transition-colors flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full gradient-accent flex items-center justify-center text-xs font-bold">${escapeHtml((va.first_name || va.username || '?').charAt(0).toUpperCase())}</div>
                        <div>
                            <div class="text-sm font-medium">${escapeHtml(va.first_name ? va.first_name + ' ' + (va.last_name || '') : va.username)}</div>
                            <div class="text-xs text-gray-500">${escapeHtml(va.email || '')}</div>
                        </div>
                    </div>
                    ${va.id == currentVA ? '<span class="px-2 py-0.5 rounded-full text-xs bg-brand-500/20 text-brand-400">Current</span>' : '<i class="fas fa-chevron-right text-xs text-gray-600"></i>'}
                </button>
            `).join('')}
        </div>`;
    };

    window.assignLeadToVA = async function(leadId, vaId) {
        const result = await api('assign_lead_va', { lead_id: leadId, va_id: vaId || '' });
        if (result.success) {
            toast(vaId ? 'Lead assigned to VA' : 'VA unassigned from lead');
            closeModal('assign-va-modal');
            if (document.getElementById('leads-table-body')) loadLeads();
        } else {
            toast(result.message || 'Failed to assign VA', 'error');
        }
    };

    function gpSetProgress(pct, text) {
        const bar = document.getElementById('gp-progress-bar');
        const txt = document.getElementById('gp-progress-text');
        if (bar) bar.style.width = pct + '%';
        if (txt) txt.innerHTML = text;
    }

    function gpShowStats(data) {
        const stats = document.getElementById('gp-stats');
        if (stats) stats.classList.remove('hidden');
        document.getElementById('gp-stat-found').textContent = data.total_found || 0;
        document.getElementById('gp-stat-added').textContent = data.leads_added || 0;
        document.getElementById('gp-stat-dupes').textContent = data.duplicates_skipped || 0;
        document.getElementById('gp-stat-cost').textContent = '$' + (data.api_cost || '0');
        if (data.leads_added > 0) {
            const summary = document.getElementById('gp-summary');
            if (summary) { summary.classList.remove('hidden'); document.getElementById('gp-summary-count').textContent = data.leads_added; }
        }
    }

    function gpResetUI() {
        document.getElementById('gp-progress')?.classList.add('hidden');
        document.getElementById('gp-stats')?.classList.add('hidden');
        document.getElementById('gp-summary')?.classList.add('hidden');
        document.getElementById('gp-results').innerHTML = '';
        gpSetProgress(0, '<i class="fas fa-spinner fa-spin mr-1"></i>Initializing search...');
    }

    window.searchLeads = async function(mode) {
        const zip = document.getElementById('gp-location')?.value?.trim();
        const niche = document.getElementById('gp-niche')?.value || 'legal';
        const radius = document.getElementById('gp-radius')?.value || '10';
        const resultsDiv = document.getElementById('gp-results');

        if (!zip || !/^\d{5}(-\d{4})?$/.test(zip)) { toast('Enter a valid 5-digit ZIP code', 'warning'); return; }

        gpResetUI();

        // Disable buttons during search
        const browseBtn = document.getElementById('gp-browse-btn');
        const bulkBtn = document.getElementById('gp-bulk-btn');
        if (browseBtn) browseBtn.disabled = true;
        if (bulkBtn) bulkBtn.disabled = true;

        if (mode === 'bulk') {
            // === BULK AUTO-IMPORT MODE ===
            document.getElementById('gp-progress')?.classList.remove('hidden');
            gpSetProgress(25, '<i class="fas fa-spinner fa-spin mr-1"></i>Converting ZIP code to coordinates...');

            try {
                const result = await api('search_leads_bulk', { zip_code: zip, radius_miles: radius, target_industry: niche });
                if (result.success) {
                    gpSetProgress(100, '<i class="fas fa-check-circle mr-1 text-green-400"></i>Search completed!');
                    gpShowStats(result);
                    // Reload leads after short delay
                    setTimeout(() => { loadLeads(); }, 2000);
                } else {
                    gpSetProgress(0, '<i class="fas fa-exclamation-circle mr-1 text-red-400"></i>' + (result.message || result.error || 'Search failed'));
                }
            } catch(err) {
                gpSetProgress(0, '<i class="fas fa-exclamation-circle mr-1 text-red-400"></i>An error occurred during search');
            }
        } else {
            // === BROWSE MODE ===
            resultsDiv.innerHTML = '<div class="text-center py-6 text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Searching Google Places...</div>';

            // Map niche to keyword for the browse search
            const nicheKeywords = { legal: 'lawyer attorney law firm', medical: 'doctor dentist chiropractor physician' };
            const keyword = nicheKeywords[niche] || niche;

            const result = await api('search_google_places', { keyword, location: zip, radius_miles: radius, target_industry: niche }, 'GET');

            if (!result.success || !result.results?.length) {
                resultsDiv.innerHTML = '<div class="text-center py-6 text-gray-500">No results found. Try a different ZIP code or niche.</div>';
            } else {
                resultsDiv.innerHTML = `<p class="text-xs text-gray-400 mb-2">${result.results.length} results found — click Capture to add as a lead.</p>` +
                result.results.map(r => `
                    <div class="p-4 rounded-xl bg-white/5 border border-white/5 flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="font-medium text-white">${escapeHtml(r.name)}</div>
                            <div class="text-xs text-gray-400 truncate">${escapeHtml(r.formatted_address || r.vicinity || '')}</div>
                            ${r.rating ? `<div class="text-xs text-yellow-400 mt-1"><i class="fas fa-star"></i> ${r.rating} (${r.user_ratings_total || 0})</div>` : ''}
                        </div>
                        <button onclick="captureGoogleLead('${escapeHtml(r.place_id)}')" class="shrink-0 px-3 py-2 gradient-accent rounded-lg text-xs font-bold hover:opacity-90 transition-opacity"><i class="fas fa-plus mr-1"></i>Capture</button>
                    </div>
                `).join('');
            }
        }

        // Re-enable buttons
        if (browseBtn) browseBtn.disabled = false;
        if (bulkBtn) bulkBtn.disabled = false;
    };

    window.captureGoogleLead = async function(placeId) {
        const result = await api('capture_google_lead', { place_id: placeId });
        if (result.success) {
            toast('Lead captured!');
            loadLeads();
        } else {
            toast(result.message || 'Failed to capture lead', 'error');
        }
    };

    // ==========================================
    // PAGE: USERS
    // ==========================================
    pages.users = function() {
        pageTitle.textContent = 'Users';
        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 flex items-center justify-between border-b border-white/5">
                <div class="relative flex-1 max-w-sm">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="users-search" type="text" placeholder="Search users..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500">
                </div>
                <button onclick="openModal('add-user-modal')" class="px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 flex items-center gap-2"><i class="fas fa-plus"></i> Add User</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5"><th class="px-4 py-3 text-left">User</th><th class="px-4 py-3 text-left">Role</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-left">Joined</th><th class="px-4 py-3 text-left">Last Login</th><th class="px-4 py-3 text-left">Actions</th></tr></thead>
                    <tbody id="users-table-body"><tr><td colspan="6" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- Add User Modal -->
        <div id="add-user-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('add-user-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-md">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold">Add User</h3>
                        <button onclick="closeModal('add-user-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <form id="add-user-form" class="p-6 space-y-4">
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Username *</label><input name="username" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Email *</label><input name="email" type="email" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Password *</label><input name="password" type="password" required minlength="8" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                        <div class="grid grid-cols-2 gap-4">
                            <div><label class="block text-xs font-medium text-gray-400 mb-1">First Name</label><input name="first_name" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                            <div><label class="block text-xs font-medium text-gray-400 mb-1">Last Name</label><input name="last_name" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                        </div>
                        <div><label class="block text-xs font-medium text-gray-400 mb-1">Role</label>
                            <select name="role" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                <option value="user">User</option><option value="va">Virtual Assistant</option><option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90"><i class="fas fa-plus mr-2"></i>Create User</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div id="edit-user-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('edit-user-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-md">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold">Edit User</h3>
                        <button onclick="closeModal('edit-user-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="edit-user-modal-body" class="p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>`;

        loadUsers();
        document.getElementById('users-search')?.addEventListener('input', debounce(loadUsers, 300));
        document.getElementById('add-user-form')?.addEventListener('submit', handleAddUser);
    };

    async function loadUsers() {
        const search = document.getElementById('users-search')?.value || '';
        const result = await api('get_users', { search, page: 1, limit: 50 }, 'GET');
        const tbody = document.getElementById('users-table-body');
        if (!tbody) return;

        if (!result.success || !result.users?.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-12 text-center text-gray-500">No users found</td></tr>`;
            return;
        }

        const roleBadges = { admin: 'bg-amber-500/15 text-amber-400', va: 'bg-blue-500/15 text-blue-400', user: 'bg-emerald-500/15 text-emerald-400' };
        tbody.innerHTML = result.users.map(u => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02]">
                <td class="px-4 py-3"><div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full gradient-accent flex items-center justify-center text-xs font-bold">${(u.first_name || u.username || '?')[0].toUpperCase()}</div>
                    <div><div class="font-medium">${escapeHtml(u.first_name ? u.first_name + ' ' + (u.last_name||'') : u.username)}</div><div class="text-xs text-gray-500">${escapeHtml(u.email)}</div></div>
                </div></td>
                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${roleBadges[u.role]||''}">${u.role.charAt(0).toUpperCase()+u.role.slice(1)}</span></td>
                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${u.is_active ? 'bg-green-500/15 text-green-400' : 'bg-red-500/15 text-red-400'}">${u.is_active ? 'Active' : 'Inactive'}</span></td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(u.created_at)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(u.last_login)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="editUser(${u.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Edit"><i class="fas fa-edit text-xs"></i></button>
                        <button onclick="toggleUserActive(${u.id}, ${u.is_active ? 0 : 1})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-yellow-400 transition-colors" title="${u.is_active ? 'Deactivate' : 'Activate'}"><i class="fas fa-${u.is_active ? 'ban' : 'check-circle'} text-xs"></i></button>
                        <button onclick="deleteUser(${u.id}, '${escapeHtml(u.username)}')" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-red-400 transition-colors" title="Delete"><i class="fas fa-trash text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    async function handleAddUser(e) {
        e.preventDefault();
        const fd = new FormData(e.target);
        const data = Object.fromEntries(fd);
        const result = await api('create_user', data);
        if (result.success) { toast('User created'); closeModal('add-user-modal'); e.target.reset(); loadUsers(); }
        else toast(result.message || 'Failed', 'error');
    }

    // --- User Action Handlers ---
    window.editUser = async function(id) {
        const result = await api('get_users', { search: '', page: 1, limit: 100 }, 'GET');
        const user = result.users?.find(u => u.id == id);
        if (!user) { toast('User not found', 'error'); return; }

        openModal('edit-user-modal');
        document.getElementById('edit-user-modal-body').innerHTML = `
        <form id="edit-user-form" class="space-y-4">
            <input type="hidden" name="user_id" value="${user.id}">
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-xs font-medium text-gray-400 mb-1">First Name</label><input name="first_name" value="${escapeHtml(user.first_name||'')}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Last Name</label><input name="last_name" value="${escapeHtml(user.last_name||'')}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
            </div>
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Phone</label><input name="phone" value="${escapeHtml(user.phone||'')}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Role</label>
                <select name="role" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="user" ${user.role==='user'?'selected':''}>User</option>
                    <option value="va" ${user.role==='va'?'selected':''}>Virtual Assistant</option>
                    <option value="admin" ${user.role==='admin'?'selected':''}>Admin</option>
                </select>
            </div>
            <div><label class="block text-xs font-medium text-gray-400 mb-1">Status</label>
                <select name="is_active" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="1" ${user.is_active?'selected':''}>Active</option>
                    <option value="0" ${!user.is_active?'selected':''}>Inactive</option>
                </select>
            </div>
            <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90"><i class="fas fa-save mr-2"></i>Save Changes</button>
        </form>`;
        document.getElementById('edit-user-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            const r = await api('update_user', data);
            if (r.success) { toast('User updated'); closeModal('edit-user-modal'); loadUsers(); }
            else toast(r.message || 'Failed', 'error');
        });
    };

    window.toggleUserActive = async function(id, newState) {
        const action = newState ? 'activate' : 'deactivate';
        if (!confirm(`Are you sure you want to ${action} this user?`)) return;
        const result = await api('update_user', { user_id: id, is_active: newState });
        if (result.success) { toast(`User ${action}d`); loadUsers(); }
        else toast(result.message || 'Failed', 'error');
    };

    window.deleteUser = async function(id, username) {
        if (!confirm(`Are you sure you want to DELETE user "${username}"? This cannot be undone.`)) return;
        const result = await api('delete_user', { user_id: id });
        if (result.success) { toast('User deleted'); loadUsers(); }
        else toast(result.message || 'Failed', 'error');
    };

    // ==========================================
    // PAGE: VAs
    // ==========================================
    pages.vas = function() {
        pageTitle.textContent = 'Virtual Assistants';
        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 border-b border-white/5 flex items-center justify-between">
                <h3 class="font-semibold">All Virtual Assistants</h3>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                        <th class="px-4 py-3 text-left">VA</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Assigned Users</th>
                        <th class="px-4 py-3 text-left">Joined</th>
                        <th class="px-4 py-3 text-left">Last Login</th>
                        <th class="px-4 py-3 text-left">Actions</th>
                    </tr></thead>
                    <tbody id="vas-table-body"><tr><td colspan="6" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- VA Assignments Modal -->
        <div id="va-assign-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('va-assign-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-lg max-h-[80vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="va-assign-title">VA Assignments</h3>
                        <button onclick="closeModal('va-assign-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="va-assign-body" class="flex-1 overflow-y-auto p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- VA Permissions Modal -->
        <div id="va-permissions-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('va-permissions-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-md">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="va-perms-title"><i class="fas fa-shield-alt mr-2 text-brand-400"></i>VA Permissions</h3>
                        <button onclick="closeModal('va-permissions-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="va-perms-body" class="p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>`;

        loadVAs();
        document.getElementById('vas-search')?.addEventListener('input', debounce(loadVAs, 300));
    };

    async function loadVAs() {
        const search = document.getElementById('vas-search')?.value || '';
        const result = await api('get_users', { role: 'va', search, limit: 50 }, 'GET');
        const tbody = document.getElementById('vas-table-body');
        if (!tbody) return;
        if (!result.success || !result.users?.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-12 text-center text-gray-500">No virtual assistants found</td></tr>`;
            return;
        }
        tbody.innerHTML = result.users.map(u => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02]">
                <td class="px-4 py-3"><div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full gradient-accent flex items-center justify-center text-xs font-bold">${(u.first_name||u.username||'V')[0].toUpperCase()}</div>
                    <div><div class="font-medium">${escapeHtml(u.first_name ? u.first_name + ' ' + (u.last_name||'') : u.username)}</div><div class="text-xs text-gray-500">${escapeHtml(u.email)}</div></div>
                </div></td>
                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${u.is_active ? 'bg-green-500/15 text-green-400' : 'bg-red-500/15 text-red-400'}">${u.is_active ? 'Active' : 'Inactive'}</span></td>
                <td class="px-4 py-3 text-gray-400 text-xs"><button onclick="viewVAAssignments(${u.id}, '${escapeHtml(u.first_name||u.username)}')" class="text-brand-400 hover:underline">View Assignments</button></td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(u.created_at)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(u.last_login)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="editVAPermissions(${u.id}, '${escapeHtml(u.first_name||u.username)}')" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Permissions"><i class="fas fa-shield-alt text-xs"></i></button>
                        <button onclick="viewVAAssignments(${u.id}, '${escapeHtml(u.first_name||u.username)}')" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-purple-400 transition-colors" title="Manage Assignments"><i class="fas fa-user-friends text-xs"></i></button>
                        <button onclick="toggleUserActive(${u.id}, ${u.is_active ? 0 : 1})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-yellow-400 transition-colors" title="${u.is_active ? 'Deactivate' : 'Activate'}"><i class="fas fa-${u.is_active ? 'ban' : 'check-circle'} text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    window.viewVAAssignments = async function(vaId, vaName) {
        openModal('va-assign-modal');
        document.getElementById('va-assign-title').textContent = `${vaName}'s Assignments`;
        const body = document.getElementById('va-assign-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';

        const result = await api('get_va_assignments', { va_id: vaId }, 'GET');
        if (!result.success || !result.users?.length) {
            body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No users assigned to this VA.</div>';
            return;
        }

        body.innerHTML = `
        <div class="space-y-3">
            ${result.users.map(u => `
                <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full gradient-accent flex items-center justify-center text-xs font-bold">${(u.first_name||u.username||'U')[0].toUpperCase()}</div>
                        <div>
                            <div class="text-sm font-medium">${escapeHtml(u.first_name ? u.first_name+' '+(u.last_name||'') : u.username)}</div>
                            <div class="text-xs text-gray-500">${escapeHtml(u.email)}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        ${u.can_edit_templates ? '<span class="px-2 py-0.5 rounded-full text-xs bg-green-500/15 text-green-400">Edit</span>' : ''}
                        ${u.can_view_analytics ? '<span class="px-2 py-0.5 rounded-full text-xs bg-blue-500/15 text-blue-400">Analytics</span>' : ''}
                        <button onclick="removeVAAssignment(${vaId}, ${u.id || u.user_id})" class="p-1 rounded-lg hover:bg-red-500/15 text-gray-400 hover:text-red-400 transition-colors" title="Remove Assignment"><i class="fas fa-times text-xs"></i></button>
                    </div>
                </div>
            `).join('')}
        </div>`;
    };

    window.removeVAAssignment = async function(vaId, userId) {
        if (!confirm('Remove this VA assignment?')) return;
        const result = await api('remove_va_assignment', { va_id: vaId, user_id: userId });
        if (result.success) { toast('Assignment removed'); viewVAAssignments(vaId, ''); }
        else toast(result.message || 'Failed', 'error');
    };

    window.editVAPermissions = async function(vaId, vaName) {
        openModal('va-permissions-modal');
        document.getElementById('va-perms-title').innerHTML = `<i class="fas fa-shield-alt mr-2 text-brand-400"></i>${escapeHtml(vaName)}'s Permissions`;
        const body = document.getElementById('va-perms-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';

        const result = await api('get_va_permissions', { va_id: vaId }, 'GET');
        if (!result.success) { body.innerHTML = '<p class="text-red-400">Failed to load permissions.</p>'; return; }

        const p = result.permissions;
        const toggleRow = (key, label, icon, desc) => {
            const checked = p[key] ? 'checked' : '';
            return `
            <label class="flex items-center justify-between p-3 rounded-xl bg-white/[0.03] hover:bg-white/[0.06] border border-white/5 cursor-pointer transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center"><i class="fas fa-${icon} text-xs text-gray-400"></i></div>
                    <div><div class="text-sm font-medium text-white">${label}</div><div class="text-xs text-gray-500">${desc}</div></div>
                </div>
                <div class="relative">
                    <input type="checkbox" name="${key}" value="1" ${checked} class="sr-only peer va-perm-toggle">
                    <div class="w-10 h-5 bg-white/10 rounded-full peer-checked:bg-brand-500 transition-colors"></div>
                    <div class="absolute left-0.5 top-0.5 w-4 h-4 bg-white rounded-full shadow peer-checked:translate-x-5 transition-transform"></div>
                </div>
            </label>`;
        };

        body.innerHTML = `
        <form id="va-perms-form" class="space-y-3">
            <input type="hidden" name="va_id" value="${vaId}">
            <p class="text-xs text-gray-400 mb-2">Control which pages and features this VA can access in their dashboard.</p>
            ${toggleRow('can_view_leads', 'View Leads', 'crosshairs', 'Access the My Leads page')}
            ${toggleRow('can_edit_leads', 'Edit Leads', 'edit', 'Edit contact info, log calls/emails, and update lead status')}
            ${toggleRow('can_add_leads', 'Add Leads', 'plus-circle', 'Manually add new leads to the CRM')}
            ${toggleRow('can_view_templates', 'View Templates', 'palette', 'Access the Templates page')}
            ${toggleRow('can_edit_templates', 'Edit Templates', 'code', 'Edit user template content')}
            ${toggleRow('can_view_activity', 'View Activity', 'history', 'Access the Activity Log page')}
            ${toggleRow('can_view_calendar', 'View Calendar', 'calendar-alt', 'Access the Calendar page')}
            <div class="flex gap-3 pt-3">
                <button type="submit" class="flex-1 py-2.5 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Permissions</button>
                <button type="button" onclick="closeModal('va-permissions-modal')" class="px-5 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
            </div>
        </form>`;

        document.getElementById('va-perms-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = { va_id: vaId };
            body.querySelectorAll('.va-perm-toggle').forEach(cb => {
                data[cb.name] = cb.checked ? 1 : 0;
            });
            const r = await api('update_va_permissions', data);
            if (r.success) { toast('Permissions saved'); closeModal('va-permissions-modal'); }
            else toast(r.message || 'Failed to save', 'error');
        });
    };

    // ==========================================
    // PAGE: TEMPLATES (with Active Projects tab)
    // ==========================================
    let templatesTab = 'base';

    pages.templates = function() {
        pageTitle.textContent = 'Templates';
        content.innerHTML = `
        <!-- Tab Bar -->
        <div class="flex gap-1 mb-6 bg-surface-900 rounded-xl border border-white/5 p-1 w-fit">
            <button onclick="switchTemplatesTab('base')" id="tab-base" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors ${templatesTab==='base' ? 'gradient-accent text-white' : 'text-gray-400 hover:text-white hover:bg-white/5'}">
                <i class="fas fa-palette mr-1.5"></i>Base Templates
            </button>
            <button onclick="switchTemplatesTab('projects')" id="tab-projects" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors ${templatesTab==='projects' ? 'gradient-accent text-white' : 'text-gray-400 hover:text-white hover:bg-white/5'}">
                <i class="fas fa-project-diagram mr-1.5"></i>Active Projects
            </button>
        </div>

        <div id="templates-tab-content">
            <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
        </div>`;

        if (templatesTab === 'projects') loadActiveProjects();
        else loadTemplates();
    };

    window.switchTemplatesTab = function(tab) {
        templatesTab = tab;
        // Update tab styles
        document.getElementById('tab-base')?.classList.toggle('gradient-accent', tab === 'base');
        document.getElementById('tab-base')?.classList.toggle('text-white', tab === 'base');
        document.getElementById('tab-base')?.classList.toggle('text-gray-400', tab !== 'base');
        document.getElementById('tab-projects')?.classList.toggle('gradient-accent', tab === 'projects');
        document.getElementById('tab-projects')?.classList.toggle('text-white', tab === 'projects');
        document.getElementById('tab-projects')?.classList.toggle('text-gray-400', tab !== 'projects');

        const container = document.getElementById('templates-tab-content');
        if (container) container.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';

        if (tab === 'projects') loadActiveProjects();
        else loadTemplates();
    };

    async function loadTemplates() {
        const result = await api('get_templates', {}, 'GET');
        const container = document.getElementById('templates-tab-content');
        if (!container) return;

        const templates = result.success && result.templates ? result.templates : [];

        // Group templates by base name (e.g., "Legal Excellence - Landing Page" and "Legal Excellence - Full Site" become one group)
        const groupedTemplates = {};
        templates.forEach(t => {
            // Extract base name by removing " - Landing Page", " - Full Site", etc.
            const baseName = t.name.replace(/\s*-\s*(Landing Page|Full Site|Full Website)$/i, '').trim();
            if (!groupedTemplates[baseName]) {
                groupedTemplates[baseName] = {
                    baseName: baseName,
                    industry_name: t.industry_name,
                    thumbnail_url: t.thumbnail_url,
                    is_active: t.is_active,
                    is_featured: t.is_featured,
                    versions: []
                };
            }
            groupedTemplates[baseName].versions.push(t);
            // Update group flags if any version has them
            if (t.is_active) groupedTemplates[baseName].is_active = true;
            if (t.is_featured) groupedTemplates[baseName].is_featured = true;
        });

        const groups = Object.values(groupedTemplates);

        container.innerHTML = `
        <div class="flex items-center justify-between mb-6">
            <p class="text-sm text-gray-400">${groups.length} template group${groups.length !== 1 ? 's' : ''} (${templates.length} total versions)</p>
            <button onclick="openCreateTemplateModal()" class="px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 transition-opacity flex items-center gap-2">
                <i class="fas fa-plus"></i> Create Template
            </button>
        </div>
        ${groups.length === 0 ? '<div class="text-center py-8 text-gray-500">No templates found</div>' :
        `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">${groups.map(g => `
            <div onclick="openTemplateDetailModal('${escapeHtml(g.baseName).replace(/'/g, "\\'")}')"
                 class="rounded-xl border border-white/5 overflow-hidden bg-white/[0.02] hover:bg-white/[0.04] hover:border-brand-500/30 transition-all cursor-pointer group">
                <div class="h-40 bg-gradient-to-br from-brand-500/20 to-purple-500/20 flex items-center justify-center relative">
                    ${g.thumbnail_url ? `<img src="${escapeHtml(g.thumbnail_url)}" class="w-full h-full object-cover">` : `<i class="fas fa-palette text-4xl text-brand-400/50"></i>`}
                    <div class="absolute top-2 right-2 px-2 py-1 rounded-lg bg-black/50 text-xs text-white font-medium">
                        ${g.versions.length} version${g.versions.length !== 1 ? 's' : ''}
                    </div>
                    <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors flex items-center justify-center opacity-0 group-hover:opacity-100">
                        <span class="px-3 py-1.5 rounded-lg bg-white/20 text-white text-sm font-medium backdrop-blur-sm"><i class="fas fa-eye mr-1.5"></i>View Details</span>
                    </div>
                </div>
                <div class="p-4">
                    <h4 class="font-bold mb-1">${escapeHtml(g.baseName)}</h4>
                    <p class="text-xs text-gray-400 mb-2">${escapeHtml(g.industry_name || '')}</p>
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium ${g.is_active ? 'bg-green-500/15 text-green-400' : 'bg-gray-500/15 text-gray-400'}">${g.is_active ? 'Active' : 'Inactive'}</span>
                        ${g.is_featured ? '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-500/15 text-yellow-400">Featured</span>' : ''}
                    </div>
                </div>
            </div>
        `).join('')}</div>`}

        <!-- Create Base Template Modal -->
        <div id="create-template-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('create-template-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-lg max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-palette mr-2 text-brand-400"></i>Create Base Template</h3>
                        <button onclick="closeModal('create-template-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <form id="create-template-form" class="flex-1 overflow-y-auto p-6 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Template Name *</label>
                                <input name="name" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="e.g. Legal Excellence" oninput="document.querySelector('#create-template-form [name=slug]').value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Slug *</label>
                                <input name="slug" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 font-mono" placeholder="e.g. lawyers">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Industry *</label>
                                <select name="industry_id" id="ct-industry-select" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="">Select Industry...</option>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Description</label>
                                <textarea name="description" rows="2" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Brief description of this template"></textarea>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Thumbnail URL</label>
                                <input name="thumbnail_url" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="https://...">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Default Colors (JSON)</label>
                                <textarea name="default_colors" rows="2" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none font-mono text-xs" placeholder='{"primary":"#1e3a8a","secondary":"#3730a3","accent":"#b8860b"}'></textarea>
                            </div>
                            <div class="col-span-2 flex items-center gap-3">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_featured" value="1" class="rounded border-white/20 bg-white/5 text-brand-500 focus:ring-brand-500">
                                    <span class="text-sm text-gray-300">Featured template</span>
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-plus mr-2"></i>Create Template</button>
                    </form>
                </div>
            </div>
        </div>`;
    }

    window.openCreateTemplateModal = async function() {
        openModal('create-template-modal');
        const sel = document.getElementById('ct-industry-select');
        if (sel && sel.options.length <= 1) {
            const r = await api('get_industries', {}, 'GET');
            if (r.success && r.industries) {
                r.industries.forEach(i => {
                    const opt = document.createElement('option');
                    opt.value = i.id;
                    opt.textContent = i.name;
                    sel.appendChild(opt);
                });
            }
        }
        const form = document.getElementById('create-template-form');
        if (form) { form.removeEventListener('submit', handleCreateTemplate); form.addEventListener('submit', handleCreateTemplate); }
    };

    async function handleCreateTemplate(e) {
        e.preventDefault();
        const fd = new FormData(e.target);
        const data = Object.fromEntries(fd);
        // Checkbox → int
        data.is_featured = data.is_featured ? 1 : 0;
        // base_content defaults to empty JSON
        data.base_content = '{}';
        // default_colors must be valid JSON or null
        if (data.default_colors) {
            try { JSON.parse(data.default_colors); } catch { toast('Invalid colors JSON', 'error'); return; }
        } else {
            data.default_colors = null;
        }

        const result = await api('create_template', data);
        if (result.success) {
            toast('Template created');
            closeModal('create-template-modal');
            e.target.reset();
            loadTemplates();
        } else {
            toast(result.message || 'Failed to create template', 'error');
        }
    }

    // Store templates globally for modal access
    let _cachedTemplates = [];

    window.openTemplateDetailModal = async function(baseName) {
        // Fetch templates if not cached
        if (_cachedTemplates.length === 0) {
            const result = await api('get_templates', {}, 'GET');
            _cachedTemplates = result.success && result.templates ? result.templates : [];
        }

        // Find all versions matching this base name
        const versions = _cachedTemplates.filter(t => {
            const tBaseName = t.name.replace(/\s*-\s*(Landing Page|Full Site|Full Website)$/i, '').trim();
            return tBaseName === baseName;
        });

        if (versions.length === 0) {
            toast('Template not found', 'error');
            return;
        }

        // Create modal if it doesn't exist
        let modal = document.getElementById('template-detail-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'template-detail-modal';
            modal.className = 'fixed inset-0 z-50 hidden';
            modal.innerHTML = `
                <div class="modal-overlay absolute inset-0" onclick="closeModal('template-detail-modal')"></div>
                <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                    <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
                        <div class="p-6 border-b border-white/5 flex items-center justify-between">
                            <h3 class="text-lg font-bold" id="template-detail-title"><i class="fas fa-palette mr-2 text-brand-400"></i>Template Details</h3>
                            <button onclick="closeModal('template-detail-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                        </div>
                        <div id="template-detail-body" class="flex-1 overflow-y-auto p-6"></div>
                    </div>
                </div>`;
            document.body.appendChild(modal);
        }

        // Populate modal
        document.getElementById('template-detail-title').innerHTML = `<i class="fas fa-palette mr-2 text-brand-400"></i>${escapeHtml(baseName)}`;
        
        const body = document.getElementById('template-detail-body');
        const firstVersion = versions[0];
        
        body.innerHTML = `
        <div class="space-y-6">
            <!-- Template Header -->
            <div class="flex gap-4">
                <div class="w-32 h-24 rounded-xl bg-gradient-to-br from-brand-500/20 to-purple-500/20 flex items-center justify-center overflow-hidden shrink-0">
                    ${firstVersion.thumbnail_url ? `<img src="${escapeHtml(firstVersion.thumbnail_url)}" class="w-full h-full object-cover">` : `<i class="fas fa-palette text-2xl text-brand-400/50"></i>`}
                </div>
                <div class="flex-1">
                    <h4 class="text-xl font-bold mb-1">${escapeHtml(baseName)}</h4>
                    <p class="text-sm text-gray-400 mb-2">${escapeHtml(firstVersion.industry_name || 'No industry')}</p>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium ${firstVersion.is_active ? 'bg-green-500/15 text-green-400' : 'bg-gray-500/15 text-gray-400'}">${firstVersion.is_active ? 'Active' : 'Inactive'}</span>
                        ${firstVersion.is_featured ? '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-500/15 text-yellow-400">Featured</span>' : ''}
                    </div>
                </div>
            </div>

            ${firstVersion.description ? `<p class="text-sm text-gray-300">${escapeHtml(firstVersion.description)}</p>` : ''}

            <!-- Template Versions -->
            <div>
                <h5 class="text-sm font-semibold text-gray-400 mb-3">Available Versions (${versions.length})</h5>
                <div class="space-y-3">
                    ${versions.map(v => {
                        const versionType = v.name.match(/-\s*(Landing Page|Full Site|Full Website)$/i)?.[1] || 'Standard';
                        const typeIcon = versionType.toLowerCase().includes('landing') ? 'fa-file-alt' : 'fa-globe';
                        return `
                        <div class="p-4 rounded-xl bg-white/5 border border-white/10 hover:border-brand-500/30 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-brand-500/20 flex items-center justify-center">
                                        <i class="fas ${typeIcon} text-brand-400"></i>
                                    </div>
                                    <div>
                                        <div class="font-medium text-white">${escapeHtml(v.name)}</div>
                                        <div class="text-xs text-gray-500">ID: ${v.id} · Slug: ${escapeHtml(v.slug)}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="/templates/${escapeHtml(v.slug)}/preview" target="_blank" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-gray-300 text-xs font-medium transition-colors">
                                        <i class="fas fa-eye mr-1"></i>Preview
                                    </a>
                                    <button onclick="editBaseTemplate(${v.id})" class="px-3 py-1.5 rounded-lg bg-brand-500/20 hover:bg-brand-500/30 text-brand-400 text-xs font-medium transition-colors">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    }).join('')}
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="border-t border-white/5 pt-4">
                <h5 class="text-sm font-semibold text-gray-400 mb-3">Quick Actions</h5>
                <div class="flex flex-wrap gap-2">
                    <button onclick="closeModal('template-detail-modal'); openCreateUserTemplateModal()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-brand-500 to-purple-500 text-white text-sm font-medium hover:opacity-90 transition-opacity">
                        <i class="fas fa-user-plus mr-1.5"></i>Create User Template
                    </button>
                    <button onclick="duplicateTemplateGroup('${escapeHtml(baseName).replace(/'/g, "\\'")}')" class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-gray-300 text-sm font-medium transition-colors">
                        <i class="fas fa-copy mr-1.5"></i>Duplicate Group
                    </button>
                </div>
            </div>
        </div>`;

        openModal('template-detail-modal');
    };

    window.editBaseTemplate = async function(templateId) {
        closeModal('template-detail-modal');
        // For now, show a toast - full base template editing can be added later
        toast('Base template editing coming soon. Use "Create User Template" to customize for a user.', 'info');
    };

    window.duplicateTemplateGroup = async function(baseName) {
        toast('Template duplication coming soon', 'info');
    };

    // Cache all templates for filtering
    let _allTemplates = [];

    window.openCreateUserTemplateModal = async function() {
        openModal('create-user-template-modal');
        // Populate user dropdown with real users + prospects
        const userSel = document.getElementById('cut-user-select');
        if (userSel && userSel.options.length <= 1) {
            // Fetch real users
            const usersRes = await api('get_users', { role: 'user' }, 'GET');
            if (usersRes.success && usersRes.users && usersRes.users.length) {
                const grp = document.createElement('optgroup');
                grp.label = 'Users';
                usersRes.users.forEach(u => {
                    const opt = document.createElement('option');
                    opt.value = u.id;
                    opt.textContent = (u.first_name ? u.first_name + ' ' + (u.last_name || '') : u.username).trim() + ' (' + u.email + ')';
                    grp.appendChild(opt);
                });
                userSel.appendChild(grp);
            }
            // Fetch prospects (leads with needs_template / proposal_sent)
            const prospectsRes = await api('get_prospects', {}, 'GET');
            if (prospectsRes.success && prospectsRes.prospects && prospectsRes.prospects.length) {
                const grp = document.createElement('optgroup');
                grp.label = 'Prospects';
                prospectsRes.prospects.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = 'prospect_' + p.id;
                    opt.textContent = escapeHtml(p.business_name || 'Unnamed Lead') + (p.username ? ' (@' + p.username + ')' : '') + ' — ' + (p.lead_status || '').replace(/_/g, ' ');
                    grp.appendChild(opt);
                });
                if (grp.children.length) userSel.appendChild(grp);
            }
        }
        
        // Fetch and cache all templates
        if (_allTemplates.length === 0) {
            const r = await api('get_templates', {}, 'GET');
            if (r.success && r.templates) {
                _allTemplates = r.templates;
            }
        }
        
        // Populate template dropdown based on selected type
        filterTemplatesByType();
        
        // Add template type change listener
        document.querySelectorAll('input[name="template_type"]').forEach(radio => {
            radio.addEventListener('change', filterTemplatesByType);
        });
        
        const form = document.getElementById('create-user-template-form');
        if (form) { form.removeEventListener('submit', handleCreateUserTemplate); form.addEventListener('submit', handleCreateUserTemplate); }
    };

    function filterTemplatesByType() {
        const tplSel = document.getElementById('cut-template-select');
        if (!tplSel) return;
        
        // Clear existing options except first
        tplSel.innerHTML = '<option value="">Select Template...</option>';
        
        // Deduplicate templates by name - show only one entry per unique name
        // This handles cases where same template exists as both landing-page and full-site
        const seenNames = new Set();
        const uniqueTemplates = _allTemplates.filter(t => {
            if (seenNames.has(t.name)) return false;
            seenNames.add(t.name);
            return true;
        });
        
        // Show deduplicated templates with just their name
        uniqueTemplates.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t.id;
            opt.textContent = t.name;
            tplSel.appendChild(opt);
        });
    }

    // Store AI-generated content for applying to form
    let _aiGeneratedContent = {};

    async function handleCreateUserTemplate(e) {
        e.preventDefault();
        const fd = new FormData(e.target);
        let userId = fd.get('user_id');
        const templateId = fd.get('template_id');
        const templateType = fd.get('template_type') || 'landing-page';
        const slug = fd.get('slug') || 'home';

        if (!userId || !templateId) { toast('Please select a user/prospect and template', 'warning'); return; }

        // Fetch the base template content to seed the template
        const tplResult = await api('get_template', { id: templateId }, 'GET');
        let baseContent = tplResult.success && tplResult.template ? (tplResult.template.base_content || {}) : {};
        
        // Merge AI-generated content if available (prefer MakeItForMe instance data)
        if (window._mifmInstance) {
            const raw = window._mifmInstance.getData();
            const unpacked = window._mifmInstance.unpackArrayFields(raw);
            const mifmData = { ...raw, ...unpacked };
            // Convert dot-notation keys into nested object for JSON storage
            for (const [path, value] of Object.entries(mifmData)) {
                if (path.startsWith('_') || (!value && value !== 0)) continue;
                const keys = path.split('.');
                let obj = baseContent;
                for (let i = 0; i < keys.length - 1; i++) {
                    if (!obj[keys[i]] || typeof obj[keys[i]] !== 'object') obj[keys[i]] = {};
                    obj = obj[keys[i]];
                }
                obj[keys[keys.length - 1]] = value;
            }
        } else if (Object.keys(_aiGeneratedContent).length > 0) {
            baseContent = { ...baseContent, ..._aiGeneratedContent };
        }
        const contentJson = JSON.stringify(baseContent);

        // Check if this is a prospect (starts with 'prospect_')
        if (typeof userId === 'string' && userId.startsWith('prospect_')) {
            const prospectId = parseInt(userId.replace('prospect_', ''));
            
            // Save to prospect_previews table
            const result = await api('save_prospect_preview', {
                prospect_id: prospectId,
                template_id: templateId,
                preview_content: contentJson,
                template_type: templateType
            });

            if (result.success) {
                toast('Prospect preview created! Opening editor...');
                closeModal('create-user-template-modal');
                e.target.reset();
                _aiGeneratedContent = {};
                window._mifmInstance = null;
                // Open the edit modal for the prospect preview
                editProspectPreview(prospectId);
            } else {
                toast(result.message || 'Failed to create prospect preview', 'error');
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
                toast('User template created! Opening editor...');
                closeModal('create-user-template-modal');
                e.target.reset();
                _aiGeneratedContent = {};
                window._mifmInstance = null;
                // Open the edit modal for the user template
                editActiveProject(parseInt(userId), parseInt(templateId), slug);
            } else {
                toast(result.message || 'Failed to create user template', 'error');
            }
        }
    }

    // ==========================================
    // AI CHATBOT FUNCTIONS (Make It For Me)
    // ==========================================
    const industryPresets = {
        lawyers: {
            meta: { business_name: 'Smith & Associates Law Firm', tagline: 'Justice You Can Trust' },
            branding: { primary_color: '#1e3a8a', secondary_color: '#3730a3', accent_color: '#b8860b' },
            hero: { headline: 'Expert Legal Representation You Can Trust', subheadline: 'Delivering exceptional legal services with integrity' },
            services: { items: [
                { icon: 'fas fa-gavel', title: 'Criminal Defense', description: 'Aggressive defense for all criminal charges' },
                { icon: 'fas fa-home', title: 'Real Estate Law', description: 'Complete real estate legal services' },
                { icon: 'fas fa-briefcase', title: 'Business Law', description: 'Comprehensive business legal services' }
            ]}
        },
        beauty: {
            meta: { business_name: 'Luxe Beauty Studio', tagline: 'Where Beauty Meets Excellence' },
            branding: { primary_color: '#be185d', secondary_color: '#9d174d', accent_color: '#fbbf24' },
            hero: { headline: 'Discover Your Natural Beauty', subheadline: 'Premium beauty services tailored just for you' },
            services: { items: [
                { icon: 'fas fa-cut', title: 'Hair Styling', description: 'Expert cuts, colors, and treatments' },
                { icon: 'fas fa-spa', title: 'Skincare', description: 'Rejuvenating facials and treatments' },
                { icon: 'fas fa-hand-sparkles', title: 'Nail Services', description: 'Manicures, pedicures, and nail art' }
            ]}
        },
        hvac: {
            meta: { business_name: 'Comfort Air Solutions', tagline: 'Your Comfort is Our Priority' },
            branding: { primary_color: '#0369a1', secondary_color: '#0284c7', accent_color: '#f97316' },
            hero: { headline: 'Professional HVAC Services', subheadline: 'Keeping your home comfortable year-round' },
            services: { items: [
                { icon: 'fas fa-snowflake', title: 'AC Installation', description: 'Expert air conditioning installation' },
                { icon: 'fas fa-fire', title: 'Heating Services', description: 'Furnace repair and maintenance' },
                { icon: 'fas fa-wind', title: 'Air Quality', description: 'Indoor air quality solutions' }
            ]}
        }
    };

    window.openMakeItForMeCreate = function() {
        openModal('make-it-for-me-modal');
        if (!window._mifmInstance) {
            const chatContainer = document.getElementById('ai-chat-container');
            if (chatContainer) chatContainer.innerHTML = '';
            window._mifmInstance = new window.MakeItForMe({
                chatContainer: document.getElementById('ai-chat-container'),
                inputField: document.getElementById('ai-input'),
                sendButton: document.getElementById('ai-send-btn')
            });
        }
    };

    window.openMakeItForMe = function(userId, templateId) {
        window._mifmUserId = userId;
        window._mifmTemplateId = templateId;
        openMakeItForMeCreate();
    };

    window.sendAIMessage = function() {
        // When MakeItForMe instance exists, init() already bound its own click/keypress
        // listeners to the send button, so this is a no-op to prevent double processing.
        if (window._mifmInstance) return;
        // Fallback: if instance doesn't exist yet, create it
        openMakeItForMeCreate();
    };

    function parseBusinessDescription(text) {
        const lower = text.toLowerCase();
        let result = {
            meta: { business_name: '', tagline: '' },
            branding: { primary_color: '#6366f1', secondary_color: '#8b5cf6', accent_color: '#f59e0b' },
            hero: { headline: '', subheadline: '', email: '' },
            about: { name: '', title: '', bio: '' },
            contact: { phone: '', email: '', address_1: '', address_2: '', hours: '' }
        };

        // 1. Extract business name — LLC/Inc/Group pattern first
        const llcPattern = /([A-Z][a-zA-Z&'.-]+(?:\s+[A-Z][a-zA-Z&'.-]+){0,4})(?:,?\s*)(LLC|L\.?L\.?C\.?|Inc\.?|Corp\.?|Corporation|Co\.?|Company|P\.?C\.?|P\.?A\.?|LLP|PLLC)/gi;
        let llcMatch;
        const llcCandidates = [];
        while ((llcMatch = llcPattern.exec(text)) !== null) {
            const fullName = (llcMatch[1].trim() + ', ' + llcMatch[2]).replace(/,\s*,/g, ',');
            if (fullName.split(/\s+/).length <= 6) {
                llcCandidates.push({ name: fullName, index: llcMatch.index });
            }
        }
        if (llcCandidates.length > 0) {
            llcCandidates.sort((a, b) => {
                const aPen = a.name.split(/\s+/).length > 6 ? 5000 : 0;
                const bPen = b.name.split(/\s+/).length > 6 ? 5000 : 0;
                return (a.index + aPen) - (b.index + bPen);
            });
            result.meta.business_name = llcCandidates[0].name;
        }

        // "X Law" / "X Law Firm" pattern
        if (!result.meta.business_name) {
            const lawPattern = /([A-Z][a-zA-Z&'.-]+(?:\s+[A-Z][a-zA-Z&'.-]+){0,3})\s+(Law(?:\s+(?:Firm|Group|Office|Practice))?)/g;
            const skipPrefixes = ['bankruptcy', 'real estate', 'criminal', 'family', 'corporate', 'business', 'employment', 'immigration', 'tax', 'estate', 'personal injury'];
            let lawMatch;
            while ((lawMatch = lawPattern.exec(text)) !== null) {
                const prefix = lawMatch[1].trim().toLowerCase();
                if (skipPrefixes.some(s => prefix === s || prefix.endsWith(' ' + s))) continue;
                const fullName = lawMatch[1].trim() + ' ' + lawMatch[2].trim();
                if (fullName.split(/\s+/).length <= 5) {
                    result.meta.business_name = fullName;
                    break;
                }
            }
        }

        // Trigger phrases fallback
        if (!result.meta.business_name) {
            const triggers = ["i'm ", "im ", "i am ", "we are ", "we're ", "my business is ", "my company is ", "called ", "named "];
            for (const trigger of triggers) {
                const idx = lower.indexOf(trigger);
                if (idx === -1) continue;
                const after = text.substring(idx + trigger.length).trim();
                const m = after.match(/^([A-Z][a-zA-Z&'.\-]+(?:\s+[A-Z][a-zA-Z&'.\-]+){0,4})/);
                if (m) { result.meta.business_name = m[1].trim().replace(/[.,]+$/, ''); break; }
            }
        }

        // 2. Phone number
        const phoneMatch = text.match(/(?:p\s+)?\+?1?[-.\s]?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/);
        if (phoneMatch) {
            const digits = phoneMatch[0].replace(/\D/g, '');
            const d = digits.length === 11 ? digits.slice(1) : digits;
            if (d.length === 10) result.contact.phone = `(${d.slice(0,3)}) ${d.slice(3,6)}-${d.slice(6)}`;
        }

        // 3. Email
        const emailMatch = text.match(/([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/i);
        if (emailMatch) { result.contact.email = emailMatch[1]; result.hero.email = emailMatch[1]; }

        // 4. Street address
        const addrMatch = text.match(/(\d{1,6}\s+[A-Z][a-zA-Z\s.]+(?:Street|St|Avenue|Ave|Boulevard|Blvd|Drive|Dr|Road|Rd|Lane|Ln|Way|Highway|Hwy|Court|Ct|Place|Pl|Circle|Cir|Trail|Trl|Parkway|Pkwy)[.,]?\s*(?:(?:Suite|Ste|Apt|Unit|#)\s*\w+)?)/i);
        if (addrMatch) {
            result.contact.address_1 = addrMatch[1].trim().replace(/[.,]+$/, '');
        } else {
            const suiteMatch = text.match(/(\d{1,6}\s+[A-Z][a-zA-Z\s.,]+(?:Suite|Ste|Apt|Unit|#)\s*\w+)/i);
            if (suiteMatch) result.contact.address_1 = suiteMatch[1].trim().replace(/[.,]+$/, '');
        }

        // 5. City, State
        const locationMatch = text.match(/([A-Z][a-zA-Z\s]{2,20}),\s*(Alabama|Alaska|Arizona|Arkansas|California|Colorado|Connecticut|Delaware|Florida|Georgia|Hawaii|Idaho|Illinois|Indiana|Iowa|Kansas|Kentucky|Louisiana|Maine|Maryland|Massachusetts|Michigan|Minnesota|Mississippi|Missouri|Montana|Nebraska|Nevada|New Hampshire|New Jersey|New Mexico|New York|North Carolina|North Dakota|Ohio|Oklahoma|Oregon|Pennsylvania|Rhode Island|South Carolina|South Dakota|Tennessee|Texas|Utah|Vermont|Virginia|Washington|West Virginia|Wisconsin|Wyoming|AL|AK|AZ|AR|CA|CO|CT|DE|FL|GA|HI|ID|IL|IN|IA|KS|KY|LA|ME|MD|MA|MI|MN|MS|MO|MT|NE|NV|NH|NJ|NM|NY|NC|ND|OH|OK|OR|PA|RI|SC|SD|TN|TX|UT|VT|VA|WA|WV|WI|WY)\b/i);
        if (locationMatch) {
            result.contact.address_2 = locationMatch[1].trim() + ', ' + locationMatch[2].trim();
        }

        // 6. Person name
        const namePattern = /([A-Z][a-z]{1,15})\s+([A-Z][a-z]{1,20})/g;
        let nameMatch2;
        const names = [];
        const skipNames = ['Real Estate', 'Law Firm', 'Law Group', 'Metro Atlanta', 'North Fulton', 'South Carolina', 'North Carolina', 'New York', 'New Jersey'];
        while ((nameMatch2 = namePattern.exec(text)) !== null) {
            const full = nameMatch2[1] + ' ' + nameMatch2[2];
            if (!skipNames.includes(full)) names.push({ name: full, index: nameMatch2.index });
        }
        if (names.length > 0) {
            const nearLaw = names.filter(n => {
                const ctx = text.substring(Math.max(0, n.index - 50), n.index + n.name.length + 50).toLowerCase();
                return ctx.includes('attorney') || ctx.includes('lawyer') || ctx.includes('practiced') || ctx.includes('owner') || ctx.includes('founder');
            });
            result.about.name = (nearLaw[0] || names[0]).name;
        }

        // 7. Title/profession
        if (lower.includes('attorney') || lower.includes('lawyer')) result.about.title = 'Attorney';
        else if (lower.includes('stylist')) result.about.title = 'Stylist';
        else if (lower.includes('therapist')) result.about.title = 'Therapist';
        else if (lower.includes('technician')) result.about.title = 'Technician';
        else if (lower.includes('owner')) result.about.title = 'Owner';

        // 8. Years of experience
        const yearsMatch = text.match(/(?:over\s+)?(\d+)\+?\s*years?\b/i);
        let years = null;
        if (yearsMatch) years = parseInt(yearsMatch[1]);

        // 9. Bio (first 2-3 descriptive sentences)
        const sentences = text.match(/[^.!?]+[.!?]+/g);
        if (sentences) {
            const bioSentences = sentences.filter(s => {
                const t = s.trim();
                return t.length >= 30 && !/\d{3}[-.\s]?\d{3}[-.\s]?\d{4}/.test(t) && !/@/.test(t);
            });
            if (bioSentences.length > 0) result.about.bio = bioSentences.slice(0, 3).join(' ').trim();
        }

        // 10. Tagline from quotes
        const quoteMatch = text.match(/["']([^"']{10,80})["']/);
        if (quoteMatch) { result.meta.tagline = quoteMatch[1].trim(); result.hero.tagline = quoteMatch[1].trim(); }

        // 11. Hours
        const hoursMatch = text.match(/(?:mon(?:day)?[\s-]*(?:through|thru|to|-)?\s*fri(?:day)?)[:\s]+([\d:]+\s*(?:am|pm)\s*(?:to|-)\s*[\d:]+\s*(?:am|pm))/i);
        if (hoursMatch) result.contact.hours = 'Mon-Fri: ' + hoursMatch[1].replace(/\s+/g, '').replace(/to/i, '-').toUpperCase();

        // 12. Industry detection
        let industry = null;
        const industryScores = {
            lawyers: ['law', 'legal', 'attorney', 'lawyer', 'firm', 'court', 'justice', 'closing', 'closings', 'title search', 'settlement', 'refinance'],
            beauty: ['beauty', 'salon', 'spa', 'hair', 'nails', 'facial', 'skincare', 'lash', 'brow', 'waxing', 'stylist'],
            hvac: ['hvac', 'heating', 'cooling', 'air conditioning', 'furnace', 'duct', 'thermostat', 'refrigerant'],
            'criminal-defense': ['criminal', 'defense', 'felony', 'dui', 'prosecutor', 'misdemeanor'],
            'entertainment-law': ['entertainment', 'music', 'copyright', 'trademark', 'licensing', 'royalty'],
            healthcare: ['therapy', 'physical therapy', 'mental health', 'counseling', 'wellness', 'chiropractic'],
            'real-estate': ['realtor', 'real estate agent', 'property management', 'listing', 'buying', 'selling'],
            restaurant: ['restaurant', 'dine-in', 'takeout', 'delivery', 'catering', 'chef', 'menu']
        };
        let bestScore = 0;
        for (const [ind, keywords] of Object.entries(industryScores)) {
            let score = keywords.filter(kw => lower.includes(kw)).length;
            if (score > bestScore) { bestScore = score; industry = ind; }
        }
        // Tiebreaker: if both lawyers and real-estate match, prefer lawyers
        if ((industryScores.lawyers.filter(kw => lower.includes(kw)).length >= 2) &&
            (industryScores['real-estate'].filter(kw => lower.includes(kw)).length >= 2)) {
            industry = 'lawyers';
        }
        if (bestScore < 2) industry = null;

        // Apply industry colors
        const colorSchemes = {
            lawyers: { primary: '#1e3a8a', secondary: '#3730a3', accent: '#b8860b' },
            beauty: { primary: '#be185d', secondary: '#9d174d', accent: '#fbbf24' },
            hvac: { primary: '#0369a1', secondary: '#0284c7', accent: '#f97316' },
            'criminal-defense': { primary: '#1a1a1a', secondary: '#333333', accent: '#ffffff' },
            'entertainment-law': { primary: '#1e3a8a', secondary: '#581c87', accent: '#daa520' },
            healthcare: { primary: '#047857', secondary: '#059669', accent: '#34d399' },
            'real-estate': { primary: '#1e40af', secondary: '#1d4ed8', accent: '#f59e0b' },
            restaurant: { primary: '#991b1b', secondary: '#dc2626', accent: '#fbbf24' }
        };
        if (industry && colorSchemes[industry]) {
            const c = colorSchemes[industry];
            result.branding.primary_color = c.primary;
            result.branding.secondary_color = c.secondary;
            result.branding.accent_color = c.accent;
        }

        // Apply industry headline or fall back to industry preset
        const headlines = {
            lawyers: 'Expert Legal Representation You Can Trust',
            beauty: 'Discover Your Natural Beauty',
            hvac: 'Professional HVAC Services',
            'criminal-defense': 'Aggressive Criminal Defense When You Need It Most',
            'entertainment-law': 'Entertainment Law Excellence',
            healthcare: 'Your Health, Our Priority',
            'real-estate': 'Find Your Dream Home',
            restaurant: 'A Culinary Experience Like No Other'
        };

        // Personalized headline if we have enough data
        if (result.meta.business_name && years && result.contact.address_2) {
            result.hero.headline = `${result.about.title || 'Professional'} Serving ${result.contact.address_2.split(',')[0].trim()}`;
        } else if (industry && headlines[industry]) {
            result.hero.headline = headlines[industry];
        } else {
            result.hero.headline = 'Professional Services You Can Trust';
        }

        // Subheadline
        if (years && result.contact.address_2) {
            result.hero.subheadline = `Over ${years} years of experience serving ${result.contact.address_2}`;
        } else if (result.contact.address_2) {
            result.hero.subheadline = `Serving ${result.contact.address_2} with excellence`;
        } else {
            result.hero.subheadline = 'Delivering exceptional service with integrity and expertise';
        }

        // Also merge from industry preset if we matched one
        if (industry && industryPresets[industry]) {
            const ip = industryPresets[industry];
            if (!result.meta.business_name) result.meta.business_name = ip.meta?.business_name || '';
            if (!result.meta.tagline && ip.meta?.tagline) result.meta.tagline = ip.meta.tagline;
            if (ip.services) result.services = JSON.parse(JSON.stringify(ip.services));
        }

        // Set page title from business name
        if (result.meta.business_name) {
            result.meta.page_title = result.meta.business_name;
        }

        return result;
    }

    window.applyAIPreset = function(industry) {
        if (industryPresets[industry]) {
            _aiGeneratedContent = JSON.parse(JSON.stringify(industryPresets[industry]));
            toast(`Applied ${industry} preset`, 'success');

            // If MakeItForMe instance exists, feed the preset through it
            if (window._mifmInstance) {
                window._mifmInstance.addMessage('assistant', `Applied the **${industry}** preset. Click "Apply & Continue" to proceed.`);
            } else {
                const chatContainer = document.getElementById('ai-chat-container');
                if (chatContainer) {
                    chatContainer.innerHTML += `
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-purple-500/20 flex items-center justify-center shrink-0">
                                <i class="fas fa-robot text-purple-400 text-sm"></i>
                            </div>
                            <div class="flex-1 p-4 rounded-xl bg-white/5">
                                <p class="text-sm text-gray-300">Applied the <strong class="text-brand-400">${industry}</strong> preset. Click "Apply & Continue" to proceed.</p>
                            </div>
                        </div>`;
                    chatContainer.scrollTop = chatContainer.scrollHeight;
                }
            }
        }
    };

    // Helper to set a field value by data-path (shared by applyAIContent and flattenAndApply)
    const setField = (path, value) => {
        if (!value && value !== 0) return;
        const containers = [
            document.getElementById('edit-project-body'),
            document.getElementById('create-user-template-form'),
            document
        ];
        let field = null;
        for (const container of containers) {
            if (!container) continue;
            field = container.querySelector(`[data-path="${path}"]`);
            if (field) break;
        }
        if (!field) return;

        if (field.type === 'checkbox') {
            field.checked = !!value;
        } else if (field.type === 'color') {
            field.value = value;
            const hexInput = field.nextElementSibling || document.querySelector(`[data-path="${path}-hex"]`);
            if (hexInput && hexInput.tagName === 'INPUT' && hexInput.type === 'text') hexInput.value = value;
        } else {
            field.value = value;
        }

        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));

        // Flash animation
        const parent = field.closest('.pb-section-body') || field.closest('div') || field;
        parent.classList.add('field-filling');
        setTimeout(() => parent.classList.remove('field-filling'), 600);
    };

    // Flatten nested content object into dot-notation paths and set each field
    // Now handles arrays: arrays of objects → index notation, arrays of strings → comma join
    const flattenAndApply = (obj, prefix = '') => {
        for (const [key, value] of Object.entries(obj)) {
            const path = prefix ? `${prefix}.${key}` : key;
            if (Array.isArray(value)) {
                value.forEach((item, i) => {
                    if (item && typeof item === 'object') {
                        flattenAndApply(item, `${path}.${i}`);
                    } else if (typeof item === 'string' || typeof item === 'number') {
                        setField(`${path}.${i}`, item);
                    }
                });
                // Also try setting the parent path as a comma-joined string (for single-input lists)
                if (value.length > 0 && typeof value[0] === 'string') {
                    setField(path, value.join(', '));
                }
            } else if (value && typeof value === 'object') {
                flattenAndApply(value, path);
            } else if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
                setField(path, value);
            }
        }
    };

    window.applyAIContent = function() {
        const instance = window._mifmInstance;

        // Primary path: read from MakeItForMe instance
        if (instance) {
            const raw = instance.getData();
            const unpacked = instance.unpackArrayFields(raw);
            const all = { ...raw, ...unpacked };

            for (const [path, value] of Object.entries(all)) {
                if (path.startsWith('_') || (!value && value !== 0)) continue;
                setField(path, value);
            }

            closeModal('make-it-for-me-modal');
            toast('AI content applied to form!', 'success');
            return;
        }

        // Fallback path: use _aiGeneratedContent (from presets or legacy)
        if (Object.keys(_aiGeneratedContent).length === 0) {
            toast('No content generated yet. Describe your business first.', 'warning');
            return;
        }

        flattenAndApply(_aiGeneratedContent);

        closeModal('make-it-for-me-modal');
        toast('AI content applied to form!', 'success');
    };

    async function loadActiveProjects() {
        const result = await api('get_active_projects', {}, 'GET');
        const container = document.getElementById('templates-tab-content');
        if (!container) return;

        const projects = result.success && result.projects ? result.projects : [];

        container.innerHTML = `
        <div class="flex items-center justify-between mb-6">
            <p class="text-sm text-gray-400">${projects.length} active project${projects.length !== 1 ? 's' : ''}</p>
            <button onclick="openCreateUserTemplateModal()" class="px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 transition-opacity flex items-center gap-2">
                <i class="fas fa-plus"></i> Create User Template
            </button>
        </div>
        ${projects.length === 0 ? '<div class="text-center py-8 text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No active projects. Use "Create User Template" to get started.</div>' : `
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                            <th class="px-4 py-3 text-left font-medium">User</th>
                            <th class="px-4 py-3 text-left font-medium">Template</th>
                            <th class="px-4 py-3 text-left font-medium">Slug</th>
                            <th class="px-4 py-3 text-left font-medium">Industry</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Last Updated</th>
                            <th class="px-4 py-3 text-left font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${projects.map(p => `
                            <tr class="border-t border-white/5 hover:bg-white/[0.02] transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full ${p.source_type === 'prospect_preview' ? 'bg-amber-500/20' : 'gradient-accent'} flex items-center justify-center text-xs font-bold">${(p.first_name || p.username || '?')[0].toUpperCase()}</div>
                                        <div>
                                            <div class="font-medium">${escapeHtml(p.first_name ? p.first_name + ' ' + (p.last_name||'') : p.username)}${p.source_type === 'prospect_preview' ? ' <span class="text-xs text-amber-400">(Prospect)</span>' : ''}</div>
                                            <div class="text-xs text-gray-500">${escapeHtml(p.source_type === 'prospect_preview' ? (p.email || p.username) : (p.business_name || p.email))}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-medium text-white">${escapeHtml(p.template_name)}</td>
                                <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-mono bg-white/5 text-gray-300">/${escapeHtml(p.page_slug || 'home')}</span></td>
                                <td class="px-4 py-3 text-gray-400 text-xs">${escapeHtml(p.industry_name || '—')}</td>
                                <td class="px-4 py-3">${statusBadge(p.status)}</td>
                                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(p.updated_at)}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1">
                                        ${p.source_type === 'prospect_preview' 
                                            ? `<button onclick="editProspectPreview(${p.prospect_id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-amber-400 transition-colors" title="Edit Preview"><i class="fas fa-edit text-xs"></i></button>
                                               <a href="https://sales.kfdigitals.com/${escapeHtml(p.username)}" target="_blank" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-green-400 transition-colors" title="View Preview"><i class="fas fa-external-link-alt text-xs"></i></a>`
                                            : `<button onclick="editActiveProject(${p.user_id}, ${p.template_id}, '${escapeHtml(p.page_slug || 'home')}')" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Edit Project"><i class="fas fa-edit text-xs"></i></button>
                                               ${p.status === 'published' ? `<a href="https://sales.kfdigitals.com/${escapeHtml(p.username)}${p.page_slug && p.page_slug !== 'home' ? '/' + escapeHtml(p.page_slug) : ''}" target="_blank" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-green-400 transition-colors" title="View Live"><i class="fas fa-external-link-alt text-xs"></i></a>` : ''}`
                                        }
                                    </div>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>`}

        <!-- Create User Template Modal -->
        <div id="create-user-template-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('create-user-template-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-lg max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-project-diagram mr-2 text-brand-400"></i>Create User Template</h3>
                        <button onclick="closeModal('create-user-template-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-6 space-y-4">

                        <form id="create-user-template-form" class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">User / Prospect *</label>
                                <select name="user_id" id="cut-user-select" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="">Select User or Prospect...</option>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">Prospects will save to preview system; Users save to live templates</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Base Template *</label>
                                <select name="template_id" id="cut-template-select" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                                    <option value="">Select Template...</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-400 mb-1">Page Slug</label>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm text-gray-500">/</span>
                                    <input name="slug" value="home" class="flex-1 px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white font-mono placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="home">
                                </div>
                                <p class="text-xs text-gray-500 mt-1">First page should always be <code class="text-brand-400">home</code>.</p>
                            </div>
                            <button type="submit" class="w-full py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-plus mr-2"></i>Create Template</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Make It For Me AI Modal -->
        <div id="make-it-for-me-modal" class="fixed inset-0 z-[60] hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('make-it-for-me-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h3>
                        <button onclick="closeModal('make-it-for-me-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="flex-1 overflow-hidden flex flex-col">
                        <div id="ai-chat-container" class="flex-1 overflow-y-auto p-6 space-y-4">
                            <!-- Chat messages will appear here -->
                        </div>
                        <div class="p-4 border-t border-white/5">
                            <div class="flex gap-3">
                                <textarea id="ai-input" rows="2" placeholder="Describe your business... e.g. 'I'm a criminal defense attorney in Atlanta with 15 years of experience'" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500 resize-none"></textarea>
                                <button id="ai-send-btn" onclick="sendAIMessage()" class="px-4 py-3 rounded-xl bg-purple-500 hover:bg-purple-600 text-white font-bold transition-colors">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                            <div class="flex items-center justify-between mt-3">
                                <div class="flex gap-2">
                                    <button onclick="applyAIPreset('lawyers')" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-xs text-gray-400 transition-colors">Legal</button>
                                    <button onclick="applyAIPreset('beauty')" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-xs text-gray-400 transition-colors">Beauty</button>
                                    <button onclick="applyAIPreset('hvac')" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-xs text-gray-400 transition-colors">HVAC</button>
                                </div>
                                <button onclick="applyAIContent()" class="px-4 py-2 rounded-xl gradient-accent text-white text-sm font-bold hover:opacity-90 transition-opacity">
                                    <i class="fas fa-check mr-1.5"></i>Apply & Continue
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Active Project Modal -->
        <div id="edit-project-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('edit-project-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="edit-project-title"><i class="fas fa-project-diagram mr-2 text-brand-400"></i>Edit Project</h3>
                        <button onclick="closeModal('edit-project-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="edit-project-body" class="flex-1 overflow-y-auto p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>`;
    }

    // -- Collapsible Section Helper --
    function pbSection(title, icon, contentHtml, open = false, fullSiteOnly = false) {
        const id = 'pb-' + title.toLowerCase().replace(/[^a-z0-9]/g, '-');
        const badge = fullSiteOnly ? '<span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded ml-2">Full Site Only</span>' : '';
        return `
        <div class="pb-section rounded-xl border ${fullSiteOnly ? 'border-purple-500/20' : 'border-white/5'} overflow-hidden" id="${id}" data-full-site-only="${fullSiteOnly}">
            <button type="button" onclick="togglePbSection('${id}')" class="w-full flex items-center justify-between p-4 bg-white/[0.03] hover:bg-white/[0.06] transition-colors text-left">
                <span class="flex items-center gap-2 text-sm font-semibold text-white"><i class="fas fa-${icon} ${fullSiteOnly ? 'text-purple-400' : 'text-brand-400'} text-xs"></i>${escapeHtml(title)}${badge}</span>
                <i class="fas fa-chevron-down text-xs text-gray-500 pb-chevron transition-transform ${open ? 'rotate-180' : ''}"></i>
            </button>
            <div class="pb-section-body p-4 space-y-3 ${open ? '' : 'hidden'}">
                ${contentHtml}
            </div>
        </div>`;
    }

    function pbField(label, path, value, type = 'text') {
        const v = escapeHtml(value || '');
        if (type === 'textarea') return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><textarea data-path="${path}" rows="3" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none">${v}</textarea></div>`;
        if (type === 'color') return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><div class="flex gap-2 items-center"><input type="color" data-path="${path}" value="${v || '#6366f1'}" class="pf w-10 h-10 rounded-lg border border-white/10 bg-transparent cursor-pointer"><input type="text" data-path="${path}-hex" value="${v || '#6366f1'}" class="w-28 px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white font-mono" oninput="this.previousElementSibling.value=this.value" readonly></div></div>`;
        return `<div><label class="block text-xs font-medium text-gray-400 mb-1">${label}</label><input data-path="${path}" type="${type}" value="${v}" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500"></div>`;
    }

    function getNestedVal(obj, path) {
        return path.split('.').reduce((o, k) => {
            if (!o) return '';
            if (k.match(/^\d+$/)) return o[parseInt(k)] || '';
            return o[k] || '';
        }, obj);
    }

    window.togglePbSection = function(id) {
        const sec = document.getElementById(id);
        if (!sec) return;
        const body = sec.querySelector('.pb-section-body');
        const chev = sec.querySelector('.pb-chevron');
        body.classList.toggle('hidden');
        chev.classList.toggle('rotate-180');
    };

    // ==========================================
    // DYNAMIC TEMPLATE FORM BUILDER
    // ==========================================
    // Reads base_content schema from template and generates form fields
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
        footer: 'Footer & CTA', design: 'Design', cta_primary: 'Primary CTA',
        cta_secondary: 'Secondary CTA'
    };

    function detectFieldType(key, value) {
        const k = key.toLowerCase();
        if (k.includes('color')) return 'color';
        if (k.includes('email')) return 'email';
        if (k.includes('phone') || k.includes('tel')) return 'tel';
        if (k.includes('url') || k.includes('image') || k.includes('logo') || k.includes('website')) return 'url';
        if (k.includes('bio') || k.includes('description') || k.includes('detail') || k.includes('text') || k.includes('css') || k.includes('subheading') || k.includes('subheadline')) return 'textarea';
        if (typeof value === 'boolean' || k.includes('show_')) return 'checkbox';
        if (typeof value === 'number' || k.includes('rating') || k.includes('rate') || k.includes('years') || k.includes('cases')) return 'number';
        return 'text';
    }

    function humanize(key) {
        return key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function buildDynamicForm(baseContent, currentContent, formIdPrefix = 'pb') {
        const g = (path) => {
            const val = getNestedVal(currentContent || {}, path);
            if (Array.isArray(val)) return JSON.stringify(val);
            if (typeof val === 'object' && val !== null) return JSON.stringify(val);
            return val || '';
        };

        let html = '';
        const topKeys = Object.keys(baseContent);
        let isFirst = true;
        
        // Define which sections are full-site only
        const FULL_SITE_ONLY_SECTIONS = ['testimonials', 'stats', 'faq'];
        
        // Define section order: shared sections first, then full-site sections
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
            const sectionVal = baseContent[sectionKey];
            if (sectionVal === null || sectionVal === undefined) continue;

            // Skip template_type key - it's metadata not a form section
            if (sectionKey === 'template_type' || sectionKey === 'user' || sectionKey === 'is_prospect') continue;

            const icon = SECTION_ICONS[sectionKey] || 'cog';
            const label = SECTION_LABELS[sectionKey] || humanize(sectionKey);
            const isFullSiteOnly = FULL_SITE_ONLY_SECTIONS.includes(sectionKey);

            // If value is a simple primitive, render as a standalone field
            if (typeof sectionVal !== 'object') {
                html += pbField(label, sectionKey, g(sectionKey), detectFieldType(sectionKey, sectionVal));
                continue;
            }

            // If value is an array of objects (like services.items, testimonials.items, credentials)
            if (Array.isArray(sectionVal)) {
                html += pbSection(label, icon, buildArrayFields(sectionKey, sectionVal, currentContent), isFirst, isFullSiteOnly);
                isFirst = false;
                continue;
            }

            // Object section - build fields for each key
            let sectionHtml = '';
            const subKeys = Object.keys(sectionVal);
            const colorKeys = subKeys.filter(k => detectFieldType(k, sectionVal[k]) === 'color');
            const nonColorKeys = subKeys.filter(k => detectFieldType(k, sectionVal[k]) !== 'color');
            const hasArraySub = subKeys.some(k => Array.isArray(sectionVal[k]));

            // Render color fields in a grid
            if (colorKeys.length > 0) {
                sectionHtml += `<div class="grid grid-cols-${Math.min(colorKeys.length, 3)} gap-3">`;
                for (const k of colorKeys) {
                    sectionHtml += pbField(humanize(k), `${sectionKey}.${k}`, g(`${sectionKey}.${k}`), 'color');
                }
                sectionHtml += '</div>';
            }

            // Group short text fields in 2-col grid, textareas full-width
            let gridFields = [];
            for (const k of nonColorKeys) {
                const val = sectionVal[k];
                const path = `${sectionKey}.${k}`;

                // Sub-objects (e.g. hero.cta_primary, contact.address)
                if (typeof val === 'object' && val !== null && !Array.isArray(val)) {
                    // Flush grid
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    // Render sub-object fields
                    const subObjKeys = Object.keys(val);
                    if (subObjKeys.length <= 3) {
                        sectionHtml += `<div class="grid grid-cols-${Math.min(subObjKeys.length, 2)} gap-3">`;
                        for (const sk of subObjKeys) {
                            sectionHtml += pbField(humanize(sk), `${path}.${sk}`, g(`${path}.${sk}`), detectFieldType(sk, val[sk]));
                        }
                        sectionHtml += '</div>';
                    } else {
                        for (const sk of subObjKeys) {
                            sectionHtml += pbField(humanize(sk), `${path}.${sk}`, g(`${path}.${sk}`), detectFieldType(sk, val[sk]));
                        }
                    }
                    continue;
                }

                // Arrays inside a section (e.g. services.items, hero.credentials, about.badges)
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
                    // Flush grid first
                    if (gridFields.length) {
                        sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
                        gridFields = [];
                    }
                    sectionHtml += pbField(humanize(k), path, g(path), 'textarea');
                } else {
                    gridFields.push(pbField(humanize(k), path, g(path), ftype));
                }
            }
            // Flush remaining grid fields
            if (gridFields.length) {
                sectionHtml += `<div class="grid grid-cols-2 gap-3">${gridFields.join('')}</div>`;
            }

            // Inject extra fields for specific sections
            if (sectionKey === 'about' && !subKeys.includes('bio_full')) {
                sectionHtml += `<div><label class="block text-xs font-medium text-gray-400 mb-1">Bio Full <span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded ml-1">Full Site Only</span></label><textarea data-path="about.bio_full" rows="4" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Extended biography shown on the full site About page...">${escapeHtml(g('about.bio_full'))}</textarea></div>`;
            }
            if (sectionKey === 'contact' && !subKeys.includes('hours')) {
                sectionHtml += pbField('Business Hours', 'contact.hours', g('contact.hours'), 'text');
            }

            // Render the section with full-site-only badge if applicable
            html += pbSection(label, icon, sectionHtml, isFirst, isFullSiteOnly);
            isFirst = false;
        }

        // Always add Full Site Only sections (visible but marked with badge)
        // Testimonials section if not already in template
        if (!sortedKeys.includes('testimonials')) {
            html += pbSection('Testimonials', 'quote-right', `
                <p class="text-xs text-gray-400 mb-3">Add client testimonials to build trust.</p>
                <div id="admin-testimonials-list" class="space-y-3">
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
            html += pbSection('Footer & CTA', 'flag-checkered', `
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Footer Message</label><textarea data-path="footer.message" rows="3" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Footer tagline or message...">${escapeHtml(g('footer.message'))}</textarea></div>
            `);
        }
        
        // Stats section if not already in template
        if (!sortedKeys.includes('stats')) {
            html += pbSection('Statistics', 'chart-bar', `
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
        
        html += pbSection('Page Structure', 'sitemap', `
            <p class="text-xs text-gray-400 mb-3">Control which sections appear on the homepage vs as separate pages in the navigation.</p>
            ${buildToggle('about', 'About Section')}
            ${buildToggle('testimonials', 'Testimonials Section')}
            ${buildToggle('contact', 'Contact Section')}
        `, false, true);
        
        // Navigation Settings section (always show with badge)
        const navDropdown = currentContent?.navigation?.dropdown_section || 'services';
        html += pbSection('Navigation Settings', 'compass', `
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
        html += pbSection('Custom Pages', 'file-alt', `
            <p class="text-xs text-gray-400 mb-3">Add up to 5 custom pages to your site.</p>
            <div id="admin-custom-pages-list" class="space-y-3"></div>
            <button type="button" onclick="adminAddCustomPage()" id="admin-add-custom-page-btn" class="mt-3 w-full py-2.5 rounded-lg bg-white/5 hover:bg-white/10 border border-dashed border-white/20 text-sm text-gray-400 hover:text-white transition-colors">
                <i class="fas fa-plus mr-2"></i>Add Custom Page
            </button>
            <p class="text-xs text-gray-500 mt-2"><span id="admin-custom-pages-count">0</span>/5 custom pages</p>
        `, false, true);

        return html;
    }
    
    // Custom page management for admin
    let _adminCustomPageCount = 0;
    const ADMIN_MAX_CUSTOM_PAGES = 5;

    function adminUpdateCustomPageCount() {
        const list = document.getElementById('admin-custom-pages-list');
        const countEl = document.getElementById('admin-custom-pages-count');
        const btn = document.getElementById('admin-add-custom-page-btn');
        if (!list) return;
        
        const count = list.querySelectorAll('.admin-custom-page-item').length;
        if (countEl) countEl.textContent = count;
        if (btn) {
            if (count >= ADMIN_MAX_CUSTOM_PAGES) {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                btn.disabled = false;
                btn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
    }

    window.adminAddCustomPage = function() {
        const list = document.getElementById('admin-custom-pages-list');
        if (!list) return;
        
        const currentCount = list.querySelectorAll('.admin-custom-page-item').length;
        if (currentCount >= ADMIN_MAX_CUSTOM_PAGES) {
            toast('Maximum of 5 custom pages allowed.', 'warning');
            return;
        }
        
        const idx = _adminCustomPageCount++;
        const div = document.createElement('div');
        div.className = 'admin-custom-page-item p-4 rounded-xl bg-white/5 border border-white/10 relative';
        div.id = `admin-custom-page-${idx}`;
        div.innerHTML = `
            <button type="button" onclick="adminRemoveCustomPage(${idx})" class="absolute top-2 right-2 w-6 h-6 rounded-full bg-red-500/20 hover:bg-red-500/30 text-red-400 text-xs transition-colors">
                <i class="fas fa-times"></i>
            </button>
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Page Title *</label>
                    <input type="text" data-path="custom_pages.${idx}.title" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Privacy Policy">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">URL Slug</label>
                    <input type="text" data-path="custom_pages.${idx}.slug" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="privacy-policy">
                </div>
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-400 mb-1">Navigation Placement</label>
                <select data-path="custom_pages.${idx}.nav_placement" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white focus:outline-none focus:border-brand-500">
                    <option value="dropdown">Under Dropdown Menu</option>
                    <option value="footer">Footer Only</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="block text-xs font-medium text-gray-400 mb-2">Page Layout</label>
                <div class="grid grid-cols-4 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" data-path="custom_pages.${idx}.layout" value="text-columns" class="pf sr-only peer" checked>
                        <div class="p-2 rounded-lg border border-white/10 peer-checked:border-purple-500 peer-checked:bg-purple-500/10 transition-colors">
                            <div class="h-12 flex gap-1 mb-1">
                                <div class="flex-1 bg-gray-600 rounded"></div>
                                <div class="flex-1 bg-gray-600 rounded"></div>
                            </div>
                            <span class="text-xs text-gray-400 block text-center">Columns</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" data-path="custom_pages.${idx}.layout" value="text-rows" class="pf sr-only peer">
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
                        <input type="radio" data-path="custom_pages.${idx}.layout" value="bullet-points" class="pf sr-only peer">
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
                        <input type="radio" data-path="custom_pages.${idx}.layout" value="text-photo" class="pf sr-only peer">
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
                <input type="url" data-path="custom_pages.${idx}.image_url" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="https://...">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Page Content</label>
                <textarea data-path="custom_pages.${idx}.content" rows="4" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none" placeholder="Enter the page content here..."></textarea>
            </div>
        `;
        list.appendChild(div);
        
        // Show/hide image field based on layout selection
        div.querySelectorAll('input[data-path="custom_pages.' + idx + '.layout"]').forEach(radio => {
            radio.addEventListener('change', () => {
                const photoField = div.querySelector('.layout-photo-field');
                if (photoField) {
                    photoField.classList.toggle('hidden', radio.value !== 'text-photo');
                }
            });
        });
        
        adminUpdateCustomPageCount();
    };

    window.adminRemoveCustomPage = function(idx) {
        const el = document.getElementById(`admin-custom-page-${idx}`);
        if (el) el.remove();
        adminUpdateCustomPageCount();
    };

    function buildArrayFields(basePath, schemaArray, currentContent) {
        let html = '';
        // Get actual array from currentContent if available
        const currentArray = getNestedVal(currentContent || {}, basePath);
        const arr = Array.isArray(currentArray) && currentArray.length > 0 ? currentArray : schemaArray;
        const itemLabel = basePath.split('.').pop().replace(/s$/, '').replace(/_/g, ' ');

        // Simple string array (e.g. about.badges)
        if (arr.length > 0 && typeof arr[0] === 'string') {
            const val = Array.isArray(currentArray) ? currentArray.join(', ') : (Array.isArray(schemaArray) ? schemaArray.join(', ') : '');
            return pbField(humanize(basePath.split('.').pop()) + ' (comma-separated)', basePath, val);
        }

        // Array of objects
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
                const currentVal = getNestedVal(currentContent || {}, path) || val;

                // Handle page_content object for full-site service pages
                if (k === 'page_content' && typeof val === 'object' && val !== null && !Array.isArray(val)) {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    html += `<div class="mt-3 p-3 rounded-lg bg-purple-500/5 border border-purple-500/10">
                        <span class="text-xs font-medium text-purple-400 block mb-2"><i class="fas fa-file-alt mr-1"></i>Service Page Content</span>`;
                    
                    // Layout style selector
                    const currentLayout = getNestedVal(currentContent || {}, `${path}.layout`) || 'centered';
                    html += `<div class="mb-3">
                        <label class="block text-xs font-medium text-gray-400 mb-1">Page Layout Style</label>
                        <select data-path="${path}.layout" class="pf w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                            <option value="centered" ${currentLayout === 'centered' ? 'selected' : ''}>Centered (Full Width)</option>
                            <option value="two-column" ${currentLayout === 'two-column' ? 'selected' : ''}>Two Column (Text + Image)</option>
                            <option value="sidebar" ${currentLayout === 'sidebar' ? 'selected' : ''}>Sidebar Layout</option>
                        </select>
                    </div>`;
                    
                    // Render page_content fields
                    const pcKeys = Object.keys(val);
                    for (const pck of pcKeys) {
                        if (pck === 'layout') continue; // Already handled above
                        const pcVal = val[pck];
                        const pcPath = `${path}.${pck}`;
                        const pcCurrentVal = getNestedVal(currentContent || {}, pcPath) || pcVal;
                        
                        if (Array.isArray(pcVal)) {
                            const arrVal = Array.isArray(pcCurrentVal) ? pcCurrentVal.join(', ') : (Array.isArray(pcVal) ? pcVal.join(', ') : '');
                            html += pbField(humanize(pck) + ' (comma-separated)', pcPath, arrVal);
                        } else {
                            const ftype = detectFieldType(pck, pcVal);
                            html += pbField(humanize(pck), pcPath, typeof pcCurrentVal === 'string' ? pcCurrentVal : (pcVal || ''), ftype);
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
                    html += pbField(humanize(k) + ' (comma-separated)', path, arrVal);
                    continue;
                }

                const ftype = detectFieldType(k, val);
                if (ftype === 'textarea') {
                    if (gridItems.length) {
                        html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
                        gridItems = [];
                    }
                    html += pbField(humanize(k), path, typeof currentVal === 'string' ? currentVal : (val || ''), 'textarea');
                } else {
                    gridItems.push(pbField(humanize(k), path, typeof currentVal === 'string' ? currentVal : (val || ''), ftype));
                }
            }
            if (gridItems.length) {
                html += `<div class="grid grid-cols-2 gap-3">${gridItems.join('')}</div>`;
            }
            
            // Always add page_content section for services.items (even if not in schema)
            if (basePath === 'services.items') {
                const pcPath = `${basePath}.${i}.page_content`;
                const currentLayout = getNestedVal(currentContent || {}, `${pcPath}.layout`) || 'centered';
                const currentHeroText = getNestedVal(currentContent || {}, `${pcPath}.hero_text`) || '';
                const currentDetail = getNestedVal(currentContent || {}, `${pcPath}.detail`) || '';
                const currentServices = getNestedVal(currentContent || {}, `${pcPath}.services`);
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
                html += pbField('Hero Text', `${pcPath}.hero_text`, currentHeroText);
                html += pbField('Detail', `${pcPath}.detail`, currentDetail, 'textarea');
                html += pbField('Services (comma-separated)', `${pcPath}.services`, servicesVal);
                html += '</div>';
            }
            
            html += '</div>';
        }
        return html;
    }

    // Collect form data from .pf fields and rebuild nested object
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
                // If next part is a number, ensure current is an array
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
            
            // Handle checkboxes (for page structure toggles)
            if (f.type === 'checkbox') {
                value = f.checked;
            }
            
            // Convert comma-separated strings back to arrays if the path suggests it
            if (value && typeof value === 'string' && (lastPart === 'features' || lastPart === 'badges' || lastPart === 'services' || lastPart === 'featured_categories' || lastPart === 'featured_products' || lastPart === 'trust_badges' || lastPart === 'testimonials')) {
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

    window.editActiveProject = async function(userId, templateId, slug) {
        slug = slug || 'home';
        openModal('edit-project-modal');
        const body = document.getElementById('edit-project-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading template content...</div>';

        // Fetch user template content AND base template schema in parallel
        const [result, tplResult] = await Promise.all([
            api('get_user_template', { user_id: userId }, 'GET'),
            templateId ? api('get_template', { id: templateId }, 'GET') : Promise.resolve({ success: false })
        ]);
        if (!result.success || !result.user_template) {
            body.innerHTML = '<p class="text-red-400">Could not load project data.</p>';
            return;
        }

        const ut = result.user_template;
        templateId = templateId || ut.template_id;
        const tc = typeof ut.content === 'string' ? JSON.parse(ut.content || '{}') : (ut.content || {});
        const baseContent = (tplResult.success && tplResult.template?.base_content) 
            ? (typeof tplResult.template.base_content === 'string' ? JSON.parse(tplResult.template.base_content) : tplResult.template.base_content)
            : tc; // fallback to current content as schema

        document.getElementById('edit-project-title').innerHTML = `<i class="fas fa-project-diagram mr-2 text-brand-400"></i>Edit: ${escapeHtml(ut.template_name || 'Project')}`;

        // Pre-compute dynamic form with error handling so tools above always render
        let formFieldsHtml;
        try { formFieldsHtml = buildDynamicForm(baseContent, tc); }
        catch(e) { console.error('buildDynamicForm error:', e); formFieldsHtml = `<p class="text-red-400 text-sm p-4"><i class="fas fa-exclamation-triangle mr-2"></i>Error loading form fields: ${escapeHtml(e.message)}</p>`; }

        body.innerHTML = `
        <div class="space-y-3">
            <!-- Make It For Me Button -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h4>
                        <p class="text-xs text-gray-400 mt-1">Let our AI chatbot fill in your template content automatically.</p>
                    </div>
                    <button type="button" onclick="openMakeItForMe(${userId}, ${templateId})" class="px-4 py-2 rounded-xl bg-purple-500 hover:bg-purple-600 text-white text-sm font-bold transition-colors">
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
                        <button type="button" onclick="adminGenerateChatGPTPrompt()" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                            <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                        </button>
                        <button type="button" onclick="adminTogglePasteArea()" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                            <i class="fas fa-paste mr-1"></i> Paste Response
                        </button>
                    </div>
                </div>
                <div id="admin-gpt-prompt-area" class="hidden mt-3">
                    <textarea id="admin-gpt-prompt-output" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                    <button type="button" onclick="adminCopyPromptToClipboard()" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                </div>
                <div id="admin-gpt-paste-area" class="hidden mt-3">
                    <textarea id="admin-gpt-paste-input" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                    <button type="button" onclick="adminApplyGPTResponse()" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                    <span id="admin-gpt-apply-status" class="text-xs text-gray-500 ml-2"></span>
                </div>
            </div>

            <form id="edit-project-form" class="space-y-3">
                <input type="hidden" name="user_id" value="${userId}">
                <input type="hidden" name="template_id" value="${templateId}">
                <input type="hidden" name="slug" value="${escapeHtml(slug)}">

                ${formFieldsHtml}

                <!-- Color Scheme Presets -->
                ${pbSection('Design Presets', 'paint-brush', `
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
                                <button type="button" onclick="applyColorPreset('${p.val}')" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors text-left">
                                    <div class="flex gap-1 mb-1">${p.colors.map(c => `<span class="w-4 h-4 rounded-full" style="background:${c}"></span>`).join('')}</div>
                                    <span class="text-[10px] text-gray-400">${p.name}</span>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                `)}

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Changes</button>
                    <button type="button" onclick="closeModal('edit-project-modal')" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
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

        document.getElementById('edit-project-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = collectFormData(body);
            const r = await api('save_user_template', {
                user_id: userId,
                template_id: templateId,
                slug: slug,
                content: JSON.stringify(data)
            });
            if (r.success) { toast('Project saved'); closeModal('edit-project-modal'); loadActiveProjects(); }
            else toast(r.message || 'Failed to save', 'error');
        });
    };

    // Edit Prospect Preview - dynamic form driven by base template schema
    window.editProspectPreview = async function(prospectId) {
        openModal('edit-project-modal');
        const body = document.getElementById('edit-project-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading prospect preview...</div>';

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

        document.getElementById('edit-project-title').innerHTML = `<i class="fas fa-eye mr-2 text-purple-400"></i>Edit Preview: ${escapeHtml(pp.business_name || pp.template_name || 'Prospect')}`;

        // Pre-compute dynamic form with error handling
        let prospectFormHtml;
        try { prospectFormHtml = buildDynamicForm(baseContent, tc); }
        catch(e) { console.error('buildDynamicForm error:', e); prospectFormHtml = `<p class="text-red-400 text-sm p-4"><i class="fas fa-exclamation-triangle mr-2"></i>Error loading form fields: ${escapeHtml(e.message)}</p>`; }

        body.innerHTML = `
        <div class="space-y-3">
            <!-- Prospect Info Banner -->
            <div class="p-4 rounded-xl bg-purple-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-user-tag mr-2 text-purple-400"></i>Prospect Preview</h4>
                        <p class="text-xs text-gray-400 mt-1">${escapeHtml(pp.business_name || 'Unnamed')} ${pp.username ? '(@' + escapeHtml(pp.username) + ')' : ''}</p>
                    </div>
                    ${pp.username ? `<a href="https://sales.kfdigitals.com/${escapeHtml(pp.username)}" target="_blank" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-medium transition-colors"><i class="fas fa-external-link-alt mr-1"></i>View Live</a>` : ''}
                </div>
            </div>

            <!-- Make It For Me Button -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-purple-500/10 to-brand-500/10 border border-purple-500/20">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-white"><i class="fas fa-robot mr-2 text-purple-400"></i>AI Page Builder</h4>
                        <p class="text-xs text-gray-400 mt-1">Let AI fill in template content automatically.</p>
                    </div>
                    <button type="button" onclick="openMakeItForMeCreate()" class="px-4 py-2 rounded-xl bg-purple-500 hover:bg-purple-600 text-white text-sm font-bold transition-colors">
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
                        <button type="button" onclick="adminGenerateChatGPTPrompt()" class="px-3 py-2 rounded-lg bg-cyan-500/20 text-cyan-400 text-sm font-medium hover:bg-cyan-500/30 transition-colors">
                            <i class="fas fa-clipboard mr-1"></i> Generate Prompt
                        </button>
                        <button type="button" onclick="adminTogglePasteArea()" class="px-3 py-2 rounded-lg bg-green-500/20 text-green-400 text-sm font-medium hover:bg-green-500/30 transition-colors">
                            <i class="fas fa-paste mr-1"></i> Paste Response
                        </button>
                    </div>
                </div>
                <div id="admin-gpt-prompt-area" class="hidden mt-3">
                    <textarea id="admin-gpt-prompt-output" rows="6" readonly class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-gray-300 font-mono focus:outline-none resize-none"></textarea>
                    <button type="button" onclick="adminCopyPromptToClipboard()" class="mt-2 px-3 py-1.5 rounded-lg bg-cyan-500/20 text-cyan-400 text-xs font-medium hover:bg-cyan-500/30 transition-colors"><i class="fas fa-copy mr-1"></i> Copy to Clipboard</button>
                </div>
                <div id="admin-gpt-paste-area" class="hidden mt-3">
                    <textarea id="admin-gpt-paste-input" rows="6" placeholder="Paste the JSON response from ChatGPT here..." class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-xl text-xs text-white font-mono placeholder-gray-500 focus:outline-none focus:border-green-500 resize-none"></textarea>
                    <button type="button" onclick="adminApplyGPTResponse()" class="mt-2 px-3 py-1.5 rounded-lg bg-green-500/20 text-green-400 text-xs font-medium hover:bg-green-500/30 transition-colors"><i class="fas fa-check mr-1"></i> Apply to Form</button>
                    <span id="admin-gpt-apply-status" class="text-xs text-gray-500 ml-2"></span>
                </div>
            </div>

            <form id="edit-prospect-form" class="space-y-3">
                <input type="hidden" name="prospect_id" value="${prospectId}">
                <input type="hidden" name="template_id" value="${pp.template_id}">

                ${prospectFormHtml}

                <!-- Color Scheme Presets -->
                ${pbSection('Design Presets', 'paint-brush', `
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
                                <button type="button" onclick="applyColorPreset('${p.val}')" class="p-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors text-left">
                                    <div class="flex gap-1 mb-1">${p.colors.map(c => `<span class="w-4 h-4 rounded-full" style="background:${c}"></span>`).join('')}</div>
                                    <span class="text-[10px] text-gray-400">${p.name}</span>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                `)}

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Preview</button>
                    <button type="button" onclick="closeModal('edit-project-modal')" class="px-6 py-3 bg-white/5 border border-white/10 rounded-xl text-sm font-medium hover:bg-white/10 transition-colors">Cancel</button>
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

        document.getElementById('edit-prospect-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = collectFormData(body);
            const r = await api('save_prospect_preview', {
                prospect_id: prospectId,
                template_id: pp.template_id,
                preview_content: JSON.stringify(data)
            });
            if (r.success) { toast('Prospect preview saved'); closeModal('edit-project-modal'); if (typeof loadActiveProjects === 'function') loadActiveProjects(); if (typeof loadProspects === 'function') loadProspects(); }
            else toast(r.message || 'Failed to save', 'error');
        });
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
    // PAGE: CALENDAR
    // ==========================================
    pages.calendar = function() {
        pageTitle.textContent = 'Calendar';
        const today = new Date();
        const year = today.getFullYear();
        const month = today.getMonth();

        content.innerHTML = `
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold" id="cal-title">${today.toLocaleString('default',{month:'long'})} ${year}</h3>
                <div class="flex gap-2">
                    <button onclick="calNav(-1)" class="p-2 rounded-lg bg-white/5 hover:bg-white/10"><i class="fas fa-chevron-left text-sm"></i></button>
                    <button onclick="calNav(0)" class="px-3 py-2 rounded-lg bg-white/5 hover:bg-white/10 text-xs font-medium">Today</button>
                    <button onclick="calNav(1)" class="p-2 rounded-lg bg-white/5 hover:bg-white/10"><i class="fas fa-chevron-right text-sm"></i></button>
                </div>
            </div>
            <div class="grid grid-cols-7 gap-px bg-white/5 rounded-xl overflow-hidden">
                ${['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(d => `<div class="p-2 text-center text-xs font-medium text-gray-400 bg-surface-900">${d}</div>`).join('')}
                <div id="cal-days" class="col-span-7 grid grid-cols-7 gap-px"></div>
            </div>
        </div>

        <!-- Upcoming Events Sidebar -->
        <div class="mt-6 bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="font-semibold mb-4"><i class="fas fa-clock mr-2 text-brand-400"></i>Upcoming Events</h3>
            <div id="cal-upcoming" class="space-y-3"><div class="text-center py-4 text-gray-500 text-sm">Loading...</div></div>
        </div>

        <!-- Calendar Event Modal -->
        <div id="cal-event-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('cal-event-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-md">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="cal-event-title">Event</h3>
                        <button onclick="closeModal('cal-event-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="cal-event-body" class="p-6"></div>
                </div>
            </div>
        </div>`;

        window._calYear = year;
        window._calMonth = month;
        window._calEvents = [];
        renderCalendar(year, month);
    };

    window.calNav = function(dir) {
        if (dir === 0) {
            const t = new Date();
            window._calYear = t.getFullYear();
            window._calMonth = t.getMonth();
        } else {
            window._calMonth += dir;
            if (window._calMonth < 0) { window._calMonth = 11; window._calYear--; }
            if (window._calMonth > 11) { window._calMonth = 0; window._calYear++; }
        }
        renderCalendar(window._calYear, window._calMonth);
    };

    async function renderCalendar(year, month) {
        const title = document.getElementById('cal-title');
        const container = document.getElementById('cal-days');
        if (!title || !container) return;

        title.textContent = new Date(year, month).toLocaleString('default', { month: 'long' }) + ' ' + year;

        // Fetch events for this month
        const result = await api('get_calendar_events', { year, month: month + 1 }, 'GET');
        const events = result.success ? (result.events || []) : [];
        window._calEvents = events;

        // Group events by day
        const eventsByDay = {};
        events.forEach(ev => {
            const day = new Date(ev.start_time).getDate();
            if (!eventsByDay[day]) eventsByDay[day] = [];
            eventsByDay[day].push(ev);
        });

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const today = new Date();

        let html = '';
        for (let i = 0; i < firstDay; i++) {
            html += '<div class="p-3 min-h-[80px] bg-surface-950/50"></div>';
        }
        for (let d = 1; d <= daysInMonth; d++) {
            const isToday = d === today.getDate() && month === today.getMonth() && year === today.getFullYear();
            const dayEvents = eventsByDay[d] || [];
            html += `<div class="p-2 min-h-[80px] bg-surface-900 hover:bg-white/[0.03] transition-colors cursor-pointer group" onclick="calDayClick(${year},${month},${d})">
                <div class="text-sm font-medium mb-1 ${isToday ? 'w-7 h-7 rounded-full gradient-accent flex items-center justify-center text-white' : 'text-gray-400'}">${d}</div>
                ${dayEvents.slice(0, 3).map(ev => `
                    <div onclick="event.stopPropagation();viewCalEvent('${ev.id}')" class="text-[10px] leading-tight px-1.5 py-0.5 rounded mb-0.5 truncate cursor-pointer hover:opacity-80" style="background:${ev.color || '#3b82f6'}25;color:${ev.color || '#3b82f6'}">${escapeHtml(ev.title)}</div>
                `).join('')}
                ${dayEvents.length > 3 ? `<div class="text-[10px] text-gray-500">+${dayEvents.length - 3} more</div>` : ''}
            </div>`;
        }
        container.innerHTML = html;

        // Render upcoming events
        const upcoming = document.getElementById('cal-upcoming');
        if (upcoming) {
            const now = new Date();
            const futureEvents = events.filter(ev => new Date(ev.start_time) >= now && ev.status !== 'completed').slice(0, 8);
            if (futureEvents.length === 0) {
                upcoming.innerHTML = '<div class="text-center py-4 text-gray-500 text-sm"><i class="fas fa-calendar-check text-2xl mb-2 block opacity-40"></i>No upcoming events this month</div>';
            } else {
                const typeIcons = {call:'fa-phone',meeting:'fa-handshake',follow_up:'fa-redo',demo:'fa-desktop',task:'fa-tasks',other:'fa-calendar'};
                upcoming.innerHTML = futureEvents.map(ev => `
                    <div onclick="viewCalEvent('${ev.id}')" class="flex items-center gap-3 p-3 rounded-xl bg-white/5 hover:bg-white/[0.07] cursor-pointer transition-colors">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" style="background:${ev.color||'#3b82f6'}20"><i class="fas ${typeIcons[ev.event_type]||'fa-calendar'} text-xs" style="color:${ev.color||'#3b82f6'}"></i></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium truncate">${escapeHtml(ev.title)}</div>
                            <div class="text-xs text-gray-500">${formatDateTime(ev.start_time)}${ev.lead_name ? ' · ' + escapeHtml(ev.lead_name) : ''}</div>
                        </div>
                    </div>
                `).join('');
            }
        }
    }

    window.calDayClick = function(y, m, d) {
        const dateStr = `${y}-${String(m+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
        openModal('cal-event-modal');
        document.getElementById('cal-event-title').textContent = 'New Event';
        document.getElementById('cal-event-body').innerHTML = `
        <form id="cal-event-form" class="space-y-4">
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
        document.getElementById('cal-event-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const d = Object.fromEntries(fd);
            d.start_time = `${d.start_date} ${d.start_time_val || '09:00'}:00`;
            const r = await api('create_calendar_event', d);
            if (r.success) { toast('Event created'); closeModal('cal-event-modal'); renderCalendar(window._calYear, window._calMonth); }
            else toast(r.message || 'Failed', 'error');
        });
    };

    window.viewCalEvent = async function(eventId) {
        openModal('cal-event-modal');
        document.getElementById('cal-event-title').textContent = 'Event Details';
        const body = document.getElementById('cal-event-body');
        body.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';
        const ev = window._calEvents?.find(e => String(e.id) === String(eventId));
        if (!ev) { body.innerHTML = '<p class="text-red-400">Event not found</p>'; return; }

        const isFollowup = ev.is_followup;
        const typeIcons = {call:'fa-phone',meeting:'fa-handshake',follow_up:'fa-redo',demo:'fa-desktop',task:'fa-tasks',other:'fa-calendar'};
        body.innerHTML = `
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:${ev.color || '#3b82f6'}20"><i class="fas ${typeIcons[ev.event_type]||'fa-calendar'}" style="color:${ev.color||'#3b82f6'}"></i></div>
                <div><div class="font-bold text-lg">${escapeHtml(ev.title)}</div><div class="text-xs text-gray-400 capitalize">${(ev.event_type||'').replace(/_/g,' ')}</div></div>
            </div>
            <div class="grid grid-cols-2 gap-3 p-4 rounded-xl bg-white/5">
                <div><span class="text-xs text-gray-500">Date</span><div class="text-sm">${formatDate(ev.start_time)}</div></div>
                <div><span class="text-xs text-gray-500">Time</span><div class="text-sm">${new Date(ev.start_time).toLocaleTimeString('en-US',{hour:'numeric',minute:'2-digit'})}</div></div>
                <div><span class="text-xs text-gray-500">Status</span><div class="mt-1">${statusBadge(ev.status||'scheduled')}</div></div>
                ${!isFollowup ? `<div><span class="text-xs text-gray-500">Created by</span><div class="text-sm">${escapeHtml(ev.first_name?ev.first_name+' '+(ev.last_name||''):ev.username||'—')}</div></div>` : `<div><span class="text-xs text-gray-500">Type</span><div class="text-sm text-amber-400">Lead Follow-up</div></div>`}
            </div>
            ${ev.lead_name ? `<div class="flex items-center gap-2 text-sm"><i class="fas fa-building text-brand-400"></i><span class="text-gray-300">Lead: ${escapeHtml(ev.lead_name)}</span></div>` : ''}
            ${ev.description ? `<div class="p-3 rounded-xl bg-white/5"><p class="text-sm text-gray-300 whitespace-pre-wrap">${escapeHtml(ev.description)}</p></div>` : ''}
            <div class="flex gap-2 pt-2">
                ${isFollowup ? `
                    <button onclick="closeModal('cal-event-modal'); location.hash='#leads'; setTimeout(()=>viewLead(${ev.lead_id}),300)" class="flex-1 py-2.5 rounded-xl bg-brand-500/15 text-brand-400 text-sm font-medium hover:bg-brand-500/25 transition-colors"><i class="fas fa-eye mr-1"></i>View Lead</button>
                ` : `
                    <button onclick="completeCalEvent('${ev.id}')" class="flex-1 py-2.5 rounded-xl bg-green-500/15 text-green-400 text-sm font-medium hover:bg-green-500/25 transition-colors"><i class="fas fa-check mr-1"></i>Complete</button>
                    <button onclick="deleteCalEvent('${ev.id}')" class="flex-1 py-2.5 rounded-xl bg-red-500/15 text-red-400 text-sm font-medium hover:bg-red-500/25 transition-colors"><i class="fas fa-trash mr-1"></i>Delete</button>
                `}
            </div>
        </div>`;
    };

    window.completeCalEvent = async function(id) {
        const r = await api('update_calendar_event', { id, status: 'completed' });
        if (r.success) { toast('Event completed'); closeModal('cal-event-modal'); renderCalendar(window._calYear, window._calMonth); }
        else toast(r.message || 'Failed', 'error');
    };

    window.deleteCalEvent = async function(id) {
        if (!confirm('Delete this event?')) return;
        const r = await api('delete_calendar_event', { id });
        if (r.success) { toast('Event deleted'); closeModal('cal-event-modal'); renderCalendar(window._calYear, window._calMonth); }
        else toast(r.message || 'Failed', 'error');
    };

    // ==========================================
    // PAGE: ANALYTICS
    // ==========================================
    pages.analytics = function() {
        pageTitle.textContent = 'Analytics';

        const ls = D.stats?.lead_stats || {};
        const totalLeads = Object.values(ls).reduce((a,b) => a + (parseInt(b)||0), 0);
        const wonLeads = parseInt(ls.won) || 0;
        const convRate = totalLeads > 0 ? Math.round((wonLeads / totalLeads) * 100) : 0;
        const activeProjects = parseInt(D.stats?.active_projects) || 0;

        content.innerHTML = `
        <!-- Revenue & Subscription Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            ${statCard('Monthly Revenue', '$' + (activeProjects * 150).toLocaleString(), 'fas fa-dollar-sign', 'from-green-500 to-emerald-500')}
            ${statCard('Active Subscriptions', activeProjects.toString(), 'fas fa-credit-card', 'from-blue-500 to-cyan-500')}
            ${statCard('Won Leads', wonLeads.toString(), 'fas fa-trophy', 'from-yellow-500 to-amber-500')}
            ${statCard('Conversion Rate', convRate + '%', 'fas fa-percentage', 'from-purple-500 to-violet-500')}
        </div>

        <!-- Activity Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8" id="analytics-activity-cards">
            ${statCard('Total Leads', totalLeads.toString(), 'fas fa-users', 'from-pink-500 to-rose-500')}
            ${statCard('Open Tickets', (D.stats?.open_tickets || 0).toString(), 'fas fa-headset', 'from-red-500 to-orange-500')}
            ${statCard('Pending Contacts', (D.stats?.pending_contacts || 0).toString(), 'fas fa-envelope-open', 'from-indigo-500 to-blue-500')}
            ${statCard('Total Users', (D.stats?.total_users || 0).toString(), 'fas fa-user-friends', 'from-cyan-500 to-teal-500')}
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Lead Pipeline</h3>
                <canvas id="chart-lead-status" height="250"></canvas>
            </div>
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Revenue Projection</h3>
                <div class="space-y-4 mt-4">
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                        <span class="text-sm text-gray-400">Current MRR</span>
                        <span class="text-lg font-bold text-green-400">$${(activeProjects * 150).toLocaleString()}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                        <span class="text-sm text-gray-400">Projected ARR</span>
                        <span class="text-lg font-bold text-brand-400">$${(activeProjects * 150 * 12).toLocaleString()}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                        <span class="text-sm text-gray-400">Pipeline Value</span>
                        <span class="text-lg font-bold text-purple-400">$${(((parseInt(ls.qualified)||0) + (parseInt(ls.proposal_sent)||0) + (parseInt(ls.needs_template)||0)) * 150).toLocaleString()}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                        <span class="text-sm text-gray-400">Avg Revenue / Client</span>
                        <span class="text-lg font-bold text-yellow-400">$150/mo</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pipeline Breakdown -->
        <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
            <h3 class="text-lg font-bold mb-4">Pipeline Breakdown</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
                ${['new','contacted','qualified','proposal_sent','needs_template','won','lost','not_interested'].map(s => {
                    const count = parseInt(ls[s]) || 0;
                    const pct = totalLeads > 0 ? Math.round((count / totalLeads) * 100) : 0;
                    return `<div class="text-center p-3 rounded-xl bg-white/5">
                        <div class="text-2xl font-bold text-white mb-1">${count}</div>
                        <div class="text-xs capitalize text-gray-400 mb-2">${s.replace(/_/g, ' ')}</div>
                        <div class="h-1.5 bg-white/10 rounded-full overflow-hidden"><div class="h-full rounded-full gradient-accent" style="width:${pct}%"></div></div>
                        <div class="text-[10px] text-gray-500 mt-1">${pct}%</div>
                    </div>`;
                }).join('')}
            </div>
        </div>`;

        // Render chart
        setTimeout(() => {
            const ctx2 = document.getElementById('chart-lead-status')?.getContext('2d');
            if (ctx2) {
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['New', 'Contacted', 'Qualified', 'Proposal', 'Needs Template', 'Won', 'Lost', 'Not Interested'],
                        datasets: [{
                            data: [ls.new||0, ls.contacted||0, ls.qualified||0, ls.proposal_sent||0, ls.needs_template||0, ls.won||0, ls.lost||0, ls.not_interested||0],
                            backgroundColor: ['#3b82f6','#f59e0b','#10b981','#8b5cf6','#ec4899','#06b6d4','#ef4444','#6b7280'],
                            borderWidth: 0
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { color: '#94a3b8', padding: 12, usePointStyle: true } } } }
                });
            }
        }, 100);
    };

    // ==========================================
    // PAGE: PROSPECTS (leads needing templates / proposals sent)
    // ==========================================
    pages.prospects = function() {
        pageTitle.textContent = 'Prospects';
        content.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            ${statCard('Needs Template', '—', 'fas fa-file-alt', 'from-pink-500 to-rose-500')}
            ${statCard('Proposal Sent', '—', 'fas fa-paper-plane', 'from-purple-500 to-violet-500')}
            ${statCard('Total Prospects', '—', 'fas fa-user-plus', 'from-blue-500 to-indigo-500')}
        </div>
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 flex flex-wrap items-center gap-3 border-b border-white/5">
                <div class="relative flex-1 min-w-[200px]">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="prospects-search" type="text" placeholder="Search prospects..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 transition-colors">
                </div>
                <p class="text-xs text-gray-500">Showing leads with status <span class="text-pink-400 font-medium">Needs Template</span> or <span class="text-purple-400 font-medium">Proposal Sent</span></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                            <th class="px-4 py-3 text-left font-medium">Business</th>
                            <th class="px-4 py-3 text-left font-medium">Contact</th>
                            <th class="px-4 py-3 text-left font-medium">Username</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Priority</th>
                            <th class="px-4 py-3 text-left font-medium">Updated</th>
                            <th class="px-4 py-3 text-left font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="prospects-table-body">
                        <tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading prospects...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Shared Lead Detail Modal (for prospect view) -->
        <div id="lead-detail-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('lead-detail-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="lead-detail-title"><i class="fas fa-building mr-2 text-brand-400"></i>Lead Details</h3>
                        <button onclick="closeModal('lead-detail-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="lead-detail-body" class="flex-1 overflow-y-auto p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shared Lead Status Modal (for prospect status update) -->
        <div id="lead-status-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('lead-status-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-sm">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-exchange-alt mr-2 text-brand-400"></i>Update Status</h3>
                        <button onclick="closeModal('lead-status-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="lead-status-body" class="p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Set Username Modal -->
        <div id="set-username-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('set-username-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-sm">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-user-tag mr-2 text-brand-400"></i>Set Username</h3>
                        <button onclick="closeModal('set-username-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="set-username-body" class="p-6"></div>
                </div>
            </div>
        </div>

        <!-- Edit Project/Preview Modal (shared with templates page) -->
        <div id="edit-project-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('edit-project-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="edit-project-title"><i class="fas fa-project-diagram mr-2 text-brand-400"></i>Edit Project</h3>
                        <button onclick="closeModal('edit-project-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="edit-project-body" class="flex-1 overflow-y-auto p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Make It For Me AI Modal -->
        <div id="make-it-for-me-modal" class="fixed inset-0 z-[60] hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('make-it-for-me-modal')"></div>
            <div class="absolute inset-4 md:inset-8 lg:inset-16 bg-surface-800 rounded-2xl border border-white/10 shadow-2xl flex flex-col overflow-hidden z-10">
                <div class="p-4 border-b border-white/10 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2"><i class="fas fa-magic text-purple-400"></i> AI Page Builder</h3>
                    <button onclick="closeModal('make-it-for-me-modal')" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div id="ai-chat-container" class="flex-1 overflow-y-auto p-4 space-y-4"></div>
                <div class="p-4 border-t border-white/10">
                    <div class="flex gap-2">
                        <textarea id="ai-input" rows="2" placeholder="Describe the business... e.g. 'Criminal defense attorney in Atlanta with 15 years experience'" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none"></textarea>
                        <button id="ai-send-btn" class="px-4 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-brand-500 text-white font-medium hover:opacity-90 transition-opacity"><i class="fas fa-paper-plane"></i></button>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Tell me about the business and I'll help fill in the template fields automatically.</p>
                </div>
            </div>
        </div>`;
        loadProspects();
        document.getElementById('prospects-search')?.addEventListener('input', debounce(loadProspects, 300));
    };

    async function loadProspects() {
        const search = document.getElementById('prospects-search')?.value || '';
        const result = await api('get_prospects', { search }, 'GET');
        const tbody = document.getElementById('prospects-table-body');
        if (!tbody) return;

        if (!result.success || !result.prospects?.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No prospects found. Mark leads as "Needs Template" or "Proposal Sent" in the CRM.</td></tr>`;
            return;
        }

        const prospects = result.prospects;
        const needsTemplate = prospects.filter(p => p.lead_status === 'needs_template').length;
        const proposalSent = prospects.filter(p => p.lead_status === 'proposal_sent').length;

        // Update stat cards
        const cards = content.querySelectorAll('.text-2xl.font-bold');
        if (cards[0]) cards[0].textContent = needsTemplate;
        if (cards[1]) cards[1].textContent = proposalSent;
        if (cards[2]) cards[2].textContent = prospects.length;

        tbody.innerHTML = prospects.map(p => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02] transition-colors">
                <td class="px-4 py-3">
                    <div class="font-medium text-white">${escapeHtml(p.business_name)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(p.industry || p.target_niche || '')}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="text-gray-300">${escapeHtml(p.phone || '—')}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(p.email || '')}</div>
                </td>
                <td class="px-4 py-3">
                    ${p.username ? `<span class="text-xs text-brand-400 font-mono">@${escapeHtml(p.username)}</span>` : '<span class="text-xs text-gray-500">—</span>'}
                    ${p.preview_id ? '<i class="fas fa-check-circle text-green-400 text-xs ml-1" title="Preview ready"></i>' : ''}
                </td>
                <td class="px-4 py-3">${statusBadge(p.lead_status)}</td>
                <td class="px-4 py-3">${priorityBadge(p.contact_priority)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(p.updated_at)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="editProspectPreview(${p.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-green-400 transition-colors" title="Edit Preview"><i class="fas fa-palette text-xs"></i></button>
                        <button onclick="updateLeadStatus(${p.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Update Status"><i class="fas fa-edit text-xs"></i></button>
                        <button onclick="viewLead(${p.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors" title="View"><i class="fas fa-eye text-xs"></i></button>
                        <button onclick="setProspectUsername(${p.id}, '${escapeHtml(p.business_name).replace(/'/g, "\\'")}')" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-purple-400 transition-colors" title="Set Username"><i class="fas fa-user-tag text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    window.setProspectUsername = async function(prospectId, businessName) {
        openModal('set-username-modal');
        const body = document.getElementById('set-username-body');
        const suggestedUsername = businessName.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').substring(0, 30);

        // Check if prospect has a preview
        const previewResult = await api('get_prospect_preview', { prospect_id: prospectId }, 'GET');
        const hasPreview = previewResult.success && previewResult.preview;
        const existingUsername = previewResult.preview?.username || '';

        body.innerHTML = `
        <div class="space-y-4">
            <p class="text-sm text-gray-400">Set a username for <strong class="text-white">${escapeHtml(businessName)}</strong>. This will also update the created_at timestamp.</p>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Username</label>
                <input id="prospect-username-input" type="text" value="${existingUsername || suggestedUsername}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="e.g. smith_law">
                <p class="text-xs text-gray-500 mt-1">Preview URL: <span class="text-brand-400">sales.kfdigitals.com/<span id="username-preview">${existingUsername || suggestedUsername}</span></span></p>
            </div>
            <div class="flex gap-2">
                <button onclick="saveProspectUsername(${prospectId})" class="flex-1 py-3 gradient-accent rounded-xl text-sm font-bold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-2"></i>Save Username</button>
            </div>
            ${hasPreview ? `
            <div class="border-t border-white/10 pt-4">
                <p class="text-xs text-gray-500 mb-3">Template preview is ready. Send it to the prospect:</p>
                <button onclick="sendTemplateEmail(${prospectId})" class="w-full py-3 rounded-xl bg-green-500/20 hover:bg-green-500/30 text-green-400 text-sm font-bold transition-colors"><i class="fas fa-paper-plane mr-2"></i>Send Template Email</button>
            </div>
            ` : `
            <div class="border-t border-white/10 pt-4">
                <p class="text-xs text-gray-500 mb-2"><i class="fas fa-info-circle mr-1"></i>No template preview created yet.</p>
                <button onclick="closeModal('set-username-modal'); openCreateUserTemplateModal()" class="w-full py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-gray-300 text-sm font-medium transition-colors"><i class="fas fa-plus mr-2"></i>Create Template Preview</button>
            </div>
            `}
        </div>`;

        // Update preview URL as user types
        document.getElementById('prospect-username-input')?.addEventListener('input', (e) => {
            const preview = document.getElementById('username-preview');
            if (preview) preview.textContent = e.target.value || suggestedUsername;
        });
    };

    window.saveProspectUsername = async function(prospectId) {
        const username = document.getElementById('prospect-username-input')?.value?.trim();
        if (!username) { toast('Please enter a username', 'warning'); return; }
        if (!/^[a-z0-9_]+$/.test(username)) { toast('Username must be lowercase letters, numbers, and underscores only', 'warning'); return; }

        const result = await api('update_prospect', { id: prospectId, username });
        if (result.success) {
            toast('Username saved & timestamp updated');
            closeModal('set-username-modal');
            loadProspects();
        } else {
            toast(result.message || 'Failed to save username', 'error');
        }
    };

    window.sendTemplateEmail = async function(prospectId) {
        if (!confirm('Send the template preview email to this prospect?')) return;
        
        const btn = document.querySelector('[onclick*="sendTemplateEmail"]');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...'; }

        const result = await api('send_template_email', { prospect_id: prospectId, sender_type: 'admin' });
        
        if (result.success) {
            toast('Email sent successfully!', 'success');
            closeModal('set-username-modal');
            loadProspects();
        } else {
            toast(result.message || 'Failed to send email', 'error');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Send Template Email'; }
        }
    };

    // ==========================================
    // PAGE: SUPPORT / CONTACTS
    // ==========================================
    let supportTab = 'tickets';

    pages.support = function() {
        pageTitle.textContent = 'Support / Contacts';
        content.innerHTML = `
        <!-- Tab Bar -->
        <div class="flex gap-1 mb-6 bg-surface-900 rounded-xl border border-white/5 p-1 w-fit">
            <button onclick="switchSupportTab('tickets')" id="stab-tickets" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors ${supportTab==='tickets' ? 'gradient-accent text-white' : 'text-gray-400 hover:text-white hover:bg-white/5'}">
                <i class="fas fa-headset mr-1.5"></i>Support Tickets
            </button>
            <button onclick="switchSupportTab('contacts')" id="stab-contacts" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors ${supportTab==='contacts' ? 'gradient-accent text-white' : 'text-gray-400 hover:text-white hover:bg-white/5'}">
                <i class="fas fa-envelope mr-1.5"></i>Contact Submissions
            </button>
        </div>

        <div id="support-tab-content">
            <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
        </div>

        <!-- Ticket Detail Modal -->
        <div id="ticket-detail-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('ticket-detail-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold" id="ticket-modal-title"><i class="fas fa-ticket-alt mr-2 text-brand-400"></i>Ticket Details</h3>
                        <button onclick="closeModal('ticket-detail-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="ticket-modal-body" class="flex-1 overflow-y-auto p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Detail Modal -->
        <div id="contact-detail-modal" class="fixed inset-0 z-50 hidden">
            <div class="modal-overlay absolute inset-0" onclick="closeModal('contact-detail-modal')"></div>
            <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
                <div class="bg-surface-900 rounded-2xl border border-white/10 w-full max-w-lg max-h-[80vh] overflow-y-auto">
                    <div class="p-6 border-b border-white/5 flex items-center justify-between">
                        <h3 class="text-lg font-bold"><i class="fas fa-envelope mr-2 text-brand-400"></i>Contact Details</h3>
                        <button onclick="closeModal('contact-detail-modal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="contact-modal-body" class="p-6">
                        <div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>
                    </div>
                </div>
            </div>
        </div>`;

        if (supportTab === 'contacts') loadContacts();
        else loadTickets();
    };

    window.switchSupportTab = function(tab) {
        supportTab = tab;
        document.getElementById('stab-tickets')?.classList.toggle('gradient-accent', tab === 'tickets');
        document.getElementById('stab-tickets')?.classList.toggle('text-white', tab === 'tickets');
        document.getElementById('stab-tickets')?.classList.toggle('text-gray-400', tab !== 'tickets');
        document.getElementById('stab-contacts')?.classList.toggle('gradient-accent', tab === 'contacts');
        document.getElementById('stab-contacts')?.classList.toggle('text-white', tab === 'contacts');
        document.getElementById('stab-contacts')?.classList.toggle('text-gray-400', tab !== 'contacts');

        const container = document.getElementById('support-tab-content');
        if (container) container.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';

        if (tab === 'contacts') loadContacts();
        else loadTickets();
    };

    // --- Support Tickets ---
    async function loadTickets() {
        const container = document.getElementById('support-tab-content');
        if (!container) return;

        container.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-6" id="ticket-stats"></div>
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 flex flex-wrap items-center gap-3 border-b border-white/5">
                <div class="relative flex-1 min-w-[200px]">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="tickets-search" type="text" placeholder="Search tickets..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 transition-colors">
                </div>
                <select id="tickets-status-filter" class="px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="">All Statuses</option>
                    <option value="open">Open</option>
                    <option value="in_progress">In Progress</option>
                    <option value="waiting_customer">Waiting Customer</option>
                    <option value="resolved">Resolved</option>
                    <option value="closed">Closed</option>
                </select>
                <select id="tickets-priority-filter" class="px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="">All Priorities</option>
                    <option value="urgent">Urgent</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                            <th class="px-4 py-3 text-left font-medium">Ticket</th>
                            <th class="px-4 py-3 text-left font-medium">Customer</th>
                            <th class="px-4 py-3 text-left font-medium">Category</th>
                            <th class="px-4 py-3 text-left font-medium">Priority</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Created</th>
                            <th class="px-4 py-3 text-left font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tickets-table-body">
                        <tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading tickets...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>`;

        fetchTickets();
        document.getElementById('tickets-search')?.addEventListener('input', debounce(fetchTickets, 300));
        document.getElementById('tickets-status-filter')?.addEventListener('change', fetchTickets);
        document.getElementById('tickets-priority-filter')?.addEventListener('change', fetchTickets);
    }

    async function fetchTickets() {
        const search = document.getElementById('tickets-search')?.value || '';
        const status = document.getElementById('tickets-status-filter')?.value || '';
        const priority = document.getElementById('tickets-priority-filter')?.value || '';

        const result = await api('get_support_tickets', { search, status, priority }, 'GET');
        const tbody = document.getElementById('tickets-table-body');
        if (!tbody) return;

        // Update stat cards
        const statsDiv = document.getElementById('ticket-stats');
        if (statsDiv && result.status_counts) {
            const sc = result.status_counts;
            statsDiv.innerHTML = `
                ${pipelineCard('Open', sc.open || 0, 'bg-blue-500/15 text-blue-400')}
                ${pipelineCard('In Progress', sc.in_progress || 0, 'bg-yellow-500/15 text-yellow-400')}
                ${pipelineCard('Waiting', sc.waiting_customer || 0, 'bg-purple-500/15 text-purple-400')}
                ${pipelineCard('Resolved', sc.resolved || 0, 'bg-green-500/15 text-green-400')}
                ${pipelineCard('Closed', sc.closed || 0, 'bg-gray-500/15 text-gray-400')}
            `;
        }

        if (!result.success || !result.tickets?.length) {
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No support tickets found.</td></tr>`;
            return;
        }

        tbody.innerHTML = result.tickets.map(t => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02] transition-colors">
                <td class="px-4 py-3">
                    <div class="font-medium text-brand-400">${escapeHtml(t.ticket_number)}</div>
                    <div class="text-xs text-gray-400 truncate max-w-[200px]">${escapeHtml(t.subject)}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="text-gray-300">${escapeHtml(t.customer_name)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(t.customer_email)}</div>
                </td>
                <td class="px-4 py-3"><span class="text-xs text-gray-400 capitalize">${escapeHtml((t.category||'general').replace(/_/g, ' '))}</span></td>
                <td class="px-4 py-3">${priorityBadge(t.priority)}</td>
                <td class="px-4 py-3">${statusBadge(t.status)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(t.created_at)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="viewTicket(${t.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors" title="View"><i class="fas fa-eye text-xs"></i></button>
                        <button onclick="updateTicketStatus(${t.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Update Status"><i class="fas fa-edit text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    window.viewTicket = async function(id) {
        openModal('ticket-detail-modal');
        const modalBody = document.getElementById('ticket-modal-body');
        if (!modalBody) return;
        modalBody.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';

        // Get ticket details from the already-loaded list
        const ticketsResult = await api('get_support_tickets', {}, 'GET');
        const ticket = ticketsResult.tickets?.find(t => t.id == id);
        if (!ticket) { modalBody.innerHTML = '<p class="text-red-400">Ticket not found</p>'; return; }

        // Get replies
        const repliesResult = await api('get_ticket_replies', { ticket_id: id }, 'GET');
        const replies = repliesResult.replies || [];

        document.getElementById('ticket-modal-title').innerHTML = `<i class="fas fa-ticket-alt mr-2 text-brand-400"></i>${escapeHtml(ticket.ticket_number)} — ${escapeHtml(ticket.subject)}`;

        modalBody.innerHTML = `
        <div class="space-y-4">
            <!-- Ticket Info -->
            <div class="grid grid-cols-2 gap-4 p-4 rounded-xl bg-white/5">
                <div><span class="text-xs text-gray-500">Customer</span><div class="text-sm font-medium">${escapeHtml(ticket.customer_name)}</div><div class="text-xs text-gray-400">${escapeHtml(ticket.customer_email)}</div></div>
                <div><span class="text-xs text-gray-500">Phone</span><div class="text-sm">${escapeHtml(ticket.customer_phone || '—')}</div></div>
                <div><span class="text-xs text-gray-500">Status</span><div class="mt-1">${statusBadge(ticket.status)}</div></div>
                <div><span class="text-xs text-gray-500">Priority</span><div class="mt-1">${priorityBadge(ticket.priority)}</div></div>
                <div class="col-span-2"><span class="text-xs text-gray-500">Category</span><div class="text-sm capitalize">${escapeHtml((ticket.category||'').replace(/_/g, ' '))}</div></div>
            </div>

            <!-- Description -->
            <div class="p-4 rounded-xl bg-white/5">
                <span class="text-xs text-gray-500 block mb-2">Description</span>
                <p class="text-sm text-gray-300 whitespace-pre-wrap">${escapeHtml(ticket.description)}</p>
            </div>

            ${ticket.admin_notes ? `<div class="p-4 rounded-xl bg-yellow-500/5 border border-yellow-500/10">
                <span class="text-xs text-yellow-400 block mb-2"><i class="fas fa-sticky-note mr-1"></i>Admin Notes</span>
                <p class="text-sm text-gray-300 whitespace-pre-wrap">${escapeHtml(ticket.admin_notes)}</p>
            </div>` : ''}

            <!-- Replies -->
            <div>
                <h4 class="text-sm font-semibold text-gray-400 mb-3">Conversation (${replies.length})</h4>
                <div class="space-y-3 max-h-60 overflow-y-auto">
                    ${replies.length === 0 ? '<p class="text-sm text-gray-500">No replies yet</p>' :
                    replies.map(r => `
                        <div class="p-3 rounded-xl ${r.reply_type === 'admin' ? 'bg-brand-500/10 border border-brand-500/15 ml-4' : 'bg-white/5 mr-4'}">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-medium ${r.reply_type === 'admin' ? 'text-brand-400' : 'text-gray-300'}">${escapeHtml(r.author_name)}</span>
                                <span class="text-xs text-gray-500">${formatDateTime(r.created_at)}</span>
                            </div>
                            <p class="text-sm text-gray-300 whitespace-pre-wrap">${escapeHtml(r.message)}</p>
                            ${r.is_internal ? '<span class="text-xs text-yellow-500 mt-1 inline-block"><i class="fas fa-lock mr-1"></i>Internal</span>' : ''}
                        </div>
                    `).join('')}
                </div>
            </div>

            <!-- Reply Form -->
            <div class="border-t border-white/5 pt-4">
                <h4 class="text-sm font-semibold text-gray-400 mb-2">Add Reply</h4>
                <textarea id="ticket-reply-msg" rows="3" placeholder="Type your reply..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none mb-3"></textarea>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-xs text-gray-400 cursor-pointer">
                        <input type="checkbox" id="ticket-reply-internal" class="rounded border-white/20">
                        Internal note (not visible to customer)
                    </label>
                    <button onclick="submitTicketReply(${id})" class="px-4 py-2 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-reply mr-1.5"></i>Send Reply</button>
                </div>
            </div>
        </div>`;
    };

    window.submitTicketReply = async function(ticketId) {
        const message = document.getElementById('ticket-reply-msg')?.value?.trim();
        if (!message) { toast('Please enter a reply message', 'warning'); return; }

        const is_internal = document.getElementById('ticket-reply-internal')?.checked ? '1' : '';
        const result = await api('reply_ticket', { ticket_id: ticketId, message, is_internal });
        if (result.success) {
            toast('Reply sent');
            viewTicket(ticketId); // Refresh the modal
            fetchTickets(); // Refresh the table
        } else {
            toast(result.message || 'Failed to send reply', 'error');
        }
    };

    window.updateTicketStatus = async function(id) {
        const statuses = ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'];
        // Build a small inline modal inside ticket-detail-modal or create a temporary one
        const existing = document.getElementById('status-picker-overlay');
        if (existing) existing.remove();

        const overlay = document.createElement('div');
        overlay.id = 'status-picker-overlay';
        overlay.className = 'fixed inset-0 z-[60] flex items-center justify-center';
        overlay.innerHTML = `
            <div class="absolute inset-0 bg-black/50" onclick="document.getElementById('status-picker-overlay')?.remove()"></div>
            <div class="relative z-10 bg-surface-900 rounded-2xl border border-white/10 w-full max-w-xs p-6">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-bold text-white"><i class="fas fa-exchange-alt mr-2 text-brand-400"></i>Update Ticket Status</h4>
                    <button onclick="document.getElementById('status-picker-overlay')?.remove()" class="text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="space-y-2">
                    ${statuses.map(s => `<button onclick="applyTicketStatus(${id}, '${s}')" class="w-full text-left p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors flex items-center justify-between"><span class="text-sm">${statusBadge(s)}</span><i class="fas fa-chevron-right text-xs text-gray-600"></i></button>`).join('')}
                </div>
            </div>`;
        document.body.appendChild(overlay);
    };

    window.applyTicketStatus = async function(id, status) {
        document.getElementById('status-picker-overlay')?.remove();
        const result = await api('update_ticket', { id, status });
        if (result.success) { toast('Ticket updated'); fetchTickets(); }
        else toast(result.message || 'Failed', 'error');
    };

    // --- Contact Submissions ---
    async function loadContacts() {
        const container = document.getElementById('support-tab-content');
        if (!container) return;

        container.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-6" id="contact-stats"></div>
        <div class="bg-surface-900 rounded-2xl border border-white/5">
            <div class="p-4 flex flex-wrap items-center gap-3 border-b border-white/5">
                <div class="relative flex-1 min-w-[200px]">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                    <input id="contacts-search" type="text" placeholder="Search contacts..." class="w-full pl-10 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 transition-colors">
                </div>
                <select id="contacts-status-filter" class="px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-gray-300 focus:outline-none focus:border-brand-500">
                    <option value="">All Statuses</option>
                    <option value="new">New</option>
                    <option value="contacted">Contacted</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-400 text-xs uppercase tracking-wider border-b border-white/5">
                            <th class="px-4 py-3 text-left font-medium">Name</th>
                            <th class="px-4 py-3 text-left font-medium">Contact</th>
                            <th class="px-4 py-3 text-left font-medium">Services</th>
                            <th class="px-4 py-3 text-left font-medium">Timeline</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Date</th>
                            <th class="px-4 py-3 text-left font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="contacts-table-body">
                        <tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Loading contacts...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>`;

        fetchContacts();
        document.getElementById('contacts-search')?.addEventListener('input', debounce(fetchContacts, 300));
        document.getElementById('contacts-status-filter')?.addEventListener('change', fetchContacts);
    }

    async function fetchContacts() {
        const search = document.getElementById('contacts-search')?.value || '';
        const status = document.getElementById('contacts-status-filter')?.value || '';

        const result = await api('get_contacts', { search, status }, 'GET');
        const tbody = document.getElementById('contacts-table-body');
        if (!tbody) return;

        // Update stat cards
        const statsDiv = document.getElementById('contact-stats');
        if (statsDiv && result.status_counts) {
            const sc = result.status_counts;
            statsDiv.innerHTML = `
                ${pipelineCard('New', sc.new || 0, 'bg-blue-500/15 text-blue-400')}
                ${pipelineCard('Contacted', sc.contacted || 0, 'bg-yellow-500/15 text-yellow-400')}
                ${pipelineCard('In Progress', sc.in_progress || 0, 'bg-purple-500/15 text-purple-400')}
                ${pipelineCard('Completed', sc.completed || 0, 'bg-green-500/15 text-green-400')}
                ${pipelineCard('Cancelled', sc.cancelled || 0, 'bg-red-500/15 text-red-400')}
            `;
        }

        if (!result.success || !result.contacts?.length) {
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-inbox text-3xl mb-3 block opacity-40"></i>No contact submissions found.</td></tr>`;
            return;
        }

        tbody.innerHTML = result.contacts.map(c => `
            <tr class="border-t border-white/5 hover:bg-white/[0.02] transition-colors">
                <td class="px-4 py-3">
                    <div class="font-medium text-white">${escapeHtml(c.name)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(c.company || '')}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="text-gray-300">${escapeHtml(c.email)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(c.phone || '')}</div>
                </td>
                <td class="px-4 py-3 text-xs text-gray-400 max-w-[150px] truncate">${escapeHtml(c.services || '—')}</td>
                <td class="px-4 py-3 text-xs text-gray-400">${escapeHtml(c.timeline || '—')}</td>
                <td class="px-4 py-3">${statusBadge(c.status)}</td>
                <td class="px-4 py-3 text-gray-400 text-xs">${formatDate(c.created_at)}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1">
                        <button onclick="viewContact(${c.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white transition-colors" title="View"><i class="fas fa-eye text-xs"></i></button>
                        <button onclick="updateContactStatus(${c.id})" class="p-1.5 rounded-lg hover:bg-white/10 text-gray-400 hover:text-brand-400 transition-colors" title="Update Status"><i class="fas fa-edit text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    window.viewContact = async function(id) {
        openModal('contact-detail-modal');
        const modalBody = document.getElementById('contact-modal-body');
        if (!modalBody) return;

        const result = await api('get_contacts', {}, 'GET');
        const contact = result.contacts?.find(c => c.id == id);
        if (!contact) { modalBody.innerHTML = '<p class="text-red-400">Contact not found</p>'; return; }

        modalBody.innerHTML = `
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4 p-4 rounded-xl bg-white/5">
                <div><span class="text-xs text-gray-500">Name</span><div class="text-sm font-medium">${escapeHtml(contact.name)}</div></div>
                <div><span class="text-xs text-gray-500">Company</span><div class="text-sm">${escapeHtml(contact.company || '—')}</div></div>
                <div><span class="text-xs text-gray-500">Email</span><div class="text-sm text-brand-400">${escapeHtml(contact.email)}</div></div>
                <div><span class="text-xs text-gray-500">Phone</span><div class="text-sm">${escapeHtml(contact.phone || '—')}</div></div>
                <div><span class="text-xs text-gray-500">Services</span><div class="text-sm">${escapeHtml(contact.services || '—')}</div></div>
                <div><span class="text-xs text-gray-500">Timeline</span><div class="text-sm">${escapeHtml(contact.timeline || '—')}</div></div>
                <div><span class="text-xs text-gray-500">Status</span><div class="mt-1">${statusBadge(contact.status)}</div></div>
                <div><span class="text-xs text-gray-500">Priority</span><div class="mt-1">${priorityBadge(contact.priority || 'medium')}</div></div>
            </div>
            ${contact.message ? `<div class="p-4 rounded-xl bg-white/5">
                <span class="text-xs text-gray-500 block mb-2">Message</span>
                <p class="text-sm text-gray-300 whitespace-pre-wrap">${escapeHtml(contact.message)}</p>
            </div>` : ''}
            ${contact.notes ? `<div class="p-4 rounded-xl bg-yellow-500/5 border border-yellow-500/10">
                <span class="text-xs text-yellow-400 block mb-2"><i class="fas fa-sticky-note mr-1"></i>Notes</span>
                <p class="text-sm text-gray-300 whitespace-pre-wrap">${escapeHtml(contact.notes)}</p>
            </div>` : ''}
            <div class="border-t border-white/5 pt-4">
                <h4 class="text-sm font-semibold text-gray-400 mb-2">Add Notes</h4>
                <textarea id="contact-notes-input" rows="3" placeholder="Add notes about this contact..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 resize-none mb-3">${escapeHtml(contact.notes || '')}</textarea>
                <button onclick="saveContactNotes(${id})" class="px-4 py-2 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-save mr-1.5"></i>Save Notes</button>
            </div>
        </div>`;
    };

    window.saveContactNotes = async function(id) {
        const notes = document.getElementById('contact-notes-input')?.value || '';
        const result = await api('update_contact', { id, notes });
        if (result.success) { toast('Notes saved'); }
        else toast(result.message || 'Failed', 'error');
    };

    window.updateContactStatus = async function(id) {
        const statuses = ['new', 'contacted', 'in_progress', 'completed', 'cancelled'];
        const existing = document.getElementById('status-picker-overlay');
        if (existing) existing.remove();

        const overlay = document.createElement('div');
        overlay.id = 'status-picker-overlay';
        overlay.className = 'fixed inset-0 z-[60] flex items-center justify-center';
        overlay.innerHTML = `
            <div class="absolute inset-0 bg-black/50" onclick="document.getElementById('status-picker-overlay')?.remove()"></div>
            <div class="relative z-10 bg-surface-900 rounded-2xl border border-white/10 w-full max-w-xs p-6">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-bold text-white"><i class="fas fa-exchange-alt mr-2 text-brand-400"></i>Update Contact Status</h4>
                    <button onclick="document.getElementById('status-picker-overlay')?.remove()" class="text-gray-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="space-y-2">
                    ${statuses.map(s => `<button onclick="applyContactStatus(${id}, '${s}')" class="w-full text-left p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors flex items-center justify-between"><span class="text-sm">${statusBadge(s)}</span><i class="fas fa-chevron-right text-xs text-gray-600"></i></button>`).join('')}
                </div>
            </div>`;
        document.body.appendChild(overlay);
    };

    window.applyContactStatus = async function(id, status) {
        document.getElementById('status-picker-overlay')?.remove();
        const result = await api('update_contact', { id, status });
        if (result.success) { toast('Contact updated'); fetchContacts(); }
        else toast(result.message || 'Failed', 'error');
    };

    // ==========================================
    // PAGE: SETTINGS
    // ==========================================
    pages.settings = function() {
        pageTitle.textContent = 'Settings';
        content.innerHTML = `
        <div class="grid gap-6 max-w-2xl">
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">Profile</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">First Name</label><input value="${escapeHtml(D.user?.first_name)}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div><label class="block text-xs font-medium text-gray-400 mb-1">Last Name</label><input value="${escapeHtml(D.user?.last_name)}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                    <div class="col-span-2"><label class="block text-xs font-medium text-gray-400 mb-1">Email</label><input value="${escapeHtml(D.user?.email)}" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                </div>
                <button class="mt-4 px-6 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">Save Changes</button>
            </div>
            <div class="bg-surface-900 rounded-2xl border border-white/5 p-6">
                <h3 class="text-lg font-bold mb-4">API Configuration</h3>
                <div><label class="block text-xs font-medium text-gray-400 mb-1">Google Places API Key</label><input type="password" placeholder="Enter API key..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500"></div>
                <p class="text-xs text-gray-500 mt-2">Required for lead search via Google Places. Configure in <code class="text-brand-400">config/api_config.php</code></p>
            </div>
        </div>`;
    };

    // ==========================================
    // MODALS & UTILITIES
    // ==========================================
    window.openModal = function(id) {
        document.getElementById(id)?.classList.remove('hidden');
    };

    window.closeModal = function(id) {
        document.getElementById(id)?.classList.add('hidden');
    };

    function debounce(fn, ms) {
        let t;
        return function(...args) { clearTimeout(t); t = setTimeout(() => fn.apply(this, args), ms); };
    }

    // ==========================================
    // CHATGPT PROMPT TOOL
    // ==========================================
    window.adminGenerateChatGPTPrompt = function() {
        var form = document.getElementById('edit-project-form') || document.getElementById('edit-prospect-form');
        if (!form) { alert('Form not found. Please open a project to edit first.'); return; }
        var fields = form.querySelectorAll('.pf');
        var paths = [];
        fields.forEach(function(f) {
            var p = f.dataset.path;
            if (p && !p.endsWith('-hex')) paths.push(p);
        });
        if (paths.length === 0) {
            form.querySelectorAll('.pb-section-body.hidden').forEach(function(el) { el.classList.remove('hidden'); });
            form.querySelectorAll('.pf').forEach(function(f) {
                var p = f.dataset.path;
                if (p && !p.endsWith('-hex')) paths.push(p);
            });
        }
        if (paths.length === 0) { alert('No template fields found. The form may still be loading.'); return; }

        var businessName = '';
        var bnField = form.querySelector('[data-path="meta.business_name"]');
        if (bnField && bnField.value) businessName = bnField.value;

        var prompt = 'I need you to find business details' + (businessName ? ' for "' + businessName + '"' : '') + ' and return them in the following JSON format. Fill in every field as accurately as possible. If you cannot find a value, use a reasonable professional default. Return ONLY valid JSON, no explanation.\n\n{\n';
        var seen = {};
        paths.forEach(function(p) {
            if (seen[p]) return;
            seen[p] = true;
            prompt += '  "' + p + '": "",\n';
        });
        prompt += '}\n\nNotes:\n- For color fields (e.g. branding.primary_color), use hex codes like #1e3a8a\n- For array fields like services.items.0.title, fill in realistic service names\n- For features/badges (comma-separated), return a comma-separated string\n- For image_url fields, use placeholder URLs from unsplash (https://images.unsplash.com/...)\n- For bio/description fields, write 2-3 professional sentences';

        var promptOutput = document.getElementById('admin-gpt-prompt-output');
        var promptArea = document.getElementById('admin-gpt-prompt-area');
        var pasteArea = document.getElementById('admin-gpt-paste-area');
        if (promptOutput) promptOutput.value = prompt;
        if (promptArea) promptArea.classList.remove('hidden');
        if (pasteArea) pasteArea.classList.add('hidden');
    };

    window.adminTogglePasteArea = function() {
        var pasteArea = document.getElementById('admin-gpt-paste-area');
        var promptArea = document.getElementById('admin-gpt-prompt-area');
        var statusEl = document.getElementById('admin-gpt-apply-status');
        if (pasteArea) pasteArea.classList.toggle('hidden');
        if (promptArea) promptArea.classList.add('hidden');
        if (statusEl) statusEl.textContent = '';
    };

    window.adminCopyPromptToClipboard = function() {
        var ta = document.getElementById('admin-gpt-prompt-output');
        if (!ta) return;
        navigator.clipboard.writeText(ta.value).then(function() {
            var btn = ta.nextElementSibling;
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check mr-1"></i> Copied!';
            setTimeout(function() { btn.innerHTML = orig; }, 2000);
        });
    };

    window.adminApplyGPTResponse = function() {
        var raw = (document.getElementById('admin-gpt-paste-input') || {}).value;
        var statusEl = document.getElementById('admin-gpt-apply-status');
        if (!raw || !raw.trim()) { if (statusEl) statusEl.textContent = 'Paste a response first.'; return; }

        var jsonStr = raw.trim();
        var jsonMatch = jsonStr.match(/```(?:json)?\s*([\s\S]*?)```/);
        if (jsonMatch) jsonStr = jsonMatch[1].trim();

        var data;
        try { data = JSON.parse(jsonStr); } catch(e) {
            if (statusEl) {
                statusEl.textContent = 'Invalid JSON. Make sure ChatGPT returned valid JSON.';
                statusEl.className = 'text-xs text-red-400 ml-2';
            }
            return;
        }

        var form = document.getElementById('edit-project-form') || document.getElementById('edit-prospect-form');
        if (!form) return;

        var filled = 0, total = 0;
        Object.keys(data).forEach(function(path) {
            var val = data[path];
            if (val === null || val === undefined || val === '') return;
            total++;
            var el = form.querySelector('[data-path="' + path + '"]');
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

    // ==========================================
    // INIT
    // ==========================================
    console.log('Admin Dashboard: Initializing, calling navigate()');
    navigate();
    console.log('Admin Dashboard: Initialization complete');

})();
