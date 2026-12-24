/**
 * KF Digitals — Booking Portal Dashboard Page
 * Handles booking requests, form configuration, and settings
 * Registered as pages.booking by user.js hook at bottom.
 */
(function() {
    'use strict';

    const D = window.USER_DATA || {};
    const API = D.api_url || '/assets/php/router.php';
    const CSRF = D.csrf_token || '';

    let bookingTab = 'requests';
    let bookings = [];
    let bookingSettings = {};
    let bookingStats = {};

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
    async function renderBookingPage(contentEl, pageTitleEl) {
        pageTitleEl.textContent = 'Booking Portal';
        if (!D.has_booking) { contentEl.innerHTML = '<p class="text-gray-500">Booking Portal add-on is not active.</p>'; return; }

        contentEl.innerHTML = '<div class="flex items-center justify-center py-20"><div class="animate-spin w-8 h-8 border-2 border-brand-500 border-t-transparent rounded-full"></div></div>';

        // Load all data in parallel
        const [statsRes, bookingsRes, settingsRes] = await Promise.all([
            apiCall('get_bookings'),
            apiCall('get_bookings', { limit: 50 }),
            apiCall('get_booking_settings')
        ]);

        if (statsRes.success) bookingStats = statsRes.stats || {};
        if (bookingsRes.success) bookings = bookingsRes.bookings || [];
        if (settingsRes.success) bookingSettings = settingsRes.settings || {};

        renderMain(contentEl);
    }

    // ─── Render Main ────────────────────────────────────────────────────────────
    function renderMain(containerEl) {
        const stats = renderStats();
        const tabs = renderTabs();
        const content = renderTabContent();
        
        containerEl.innerHTML = `
            <div class="space-y-6">
                ${stats}
                <div class="bg-surface-900 rounded-xl border border-white/5">
                    ${tabs}
                    ${content}
                </div>
            </div>
        `;
        
        bindTabEvents(containerEl);
        bindContentEvents(containerEl);
    }

    // ─── Stats ─────────────────────────────────────────────────────────────────
    function renderStats() {
        return `<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-white">${bookingStats.total || 0}</div>
                        <div class="text-xs text-gray-400">Total Bookings</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-blue-500/15 flex items-center justify-center">
                        <i class="fas fa-calendar text-blue-400"></i>
                    </div>
                </div>
            </div>
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-yellow-400">${bookingStats.pending || 0}</div>
                        <div class="text-xs text-gray-400">Pending</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-yellow-500/15 flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-400"></i>
                    </div>
                </div>
            </div>
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-green-400">${bookingStats.confirmed || 0}</div>
                        <div class="text-xs text-gray-400">Confirmed</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-green-500/15 flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-400"></i>
                    </div>
                </div>
            </div>
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-red-400">${bookingStats.cancelled || 0}</div>
                        <div class="text-xs text-gray-400">Cancelled</div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-red-500/15 flex items-center justify-center">
                        <i class="fas fa-times-circle text-red-400"></i>
                    </div>
                </div>
            </div>
        </div>`;
    }

    // ─── Tabs ───────────────────────────────────────────────────────────────────
    function renderTabs() {
        const tabs = [
            { id: 'requests', label: 'Requests', icon: 'fa-calendar-alt' },
            { id: 'form', label: 'Form Config', icon: 'fa-cog' },
            { id: 'settings', label: 'Settings', icon: 'fa-sliders-h' }
        ];

        return `<div class="flex border-b border-white/10">
            ${tabs.map(tab => `
                <button class="booking-tab px-6 py-3 text-sm font-medium border-b-2 transition-colors ${
                    bookingTab === tab.id 
                        ? 'text-brand-400 border-brand-400' 
                        : 'text-gray-400 border-transparent hover:text-white hover:border-white/20'
                }" data-tab="${tab.id}">
                    <i class="fas ${tab.icon} mr-2"></i>${tab.label}
                </button>
            `).join('')}
        </div>`;
    }

    // ─── Tab Content ─────────────────────────────────────────────────────────────
    function renderTabContent() {
        switch (bookingTab) {
            case 'requests': return renderRequestsTab();
            case 'form': return renderFormTab();
            case 'settings': return renderSettingsTab();
            default: return '<div class="p-8 text-center text-gray-500">Tab not found</div>';
        }
    }

    // ─── Requests Tab ─────────────────────────────────────────────────────────────
    function renderRequestsTab() {
        const statusFilters = ['all', 'pending', 'confirmed', 'cancelled', 'rescheduled'];
        
        return `<div class="p-6">
            <div class="flex flex-wrap gap-2 mb-6">
                ${statusFilters.map(status => `
                    <button class="booking-filter px-4 py-2 text-sm rounded-lg transition-colors ${
                        (window.currentBookingFilter || 'all') === status
                            ? 'bg-brand-500 text-white'
                            : 'bg-surface-800 text-gray-400 hover:bg-surface-700 hover:text-white'
                    }" data-status="${status}">
                        ${status === 'all' ? 'All' : status.charAt(0).toUpperCase() + status.slice(1)}
                    </button>
                `).join('')}
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b border-white/10">
                            <th class="pb-3">Date</th>
                            <th class="pb-3">Visitor</th>
                            <th class="pb-3">Contact</th>
                            <th class="pb-3">Service</th>
                            <th class="pb-3">Preferred Time</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        ${bookings.length === 0 
                            ? '<tr><td colspan="7" class="py-8 text-center text-gray-500">No booking requests found</td></tr>'
                            : bookings.map(booking => renderBookingRow(booking)).join('')
                        }
                    </tbody>
                </table>
            </div>
        </div>`;
    }

    function renderBookingRow(booking) {
        const statusColors = {
            pending: 'bg-yellow-500/20 text-yellow-400',
            confirmed: 'bg-green-500/20 text-green-400',
            cancelled: 'bg-red-500/20 text-red-400',
            rescheduled: 'bg-blue-500/20 text-blue-400'
        };

        return `
            <tr class="hover:bg-white/5 transition-colors">
                <td class="py-4 text-sm">${new Date(booking.created_at).toLocaleDateString()}</td>
                <td class="py-4">
                    <div class="text-sm font-medium">${esc(booking.visitor_name)}</div>
                    ${booking.admin_notes ? `<div class="text-xs text-gray-500 mt-1">${esc(booking.admin_notes)}</div>` : ''}
                </td>
                <td class="py-4 text-sm">
                    <div>${esc(booking.visitor_email)}</div>
                    ${booking.visitor_phone ? `<div class="text-gray-400">${esc(booking.visitor_phone)}</div>` : ''}
                </td>
                <td class="py-4 text-sm">${esc(booking.service_type || 'N/A')}</td>
                <td class="py-4 text-sm">
                    ${booking.preferred_date ? `${new Date(booking.preferred_date).toLocaleDateString()} ${booking.preferred_time || ''}` : 'N/A'}
                    ${booking.reschedule_date ? `<div class="text-xs text-blue-400">Rescheduled to ${new Date(booking.reschedule_date).toLocaleDateString()} ${booking.reschedule_time || ''}</div>` : ''}
                </td>
                <td class="py-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusColors[booking.status] || 'bg-gray-500/20 text-gray-400'}">
                        ${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}
                    </span>
                </td>
                <td class="py-4">
                    <div class="flex gap-2">
                        ${booking.status === 'pending' ? `
                            <button class="booking-action px-3 py-1 text-xs bg-green-500/20 text-green-400 rounded hover:bg-green-500/30" data-booking-id="${booking.id}" data-action="accept">
                                <i class="fas fa-check mr-1"></i>Accept
                            </button>
                            <button class="booking-action px-3 py-1 text-xs bg-red-500/20 text-red-400 rounded hover:bg-red-500/30" data-booking-id="${booking.id}" data-action="cancel">
                                <i class="fas fa-times mr-1"></i>Cancel
                            </button>
                            <button class="booking-action px-3 py-1 text-xs bg-blue-500/20 text-blue-400 rounded hover:bg-blue-500/30" data-booking-id="${booking.id}" data-action="reschedule">
                                <i class="fas fa-calendar-alt mr-1"></i>Reschedule
                            </button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
    }

    // ─── Form Config Tab ───────────────────────────────────────────────────────────
    function renderFormTab() {
        const services     = typeof bookingSettings.services_json === 'string'      ? JSON.parse(bookingSettings.services_json || '[]')      : (bookingSettings.services_json || []);
        const availableDays  = typeof bookingSettings.available_days_json === 'string'  ? JSON.parse(bookingSettings.available_days_json || '[]')  : (bookingSettings.available_days_json || []);
        const availableHours = typeof bookingSettings.available_hours_json === 'string' ? JSON.parse(bookingSettings.available_hours_json || '[]') : (bookingSettings.available_hours_json || []);
        
        // Parse consultation types with defaults for lawyers templates
        let consultationTypes = typeof bookingSettings.consultation_types_json === 'string' 
            ? JSON.parse(bookingSettings.consultation_types_json || '[]') 
            : (bookingSettings.consultation_types_json || []);
        
        // Default consultation types if empty
        if (!consultationTypes || consultationTypes.length === 0) {
            consultationTypes = [
                {value: 'in-person', title: 'In-Person Meeting', subtitle: 'Meet at our office'},
                {value: 'video', title: 'Video Call', subtitle: 'Zoom or similar platform'},
                {value: 'phone', title: 'Phone Call', subtitle: 'Traditional call'}
            ];
        }
        
        // Check if user has a lawyers template to show consultation types editor
        const hasLawyersTemplate = D.user_template && (D.user_template.template_slug || '').match(/lawyers/);

        return `<div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Form Title</label>
                    <input type="text" id="form-title" class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" value="${esc(bookingSettings.form_title || '')}">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Form Subtitle</label>
                    <input type="text" id="form-subtitle" class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" value="${esc(bookingSettings.form_subtitle || '')}">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Service Types</label>
                <div id="services-list" class="space-y-2 mb-3">
                    ${services.map((service, i) => `
                        <div class="flex gap-2">
                            <input type="text" class="service-input flex-1 px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" value="${esc(service)}" data-index="${i}">
                            <button class="remove-service px-3 py-2 bg-red-500/20 text-red-400 rounded hover:bg-red-500/30" data-index="${i}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `).join('')}
                </div>
                <button class="add-service px-4 py-2 bg-brand-500 text-white rounded-lg hover:bg-brand-600">
                    <i class="fas fa-plus mr-2"></i>Add Service
                </button>
            </div>

            ${hasLawyersTemplate ? `
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Consultation Methods</label>
                <p class="text-xs text-gray-500 mb-3">Customize the consultation type options visitors can select</p>
                <div id="consultation-types-list" class="space-y-2 mb-3">
                    ${consultationTypes.map((type, i) => `
                        <div class="consultation-type-row flex gap-2 items-start" data-index="${i}">
                            <div class="flex-1 space-y-2">
                                <input type="text" class="consultation-value w-full px-3 py-2 bg-surface-800 border border-white/10 rounded-lg text-white text-sm" placeholder="Value (e.g. in-person)" value="${esc(type.value || '')}">
                                <input type="text" class="consultation-title w-full px-3 py-2 bg-surface-800 border border-white/10 rounded-lg text-white text-sm" placeholder="Title (e.g. In-Person Meeting)" value="${esc(type.title || '')}">
                                <input type="text" class="consultation-subtitle w-full px-3 py-2 bg-surface-800 border border-white/10 rounded-lg text-gray-400 text-sm" placeholder="Subtitle (e.g. Meet at our office)" value="${esc(type.subtitle || '')}">
                            </div>
                            <button class="remove-consultation-type px-3 py-2 bg-red-500/20 text-red-400 rounded hover:bg-red-500/30" data-index="${i}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `).join('')}
                </div>
                <button class="add-consultation-type px-4 py-2 bg-brand-500 text-white rounded-lg hover:bg-brand-600">
                    <i class="fas fa-plus mr-2"></i>Add Consultation Type
                </button>
            </div>
            ` : ''}

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Available Days</label>
                    <div class="space-y-2">
                        ${['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'].map(day => `
                            <label class="flex items-center">
                                <input type="checkbox" class="available-day mr-2" value="${day}" ${availableDays.includes(day) ? 'checked' : ''}>
                                <span class="text-sm">${day}</span>
                            </label>
                        `).join('')}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Available Hours</label>
                    <select id="available-hours" multiple class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" size="6">
                        ${['9:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM'].map(hour => `
                            <option value="${hour}" ${availableHours.includes(hour) ? 'selected' : ''}>${hour}</option>
                        `).join('')}
                    </select>
                    <div class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select multiple</div>
                </div>
            </div>

            <div class="flex justify-end">
                <button class="save-form-config px-6 py-2 bg-brand-500 text-white rounded-lg hover:bg-brand-600">
                    <i class="fas fa-save mr-2"></i>Save Configuration
                </button>
            </div>
        </div>`;
    }

    // ─── Settings Tab ────────────────────────────────────────────────────────────
    function renderSettingsTab() {
        return `<div class="p-6 space-y-6">
            <div>
                <label class="flex items-center">
                    <input type="checkbox" id="booking-enabled" class="mr-3" ${bookingSettings.is_enabled ? 'checked' : ''}>
                    <span class="text-sm font-medium text-gray-300">Enable Booking Form</span>
                </label>
                <p class="text-xs text-gray-500 mt-1">When disabled, visitors won't see the booking form on your website</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Notification Email</label>
                <input type="email" id="notify-email" class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" value="${esc(bookingSettings.notify_email || '')}">
                <p class="text-xs text-gray-500 mt-1">Email address to receive new booking notifications</p>
            </div>

            <div class="flex justify-end">
                <button class="save-settings px-6 py-2 bg-brand-500 text-white rounded-lg hover:bg-brand-600">
                    <i class="fas fa-save mr-2"></i>Save Settings
                </button>
            </div>
        </div>`;
    }

    // ─── Event Binders ─────────────────────────────────────────────────────────────
    function bindTabEvents(container) {
        container.querySelectorAll('.booking-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                bookingTab = tab.dataset.tab;
                renderMain(container);
            });
        });
    }

    function bindContentEvents(container) {
        // Filter buttons
        container.querySelectorAll('.booking-filter').forEach(btn => {
            btn.addEventListener('click', async () => {
                window.currentBookingFilter = btn.dataset.status;
                const res = await apiCall('get_bookings', { status: btn.dataset.status });
                if (res.success) {
                    bookings = res.bookings || [];
                    renderMain(container);
                }
            });
        });

        // Booking actions
        container.querySelectorAll('.booking-action').forEach(btn => {
            btn.addEventListener('click', () => {
                const bookingId = btn.dataset.bookingId;
                const action = btn.dataset.action;
                showBookingActionModal(bookingId, action);
            });
        });

        // Form config
        container.querySelector('.add-service')?.addEventListener('click', () => {
            const servicesList = container.querySelector('#services-list');
            const index = servicesList.children.length;
            const serviceHtml = `
                <div class="flex gap-2">
                    <input type="text" class="service-input flex-1 px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" data-index="${index}">
                    <button class="remove-service px-3 py-2 bg-red-500/20 text-red-400 rounded hover:bg-red-500/30" data-index="${index}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            servicesList.insertAdjacentHTML('beforeend', serviceHtml);
        });

        container.querySelectorAll('.remove-service').forEach(btn => {
            btn.addEventListener('click', () => {
                btn.parentElement.remove();
            });
        });
        
        // Consultation types editor
        container.querySelector('.add-consultation-type')?.addEventListener('click', () => {
            const list = container.querySelector('#consultation-types-list');
            const index = list.children.length;
            const html = `
                <div class="consultation-type-row flex gap-2 items-start" data-index="${index}">
                    <div class="flex-1 space-y-2">
                        <input type="text" class="consultation-value w-full px-3 py-2 bg-surface-800 border border-white/10 rounded-lg text-white text-sm" placeholder="Value (e.g. in-person)">
                        <input type="text" class="consultation-title w-full px-3 py-2 bg-surface-800 border border-white/10 rounded-lg text-white text-sm" placeholder="Title (e.g. In-Person Meeting)">
                        <input type="text" class="consultation-subtitle w-full px-3 py-2 bg-surface-800 border border-white/10 rounded-lg text-gray-400 text-sm" placeholder="Subtitle (e.g. Meet at our office)">
                    </div>
                    <button class="remove-consultation-type px-3 py-2 bg-red-500/20 text-red-400 rounded hover:bg-red-500/30" data-index="${index}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', html);
            bindConsultationTypeRemoveButtons(container);
        });
        
        function bindConsultationTypeRemoveButtons(container) {
            container.querySelectorAll('.remove-consultation-type').forEach(btn => {
                btn.addEventListener('click', () => {
                    btn.closest('.consultation-type-row').remove();
                });
            });
        }
        bindConsultationTypeRemoveButtons(container);

        container.querySelector('.save-form-config')?.addEventListener('click', async () => {
            const services = Array.from(container.querySelectorAll('.service-input')).map(input => input.value).filter(v => v.trim());
            const availableDays = Array.from(container.querySelectorAll('.available-day:checked')).map(cb => cb.value);
            const availableHours = Array.from(container.querySelector('#available-hours').selectedOptions).map(opt => opt.value);
            
            // Build consultation types array
            const consultationTypes = [];
            container.querySelectorAll('.consultation-type-row').forEach(row => {
                const value = row.querySelector('.consultation-value')?.value?.trim();
                const title = row.querySelector('.consultation-title')?.value?.trim();
                const subtitle = row.querySelector('.consultation-subtitle')?.value?.trim();
                if (value && title) {
                    consultationTypes.push({ value, title, subtitle });
                }
            });
            
            const data = {
                form_title: container.querySelector('#form-title').value,
                form_subtitle: container.querySelector('#form-subtitle').value,
                services_json: JSON.stringify(services),
                available_days_json: JSON.stringify(availableDays),
                available_hours_json: JSON.stringify(availableHours),
                consultation_types_json: JSON.stringify(consultationTypes)
            };

            const res = await apiCall('save_booking_settings', data, 'POST');
            toast(res.message || 'Configuration saved', res.success ? 'success' : 'error');
            if (res.success) {
                const settingsRes = await apiCall('get_booking_settings');
                if (settingsRes.success) bookingSettings = settingsRes.settings || {};
            }
        });

        // Settings
        container.querySelector('.save-settings')?.addEventListener('click', async () => {
            const data = {
                is_enabled: container.querySelector('#booking-enabled').checked ? 1 : 0,
                notify_email: container.querySelector('#notify-email').value
            };

            const res = await apiCall('save_booking_settings', data, 'POST');
            toast(res.message || 'Settings saved', res.success ? 'success' : 'error');
            if (res.success) {
                const settingsRes = await apiCall('get_booking_settings');
                if (settingsRes.success) bookingSettings = settingsRes.settings || {};
            }
        });
    }

    // ─── Booking Action Modal ─────────────────────────────────────────────────────
    function showBookingActionModal(bookingId, action) {
        const booking = bookings.find(b => b.id == bookingId);
        if (!booking) return;

        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="bg-surface-900 rounded-xl border border-white/10 max-w-md w-full p-6">
                <h3 class="text-lg font-bold mb-4">
                    ${action === 'accept' ? 'Accept Booking' : action === 'cancel' ? 'Cancel Booking' : 'Reschedule Booking'}
                </h3>
                <div class="space-y-4">
                    <div class="text-sm text-gray-400">
                        <div><strong>Visitor:</strong> ${esc(booking.visitor_name)}</div>
                        <div><strong>Email:</strong> ${esc(booking.visitor_email)}</div>
                        <div><strong>Service:</strong> ${esc(booking.service_type || 'N/A')}</div>
                        <div><strong>Preferred:</strong> ${booking.preferred_date ? new Date(booking.preferred_date).toLocaleDateString() + ' ' + (booking.preferred_time || '') : 'N/A'}</div>
                    </div>
                    ${action === 'reschedule' ? `
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">New Date</label>
                            <input type="date" id="reschedule-date" class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">New Time</label>
                            <select id="reschedule-time" class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white">
                                <option value="">Select time</option>
                                ${['9:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM'].map(time => 
                                    `<option value="${time}">${time}</option>`
                                ).join('')}
                            </select>
                        </div>
                    ` : ''}
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Admin Notes</label>
                        <textarea id="admin-notes" rows="3" class="w-full px-4 py-2 bg-surface-800 border border-white/10 rounded-lg text-white" placeholder="Add notes..."></textarea>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button class="confirm-action flex-1 px-4 py-2 bg-brand-500 text-white rounded-lg hover:bg-brand-600">
                        ${action === 'accept' ? 'Accept' : action === 'cancel' ? 'Cancel' : 'Reschedule'}
                    </button>
                    <button class="cancel-action px-4 py-2 bg-surface-700 text-white rounded-lg hover:bg-surface-600">
                        Cancel
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        modal.querySelector('.confirm-action').addEventListener('click', async () => {
            const data = {
                booking_id: bookingId,
                action: action,
                admin_notes: modal.querySelector('#admin-notes').value
            };

            if (action === 'reschedule') {
                data.reschedule_date = modal.querySelector('#reschedule-date').value;
                data.reschedule_time = modal.querySelector('#reschedule-time').value;
            }

            const res = await apiCall('update_booking', data);
            toast(res.message || 'Booking updated', res.success ? 'success' : 'error');
            
            if (res.success) {
                modal.remove();
                // Refresh bookings list
                const bookingsRes = await apiCall('get_bookings', { status: window.currentBookingFilter || 'all' });
                if (bookingsRes.success) {
                    bookings = bookingsRes.bookings || [];
                    const contentEl = document.getElementById('page-content');
                    if (contentEl) renderMain(contentEl);
                }
            }
        });

        modal.querySelector('.cancel-action').addEventListener('click', () => {
            modal.remove();
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.remove();
        });
    }

    // ─── Expose to page router ────────────────────────────────────────────────────────
    window._bookingRenderPage = renderBookingPage;
})();
