/**
 * KF Digitals 2.0 - Main Application JavaScript
 * Core functionality, utilities, and UI interactions
 */

(function() {
    'use strict';

    // ============================================
    // CONFIGURATION
    // ============================================

    const CONFIG = {
        apiUrl: '/assets/php/router.php',
        csrfTokenName: 'csrf_token',
        toastDuration: 5000,
        animationDuration: 300
    };

    // ============================================
    // UTILITY FUNCTIONS
    // ============================================

    const Utils = {
        /**
         * Make an AJAX request
         * @param {string} action - API action
         * @param {Object} data - Request data
         * @param {string} method - HTTP method
         * @returns {Promise}
         */
        async api(action, data = {}, method = 'POST') {
            const csrfToken = document.querySelector(`meta[name="${CONFIG.csrfTokenName}"]`)?.content || '';
            
            const options = {
                method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                }
            };

            let url = `${CONFIG.apiUrl}?action=${action}`;

            if (method === 'GET') {
                const params = new URLSearchParams(data);
                url += '&' + params.toString();
            } else {
                const formData = new FormData();
                formData.append(CONFIG.csrfTokenName, csrfToken);
                for (const [key, value] of Object.entries(data)) {
                    formData.append(key, value);
                }
                options.body = formData;
            }

            try {
                const response = await fetch(url, options);
                const result = await response.json();
                return result;
            } catch (error) {
                console.error('API Error:', error);
                return { success: false, message: 'Network error. Please try again.' };
            }
        },

        /**
         * Debounce function
         * @param {Function} func
         * @param {number} wait
         * @returns {Function}
         */
        debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Throttle function
         * @param {Function} func
         * @param {number} limit
         * @returns {Function}
         */
        throttle(func, limit) {
            let inThrottle;
            return function(...args) {
                if (!inThrottle) {
                    func.apply(this, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },

        /**
         * Format currency
         * @param {number} amount
         * @param {string} currency
         * @returns {string}
         */
        formatCurrency(amount, currency = 'USD') {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency
            }).format(amount);
        },

        /**
         * Format date
         * @param {string|Date} date
         * @param {Object} options
         * @returns {string}
         */
        formatDate(date, options = {}) {
            const defaultOptions = {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            };
            return new Date(date).toLocaleDateString('en-US', { ...defaultOptions, ...options });
        },

        /**
         * Escape HTML
         * @param {string} str
         * @returns {string}
         */
        escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        },

        /**
         * Generate unique ID
         * @returns {string}
         */
        generateId() {
            return 'id_' + Math.random().toString(36).substr(2, 9);
        },

        /**
         * Check if element is in viewport
         * @param {Element} el
         * @returns {boolean}
         */
        isInViewport(el) {
            const rect = el.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.left >= 0 &&
                rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                rect.right <= (window.innerWidth || document.documentElement.clientWidth)
            );
        },

        /**
         * Smooth scroll to element
         * @param {string|Element} target
         * @param {number} offset
         */
        scrollTo(target, offset = 0) {
            const element = typeof target === 'string' ? document.querySelector(target) : target;
            if (element) {
                const top = element.getBoundingClientRect().top + window.pageYOffset - offset;
                window.scrollTo({ top, behavior: 'smooth' });
            }
        }
    };

    // ============================================
    // TOAST NOTIFICATIONS
    // ============================================

    const Toast = {
        container: null,

        init() {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        },

        show(message, type = 'info', duration = CONFIG.toastDuration) {
            if (!this.container) this.init();

            const icons = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                warning: 'fas fa-exclamation-triangle',
                info: 'fas fa-info-circle'
            };

            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="toast-icon ${icons[type]}"></i>
                <span class="toast-message">${Utils.escapeHtml(message)}</span>
                <button class="toast-close" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            `;

            this.container.appendChild(toast);

            // Trigger animation
            requestAnimationFrame(() => {
                toast.classList.add('active');
            });

            // Close button
            toast.querySelector('.toast-close').addEventListener('click', () => {
                this.hide(toast);
            });

            // Auto-hide
            if (duration > 0) {
                setTimeout(() => this.hide(toast), duration);
            }

            return toast;
        },

        hide(toast) {
            toast.classList.remove('active');
            setTimeout(() => toast.remove(), CONFIG.animationDuration);
        },

        success(message, duration) {
            return this.show(message, 'success', duration);
        },

        error(message, duration) {
            return this.show(message, 'error', duration);
        },

        warning(message, duration) {
            return this.show(message, 'warning', duration);
        },

        info(message, duration) {
            return this.show(message, 'info', duration);
        }
    };

    // ============================================
    // MODAL SYSTEM
    // ============================================

    const Modal = {
        activeModals: [],

        open(modalId) {
            const modal = document.getElementById(modalId);
            const backdrop = document.querySelector('.modal-backdrop') || this.createBackdrop();

            if (!modal) return;

            backdrop.classList.add('active');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';

            this.activeModals.push(modal);

            // Focus first input
            const firstInput = modal.querySelector('input, textarea, select, button');
            if (firstInput) firstInput.focus();

            // Trap focus
            modal.addEventListener('keydown', this.trapFocus);
        },

        close(modalId) {
            const modal = modalId ? document.getElementById(modalId) : this.activeModals[this.activeModals.length - 1];
            
            if (!modal) return;

            modal.classList.remove('active');
            this.activeModals = this.activeModals.filter(m => m !== modal);

            if (this.activeModals.length === 0) {
                const backdrop = document.querySelector('.modal-backdrop');
                if (backdrop) backdrop.classList.remove('active');
                document.body.style.overflow = '';
            }

            modal.removeEventListener('keydown', this.trapFocus);
        },

        closeAll() {
            this.activeModals.forEach(modal => {
                modal.classList.remove('active');
            });
            this.activeModals = [];

            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) backdrop.classList.remove('active');
            document.body.style.overflow = '';
        },

        createBackdrop() {
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop';
            backdrop.addEventListener('click', () => this.close());
            document.body.appendChild(backdrop);
            return backdrop;
        },

        trapFocus(e) {
            if (e.key !== 'Tab') return;

            const modal = e.currentTarget;
            const focusableElements = modal.querySelectorAll(
                'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
            );
            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];

            if (e.shiftKey && document.activeElement === firstElement) {
                e.preventDefault();
                lastElement.focus();
            } else if (!e.shiftKey && document.activeElement === lastElement) {
                e.preventDefault();
                firstElement.focus();
            }
        },

        confirm(message, options = {}) {
            return new Promise((resolve) => {
                const id = Utils.generateId();
                const modal = document.createElement('div');
                modal.id = id;
                modal.className = 'modal';
                modal.innerHTML = `
                    <div class="modal-header">
                        <h3 class="modal-title">${options.title || 'Confirm'}</h3>
                        <button class="modal-close" data-action="cancel">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>${Utils.escapeHtml(message)}</p>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-ghost" data-action="cancel">
                            ${options.cancelText || 'Cancel'}
                        </button>
                        <button class="btn btn-primary" data-action="confirm">
                            ${options.confirmText || 'Confirm'}
                        </button>
                    </div>
                `;

                document.body.appendChild(modal);

                modal.querySelectorAll('[data-action]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const action = btn.dataset.action;
                        this.close(id);
                        setTimeout(() => modal.remove(), CONFIG.animationDuration);
                        resolve(action === 'confirm');
                    });
                });

                this.open(id);
            });
        }
    };

    // ============================================
    // FORM HANDLING
    // ============================================

    const Form = {
        /**
         * Serialize form data to object
         * @param {HTMLFormElement} form
         * @returns {Object}
         */
        serialize(form) {
            const formData = new FormData(form);
            const data = {};
            for (const [key, value] of formData.entries()) {
                if (data[key]) {
                    if (!Array.isArray(data[key])) {
                        data[key] = [data[key]];
                    }
                    data[key].push(value);
                } else {
                    data[key] = value;
                }
            }
            return data;
        },

        /**
         * Validate form
         * @param {HTMLFormElement} form
         * @returns {boolean}
         */
        validate(form) {
            let isValid = true;
            const inputs = form.querySelectorAll('[required], [data-validate]');

            inputs.forEach(input => {
                const error = this.validateInput(input);
                if (error) {
                    this.showError(input, error);
                    isValid = false;
                } else {
                    this.clearError(input);
                }
            });

            return isValid;
        },

        /**
         * Validate single input
         * @param {HTMLInputElement} input
         * @returns {string|null}
         */
        validateInput(input) {
            const value = input.value.trim();
            const type = input.type;
            const rules = input.dataset.validate?.split('|') || [];

            // Required check
            if (input.required && !value) {
                return 'This field is required';
            }

            // Type-specific validation
            if (value) {
                if (type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                    return 'Please enter a valid email address';
                }

                if (type === 'tel' && !/^[\d\s\-\+\(\)]+$/.test(value)) {
                    return 'Please enter a valid phone number';
                }

                if (type === 'url' && !/^https?:\/\/.+/.test(value)) {
                    return 'Please enter a valid URL';
                }
            }

            // Custom rules
            for (const rule of rules) {
                const [ruleName, ruleValue] = rule.split(':');

                switch (ruleName) {
                    case 'min':
                        if (value.length < parseInt(ruleValue)) {
                            return `Must be at least ${ruleValue} characters`;
                        }
                        break;
                    case 'max':
                        if (value.length > parseInt(ruleValue)) {
                            return `Must be no more than ${ruleValue} characters`;
                        }
                        break;
                    case 'match':
                        const matchInput = document.getElementById(ruleValue);
                        if (matchInput && value !== matchInput.value) {
                            return 'Values do not match';
                        }
                        break;
                }
            }

            return null;
        },

        /**
         * Show error message
         * @param {HTMLInputElement} input
         * @param {string} message
         */
        showError(input, message) {
            input.classList.add('is-invalid');
            
            let errorEl = input.parentElement.querySelector('.form-error');
            if (!errorEl) {
                errorEl = document.createElement('div');
                errorEl.className = 'form-error';
                input.parentElement.appendChild(errorEl);
            }
            errorEl.textContent = message;
        },

        /**
         * Clear error message
         * @param {HTMLInputElement} input
         */
        clearError(input) {
            input.classList.remove('is-invalid');
            const errorEl = input.parentElement.querySelector('.form-error');
            if (errorEl) errorEl.remove();
        },

        /**
         * Set loading state
         * @param {HTMLFormElement} form
         * @param {boolean} loading
         */
        setLoading(form, loading) {
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = loading;
                if (loading) {
                    submitBtn.dataset.originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="spinner"></span> Loading...';
                } else if (submitBtn.dataset.originalText) {
                    submitBtn.innerHTML = submitBtn.dataset.originalText;
                }
            }
        }
    };

    // ============================================
    // NAVIGATION
    // ============================================

    const Navigation = {
        init() {
            this.navbar = document.querySelector('.navbar');
            this.mobileToggle = document.querySelector('.navbar-toggle');
            this.mobileNav = document.querySelector('.navbar-nav');

            if (this.navbar) {
                this.handleScroll();
                window.addEventListener('scroll', Utils.throttle(() => this.handleScroll(), 100));
            }

            if (this.mobileToggle) {
                this.mobileToggle.addEventListener('click', () => this.toggleMobile());
            }

            // Smooth scroll for anchor links (exclude SPA navigation links)
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', (e) => {
                    const href = anchor.getAttribute('href');
                    // Skip SPA navigation links (sidebar-link class used in dashboards)
                    if (href !== '#' && !anchor.classList.contains('sidebar-link')) {
                        e.preventDefault();
                        Utils.scrollTo(href, 80);
                        this.closeMobile();
                    }
                });
            });

            // Close mobile menu on outside click
            document.addEventListener('click', (e) => {
                if (this.mobileNav?.classList.contains('active') && 
                    !this.mobileNav.contains(e.target) && 
                    !this.mobileToggle?.contains(e.target)) {
                    this.closeMobile();
                }
            });
        },

        handleScroll() {
            if (window.scrollY > 50) {
                this.navbar.classList.add('scrolled');
            } else {
                this.navbar.classList.remove('scrolled');
            }
        },

        toggleMobile() {
            this.mobileNav?.classList.toggle('active');
            this.mobileToggle?.classList.toggle('active');
        },

        closeMobile() {
            this.mobileNav?.classList.remove('active');
            this.mobileToggle?.classList.remove('active');
        }
    };

    // ============================================
    // ANIMATIONS
    // ============================================

    const Animations = {
        init() {
            this.observeElements();
        },

        observeElements() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-in');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });

            document.querySelectorAll('[data-animate]').forEach(el => {
                observer.observe(el);
            });
        }
    };

    // ============================================
    // AUTH MODULE
    // ============================================

    const Auth = {
        async login(email, password, remember = false) {
            const result = await Utils.api('login', { email, password, remember });
            
            if (result.success) {
                Toast.success('Login successful! Redirecting...');
                setTimeout(() => {
                    const redirect = new URLSearchParams(window.location.search).get('redirect');
                    window.location.href = redirect || '/dashboard';
                }, 1000);
            } else {
                Toast.error(result.message);
            }
            
            return result;
        },

        async logout() {
            try {
                const result = await Utils.api('logout');
                if (result.success) {
                    Toast.success('Logged out successfully');
                }
            } catch (e) {
                // Even if API fails, redirect to login
            }
            setTimeout(() => {
                window.location.href = '/login.php';
            }, 500);
        },

        async checkAuth() {
            return await Utils.api('check_auth', {}, 'GET');
        }
    };

    // ============================================
    // INITIALIZATION
    // ============================================

    const App = {
        init() {
            // Initialize components
            Toast.init();
            Navigation.init();
            Animations.init();

            // Setup form handlers
            this.setupForms();

            // Setup modal triggers
            this.setupModals();

            // Setup logout buttons
            this.setupLogout();

            // Escape key closes modals
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    Modal.close();
                }
            });

            console.log('KF Digitals 2.0 initialized');
        },

        setupForms() {
            document.querySelectorAll('form[data-ajax]').forEach(form => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    if (!Form.validate(form)) return;

                    const action = form.dataset.action;
                    const data = Form.serialize(form);

                    Form.setLoading(form, true);
                    const result = await Utils.api(action, data);
                    Form.setLoading(form, false);

                    if (result.success) {
                        Toast.success(result.message);
                        
                        if (form.dataset.redirect) {
                            setTimeout(() => {
                                window.location.href = form.dataset.redirect;
                            }, 1000);
                        }
                        
                        if (form.dataset.reset) {
                            form.reset();
                        }

                        if (form.dataset.closeModal) {
                            Modal.close(form.dataset.closeModal);
                        }

                        // Dispatch custom event
                        form.dispatchEvent(new CustomEvent('form:success', { detail: result }));
                    } else {
                        Toast.error(result.message);
                        form.dispatchEvent(new CustomEvent('form:error', { detail: result }));
                    }
                });

                // Real-time validation
                form.querySelectorAll('input, textarea, select').forEach(input => {
                    input.addEventListener('blur', () => {
                        const error = Form.validateInput(input);
                        if (error) {
                            Form.showError(input, error);
                        } else {
                            Form.clearError(input);
                        }
                    });
                });
            });
        },

        setupModals() {
            document.querySelectorAll('[data-modal]').forEach(trigger => {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    Modal.open(trigger.dataset.modal);
                });
            });

            document.querySelectorAll('[data-modal-close]').forEach(closeBtn => {
                closeBtn.addEventListener('click', () => {
                    Modal.close(closeBtn.dataset.modalClose || null);
                });
            });
        },

        setupLogout() {
            document.querySelectorAll('[data-logout]').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    const confirmed = await Modal.confirm('Are you sure you want to log out?');
                    if (confirmed) {
                        Auth.logout();
                    }
                });
            });
        }
    };

    // ============================================
    // EXPOSE GLOBAL API
    // ============================================

    window.KFDigitals = {
        Utils,
        Toast,
        Modal,
        Form,
        Auth,
        App
    };

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => App.init());
    } else {
        App.init();
    }

})();
