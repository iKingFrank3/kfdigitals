/**
 * KF Digitals 2.0 - Template Editor
 * Handles template editing with live preview and AJAX saving
 */

(function() {
    'use strict';

    const TemplateEditor = {
        // Current template data
        templateId: null,
        userId: null,
        content: {},
        originalContent: {},
        isDirty: false,
        autoSaveTimeout: null,

        // DOM elements
        elements: {
            modal: null,
            form: null,
            preview: null,
            tabs: null,
            saveBtn: null,
            publishBtn: null
        },

        /**
         * Initialize the template editor
         */
        init(options = {}) {
            this.templateId = options.templateId || null;
            this.userId = options.userId || null;
            
            this.cacheElements();
            this.bindEvents();
            
            if (options.content) {
                this.loadContent(options.content);
            }

            console.log('Template Editor initialized');
        },

        /**
         * Cache DOM elements
         */
        cacheElements() {
            this.elements = {
                modal: document.getElementById('template-editor-modal'),
                form: document.getElementById('template-editor-form'),
                preview: document.getElementById('template-preview'),
                previewFrame: document.getElementById('preview-iframe'),
                tabs: document.querySelectorAll('[data-editor-tab]'),
                tabPanels: document.querySelectorAll('[data-editor-panel]'),
                saveBtn: document.getElementById('save-template-btn'),
                publishBtn: document.getElementById('publish-template-btn'),
                statusIndicator: document.getElementById('editor-status')
            };
        },

        /**
         * Bind event listeners
         */
        bindEvents() {
            // Tab switching
            this.elements.tabs.forEach(tab => {
                tab.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.switchTab(tab.dataset.editorTab);
                });
            });

            // Form input changes
            if (this.elements.form) {
                this.elements.form.addEventListener('input', (e) => {
                    this.handleInputChange(e.target);
                });

                this.elements.form.addEventListener('change', (e) => {
                    this.handleInputChange(e.target);
                });
            }

            // Save button
            if (this.elements.saveBtn) {
                this.elements.saveBtn.addEventListener('click', () => this.save());
            }

            // Publish button
            if (this.elements.publishBtn) {
                this.elements.publishBtn.addEventListener('click', () => this.publish());
            }

            // Warn before leaving with unsaved changes
            window.addEventListener('beforeunload', (e) => {
                if (this.isDirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    this.save();
                }
            });
        },

        /**
         * Switch editor tab
         */
        switchTab(tabName) {
            // Update tab buttons
            this.elements.tabs.forEach(tab => {
                tab.classList.toggle('active', tab.dataset.editorTab === tabName);
            });

            // Update tab panels
            this.elements.tabPanels.forEach(panel => {
                panel.classList.toggle('active', panel.dataset.editorPanel === tabName);
            });
        },

        /**
         * Load content into editor
         */
        loadContent(content) {
            this.content = JSON.parse(JSON.stringify(content));
            this.originalContent = JSON.parse(JSON.stringify(content));
            this.isDirty = false;

            this.populateForm();
            this.updatePreview();
            this.updateStatus('saved');
        },

        /**
         * Populate form fields from content
         */
        populateForm() {
            if (!this.elements.form) return;

            const flatContent = this.flattenObject(this.content);
            
            Object.entries(flatContent).forEach(([key, value]) => {
                const input = this.elements.form.querySelector(`[name="${key}"]`);
                if (input) {
                    if (input.type === 'checkbox') {
                        input.checked = !!value;
                    } else if (input.type === 'file') {
                        // Skip file inputs
                    } else {
                        input.value = value || '';
                    }
                }
            });
        },

        /**
         * Handle input change
         */
        handleInputChange(input) {
            const name = input.name;
            const value = input.type === 'checkbox' ? input.checked : input.value;

            // Update content object
            this.setNestedValue(this.content, name, value);
            
            // Mark as dirty
            this.isDirty = true;
            this.updateStatus('unsaved');

            // Update preview with debounce
            clearTimeout(this.previewTimeout);
            this.previewTimeout = setTimeout(() => {
                this.updatePreview();
            }, 300);

            // Auto-save with debounce
            clearTimeout(this.autoSaveTimeout);
            this.autoSaveTimeout = setTimeout(() => {
                this.save(true); // silent save
            }, 5000);
        },

        /**
         * Update live preview
         */
        updatePreview() {
            if (!this.elements.previewFrame) return;

            // Send content to preview iframe
            const previewWindow = this.elements.previewFrame.contentWindow;
            if (previewWindow) {
                previewWindow.postMessage({
                    type: 'updateContent',
                    content: this.content
                }, '*');
            }
        },

        /**
         * Save template
         */
        async save(silent = false) {
            if (!this.isDirty && !silent) {
                KFDigitals.Toast.info('No changes to save');
                return;
            }

            this.updateStatus('saving');

            const result = await KFDigitals.Utils.api('save_user_template', {
                user_id: this.userId,
                template_id: this.templateId,
                content: JSON.stringify(this.content)
            });

            if (result.success) {
                this.isDirty = false;
                this.originalContent = JSON.parse(JSON.stringify(this.content));
                this.updateStatus('saved');
                
                if (!silent) {
                    KFDigitals.Toast.success('Template saved successfully');
                }
            } else {
                this.updateStatus('error');
                KFDigitals.Toast.error(result.message || 'Failed to save template');
            }
        },

        /**
         * Publish template
         */
        async publish() {
            // Save first if dirty
            if (this.isDirty) {
                await this.save();
            }

            const confirmed = await KFDigitals.Modal.confirm(
                'Are you sure you want to publish this template? It will be visible to the public.',
                { title: 'Publish Template', confirmText: 'Publish' }
            );

            if (!confirmed) return;

            const result = await KFDigitals.Utils.api('publish_user_template', {
                user_id: this.userId
            });

            if (result.success) {
                KFDigitals.Toast.success('Template published successfully!');
                
                // Show preview link
                const username = this.content.meta?.username || this.userId;
                KFDigitals.Modal.confirm(
                    `Your template is now live at: sales.kfdigitals.com/${username}`,
                    { title: 'Published!', confirmText: 'View Site', cancelText: 'Close' }
                ).then(view => {
                    if (view) {
                        window.open(`https://sales.kfdigitals.com/${username}`, '_blank');
                    }
                });
            } else {
                KFDigitals.Toast.error(result.message || 'Failed to publish template');
            }
        },

        /**
         * Update status indicator
         */
        updateStatus(status) {
            if (!this.elements.statusIndicator) return;

            const statusConfig = {
                saved: { text: 'Saved', icon: 'fa-check-circle', class: 'text-success' },
                unsaved: { text: 'Unsaved changes', icon: 'fa-circle', class: 'text-warning' },
                saving: { text: 'Saving...', icon: 'fa-spinner fa-spin', class: 'text-muted' },
                error: { text: 'Error saving', icon: 'fa-exclamation-circle', class: 'text-error' }
            };

            const config = statusConfig[status] || statusConfig.saved;
            this.elements.statusIndicator.innerHTML = `
                <i class="fas ${config.icon} ${config.class}"></i>
                <span class="${config.class}">${config.text}</span>
            `;
        },

        /**
         * Reset to original content
         */
        reset() {
            if (!this.isDirty) return;

            KFDigitals.Modal.confirm(
                'Are you sure you want to discard all changes?',
                { title: 'Discard Changes', confirmText: 'Discard' }
            ).then(confirmed => {
                if (confirmed) {
                    this.loadContent(this.originalContent);
                    KFDigitals.Toast.info('Changes discarded');
                }
            });
        },

        /**
         * Open editor modal
         */
        open() {
            if (this.elements.modal) {
                KFDigitals.Modal.open('template-editor-modal');
            }
        },

        /**
         * Close editor modal
         */
        close() {
            if (this.isDirty) {
                KFDigitals.Modal.confirm(
                    'You have unsaved changes. Are you sure you want to close?',
                    { title: 'Unsaved Changes', confirmText: 'Close Anyway' }
                ).then(confirmed => {
                    if (confirmed) {
                        KFDigitals.Modal.close('template-editor-modal');
                    }
                });
            } else {
                KFDigitals.Modal.close('template-editor-modal');
            }
        },

        // ============================================
        // UTILITY METHODS
        // ============================================

        /**
         * Flatten nested object to dot notation
         */
        flattenObject(obj, prefix = '') {
            return Object.keys(obj).reduce((acc, key) => {
                const pre = prefix.length ? `${prefix}.` : '';
                if (typeof obj[key] === 'object' && obj[key] !== null && !Array.isArray(obj[key])) {
                    Object.assign(acc, this.flattenObject(obj[key], pre + key));
                } else {
                    acc[pre + key] = obj[key];
                }
                return acc;
            }, {});
        },

        /**
         * Set nested value using dot notation
         */
        setNestedValue(obj, path, value) {
            const keys = path.split('.');
            let current = obj;
            
            for (let i = 0; i < keys.length - 1; i++) {
                if (!(keys[i] in current)) {
                    current[keys[i]] = {};
                }
                current = current[keys[i]];
            }
            
            current[keys[keys.length - 1]] = value;
        },

        /**
         * Get nested value using dot notation
         */
        getNestedValue(obj, path) {
            return path.split('.').reduce((current, key) => 
                current && current[key] !== undefined ? current[key] : null, obj);
        }
    };

    // ============================================
    // SERVICE CARDS MANAGER
    // ============================================

    const ServiceCardsManager = {
        container: null,
        maxServices: 6,

        init(containerId) {
            this.container = document.getElementById(containerId);
            if (!this.container) return;

            this.bindEvents();
        },

        bindEvents() {
            // Add service button
            const addBtn = this.container.querySelector('[data-add-service]');
            if (addBtn) {
                addBtn.addEventListener('click', () => this.addService());
            }

            // Delete service buttons (delegated)
            this.container.addEventListener('click', (e) => {
                if (e.target.closest('[data-delete-service]')) {
                    const card = e.target.closest('.service-card-editor');
                    if (card) this.deleteService(card);
                }
            });
        },

        addService() {
            const cards = this.container.querySelectorAll('.service-card-editor');
            if (cards.length >= this.maxServices) {
                KFDigitals.Toast.warning(`Maximum ${this.maxServices} services allowed`);
                return;
            }

            const index = cards.length;
            const template = this.getServiceTemplate(index);
            
            const wrapper = document.createElement('div');
            wrapper.innerHTML = template;
            const newCard = wrapper.firstElementChild;
            
            const addBtn = this.container.querySelector('[data-add-service]');
            this.container.insertBefore(newCard, addBtn);

            // Trigger change event
            newCard.querySelector('input').dispatchEvent(new Event('input', { bubbles: true }));
        },

        deleteService(card) {
            KFDigitals.Modal.confirm('Delete this service?').then(confirmed => {
                if (confirmed) {
                    card.remove();
                    this.reindexServices();
                }
            });
        },

        reindexServices() {
            const cards = this.container.querySelectorAll('.service-card-editor');
            cards.forEach((card, index) => {
                card.querySelectorAll('[name]').forEach(input => {
                    input.name = input.name.replace(/services\.\d+/, `services.${index}`);
                });
            });
        },

        getServiceTemplate(index) {
            return `
                <div class="service-card-editor card mb-2">
                    <div class="card-body">
                        <div class="flex-between mb-2">
                            <strong>Service ${index + 1}</strong>
                            <button type="button" class="btn btn-sm btn-ghost text-error" data-delete-service>
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <div class="grid grid-2 gap-2">
                            <div class="form-group mb-1">
                                <label class="form-label">Icon</label>
                                <input type="text" name="services.${index}.icon" class="form-input" placeholder="fas fa-gavel">
                            </div>
                            <div class="form-group mb-1">
                                <label class="form-label">Title</label>
                                <input type="text" name="services.${index}.title" class="form-input" placeholder="Service Title">
                            </div>
                        </div>
                        <div class="form-group mb-1">
                            <label class="form-label">Description</label>
                            <textarea name="services.${index}.description" class="form-input" rows="2" placeholder="Service description..."></textarea>
                        </div>
                    </div>
                </div>
            `;
        }
    };

    // ============================================
    // CREDENTIALS MANAGER
    // ============================================

    const CredentialsManager = {
        container: null,
        maxCredentials: 3,

        init(containerId) {
            this.container = document.getElementById(containerId);
            if (!this.container) return;

            this.bindEvents();
        },

        bindEvents() {
            const addBtn = this.container.querySelector('[data-add-credential]');
            if (addBtn) {
                addBtn.addEventListener('click', () => this.addCredential());
            }

            this.container.addEventListener('click', (e) => {
                if (e.target.closest('[data-delete-credential]')) {
                    const item = e.target.closest('.credential-item');
                    if (item) this.deleteCredential(item);
                }
            });
        },

        addCredential() {
            const items = this.container.querySelectorAll('.credential-item');
            if (items.length >= this.maxCredentials) {
                KFDigitals.Toast.warning(`Maximum ${this.maxCredentials} credentials allowed`);
                return;
            }

            const index = items.length;
            const template = `
                <div class="credential-item d-flex gap-2 mb-2">
                    <input type="text" name="hero.credentials.${index}.icon" class="form-input" style="width:120px;" placeholder="Icon">
                    <input type="text" name="hero.credentials.${index}.text" class="form-input" placeholder="Credential text">
                    <button type="button" class="btn btn-icon btn-ghost text-error" data-delete-credential>
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            const wrapper = document.createElement('div');
            wrapper.innerHTML = template;
            const newItem = wrapper.firstElementChild;
            
            const addBtn = this.container.querySelector('[data-add-credential]');
            this.container.insertBefore(newItem, addBtn);
        },

        deleteCredential(item) {
            item.remove();
            this.reindex();
        },

        reindex() {
            const items = this.container.querySelectorAll('.credential-item');
            items.forEach((item, index) => {
                item.querySelectorAll('[name]').forEach(input => {
                    input.name = input.name.replace(/credentials\.\d+/, `credentials.${index}`);
                });
            });
        }
    };

    // ============================================
    // IMAGE UPLOAD HANDLER
    // ============================================

    const ImageUploader = {
        init() {
            document.querySelectorAll('[data-image-upload]').forEach(container => {
                this.setupUploader(container);
            });
        },

        setupUploader(container) {
            const input = container.querySelector('input[type="file"]');
            const preview = container.querySelector('.image-preview');
            const fieldName = container.dataset.imageUpload;

            if (!input) return;

            input.addEventListener('change', async (e) => {
                const file = e.target.files[0];
                if (!file) return;

                // Validate file
                if (!file.type.startsWith('image/')) {
                    KFDigitals.Toast.error('Please select an image file');
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    KFDigitals.Toast.error('Image must be less than 5MB');
                    return;
                }

                // Show preview
                const reader = new FileReader();
                reader.onload = (e) => {
                    if (preview) {
                        preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                    }
                };
                reader.readAsDataURL(file);

                // Upload file
                const formData = new FormData();
                formData.append('image', file);
                formData.append('field', fieldName);

                try {
                    const response = await fetch('/assets/php/upload.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        // Update hidden input with URL
                        const urlInput = container.querySelector('input[type="hidden"]');
                        if (urlInput) {
                            urlInput.value = result.url;
                            urlInput.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        KFDigitals.Toast.success('Image uploaded');
                    } else {
                        KFDigitals.Toast.error(result.message || 'Upload failed');
                    }
                } catch (error) {
                    KFDigitals.Toast.error('Upload failed');
                }
            });
        }
    };

    // ============================================
    // COLOR PICKER
    // ============================================

    const ColorPicker = {
        init() {
            document.querySelectorAll('[data-color-picker]').forEach(container => {
                this.setupPicker(container);
            });
        },

        setupPicker(container) {
            const input = container.querySelector('input[type="text"]');
            const preview = container.querySelector('.color-preview');
            const presets = container.querySelectorAll('.color-preset');

            if (input && preview) {
                // Update preview on input
                input.addEventListener('input', () => {
                    preview.style.backgroundColor = input.value;
                });

                // Initial preview
                preview.style.backgroundColor = input.value;
            }

            // Preset colors
            presets.forEach(preset => {
                preset.addEventListener('click', () => {
                    const color = preset.dataset.color;
                    if (input) {
                        input.value = color;
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
            });
        }
    };

    // ============================================
    // EXPOSE GLOBAL API
    // ============================================

    window.TemplateEditor = TemplateEditor;
    window.ServiceCardsManager = ServiceCardsManager;
    window.CredentialsManager = CredentialsManager;
    window.ImageUploader = ImageUploader;
    window.ColorPicker = ColorPicker;

})();
