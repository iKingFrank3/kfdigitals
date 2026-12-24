/**
 * KF Digitals — Blog Dashboard Page
 * Handles blog posts, categories, and settings
 */

(() => {
    'use strict';

    const D = window.USER_DATA || {};
    const apiCall = (...args) => (window.apiCall || (() => Promise.resolve({success:false,message:'API not available'})))(...args);
    const toast = (...args) => (window.toast || (() => {}))(...args);
    const CSRF = D.csrf_token || '';

    // ─── State ────────────────────────────────────────────────────────────────
    let blogTab = 'posts';
    let blogPosts = [];
    let blogCategories = [];
    let blogSettings = { blog_enabled: D.blog_enabled !== false ? 1 : 0 };
    let blogStats = {};

    // ─── Main Render ────────────────────────────────────────────────────────────
    async function renderBlogPage(container) {
        await loadBlogData();
        const stats = renderStats();
        const tabs = renderTabs();
        const content = renderTabContent();
        
        container.innerHTML = `
            <div class="space-y-6">
                ${stats}
                <div class="bg-surface-900 rounded-xl border border-white/5">
                    ${tabs}
                    ${content}
                </div>
            </div>
        `;
        
        bindTabEvents(container);
    }

    // ─── Stats ─────────────────────────────────────────────────────────────────
    function renderStats() {
        return `<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-white">${blogStats.total_posts || 0}</div>
                        <div class="text-xs text-gray-400">Total Posts</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-blue-500/15 flex items-center justify-center">
                        <i class="fas fa-file-alt text-blue-400"></i>
                    </div>
                </div>
            </div>
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-green-400">${blogStats.published_posts || 0}</div>
                        <div class="text-xs text-gray-400">Published</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-green-500/15 flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-400"></i>
                    </div>
                </div>
            </div>
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-yellow-400">${blogStats.draft_posts || 0}</div>
                        <div class="text-xs text-gray-400">Drafts</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-yellow-500/15 flex items-center justify-center">
                        <i class="fas fa-edit text-yellow-400"></i>
                    </div>
                </div>
            </div>
            <div class="bg-surface-800 rounded-xl p-4 border border-white/5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-purple-400">${blogStats.total_categories || 0}</div>
                        <div class="text-xs text-gray-400">Categories</div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-purple-500/15 flex items-center justify-center">
                        <i class="fas fa-folder text-purple-400"></i>
                    </div>
                </div>
            </div>
        </div>`;
    }

    // ─── Tabs ───────────────────────────────────────────────────────────────────
    function renderTabs() {
        return `<div class="flex border-b border-white/5">
            <button data-blog-tab="posts" class="px-6 py-3 text-sm font-medium border-b-2 ${blogTab === 'posts' ? 'border-brand-500 text-brand-400' : 'border-transparent text-gray-400 hover:text-white'} transition-colors">
                <i class="fas fa-file-alt mr-2"></i>Posts
            </button>
            <button data-blog-tab="categories" class="px-6 py-3 text-sm font-medium border-b-2 ${blogTab === 'categories' ? 'border-brand-500 text-brand-400' : 'border-transparent text-gray-400 hover:text-white'} transition-colors">
                <i class="fas fa-folder mr-2"></i>Categories
            </button>
            <button data-blog-tab="settings" class="px-6 py-3 text-sm font-medium border-b-2 ${blogTab === 'settings' ? 'border-brand-500 text-brand-400' : 'border-transparent text-gray-400 hover:text-white'} transition-colors">
                <i class="fas fa-cog mr-2"></i>Settings
            </button>
        </div>`;
    }

    // ─── Tab Content ────────────────────────────────────────────────────────────
    function renderTabContent() {
        if (blogTab === 'posts') return renderPostsTab();
        if (blogTab === 'categories') return renderCategoriesTab();
        return renderSettingsTab();
    }

    // ── Posts ───────────────────────────────────────────────────────────────────
    function renderPostsTab() {
        if (blogPosts.length === 0) {
            return `<div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold">Posts</h3>
                    <button id="blog-add-post" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90">
                        <i class="fas fa-plus mr-1.5"></i>Add Post
                    </button>
                </div>
                <p class="text-gray-500 text-sm py-8 text-center">No posts yet. Create your first blog post.</p>
            </div>`;
        }
        
        return `<div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold">Posts</h3>
                <button id="blog-add-post" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90">
                    <i class="fas fa-plus mr-1.5"></i>Add Post
                </button>
            </div>
            <div class="space-y-3">
                ${blogPosts.map(post => {
                    const statusColors = {
                        draft: 'bg-yellow-500/15 text-yellow-400',
                        published: 'bg-green-500/15 text-green-400',
                        archived: 'bg-gray-500/15 text-gray-400'
                    };
                    const sc = statusColors[post.status] || 'bg-gray-500/15 text-gray-400';
                    const excerpt = post.excerpt ? post.excerpt.substring(0, 100) + '...' : '';
                    
                    return `<div class="bg-surface-800 rounded-lg p-4 border border-white/5">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-2">
                                    <h4 class="font-semibold text-white">${esc(post.title)}</h4>
                                    <span class="px-2 py-0.5 rounded-full text-xs ${sc}">${post.status}</span>
                                </div>
                                ${excerpt ? `<p class="text-gray-400 text-sm mb-2">${excerpt}</p>` : ''}
                                <div class="flex items-center gap-4 text-xs text-gray-500">
                                    <span><i class="fas fa-calendar mr-1"></i>${new Date(post.created_at).toLocaleDateString()}</span>
                                    ${post.published_at ? `<span><i class="fas fa-clock mr-1"></i>Published ${new Date(post.published_at).toLocaleDateString()}</span>` : ''}
                                    ${post.category_name ? `<span><i class="fas fa-folder mr-1"></i>${post.category_name}</span>` : ''}
                                </div>
                            </div>
                            <div class="flex items-center gap-2 ml-4">
                                <button data-edit-post="${post.id}" class="text-brand-400 hover:text-brand-300">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button data-delete-post="${post.id}" class="text-red-400 hover:text-red-300">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        </div>`;
    }

    // ── Categories ─────────────────────────────────────────────────────────────
    function renderCategoriesTab() {
        if (blogCategories.length === 0) {
            return `<div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold">Categories</h3>
                    <button id="blog-add-category" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90">
                        <i class="fas fa-plus mr-1.5"></i>Add Category
                    </button>
                </div>
                <p class="text-gray-500 text-sm py-8 text-center">No categories yet. Add your first category to organize posts.</p>
            </div>`;
        }
        
        return `<div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold">Categories</h3>
                <button id="blog-add-category" class="px-4 py-2 gradient-accent rounded-lg text-sm font-semibold hover:opacity-90">
                    <i class="fas fa-plus mr-1.5"></i>Add Category
                </button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                ${blogCategories.map(cat => `
                    <div class="bg-surface-800 rounded-lg p-4 border border-white/5">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-white">${esc(cat.name)}</h4>
                                <div class="text-xs text-gray-500 mt-1">
                                    ${cat.post_count || 0} post${cat.post_count !== 1 ? 's' : ''}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button data-edit-category="${cat.id}" class="text-brand-400 hover:text-brand-300">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button data-delete-category="${cat.id}" class="text-red-400 hover:text-red-300">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        </div>`;
    }

    // ── Settings ─────────────────────────────────────────────────────────────────
    function renderSettingsTab() {
        const isEnabled = blogSettings.blog_enabled !== 0 && blogSettings.blog_enabled !== '0';
        const isOnHome  = blogSettings.blog_show_on_home !== 0 && blogSettings.blog_show_on_home !== '0';
        return `<div class="p-6">
            <h3 class="text-base font-bold mb-5">Blog Settings</h3>

            <!-- Blog visibility toggle -->
            <div class="p-4 rounded-xl bg-white/5 border border-white/5 mb-3">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-sm font-semibold mb-0.5">Show Blog on Website</div>
                        <div class="text-xs text-gray-400">When off, the Blog tab is hidden and the blog section is removed from your site nav.</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" id="blog-enabled-toggle" class="sr-only peer" ${isEnabled ? 'checked' : ''}>
                        <div class="w-11 h-6 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:bg-brand-500 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                </div>
            </div>

            <!-- Show on home screen toggle -->
            <div class="p-4 rounded-xl bg-white/5 border border-white/5 mb-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-sm font-semibold mb-0.5">Show on Home Screen</div>
                        <div class="text-xs text-gray-400">When on, a recent posts preview section appears on your homepage.</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" id="blog-show-on-home-toggle" class="sr-only peer" ${isOnHome ? 'checked' : ''}>
                        <div class="w-11 h-6 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:bg-brand-500 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                </div>
            </div>

            <form id="blog-settings-form" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Blog Name</label>
                    <input name="blog_name" value="${esc(blogSettings.blog_name || '')}" placeholder="My Blog" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Blog Description</label>
                    <textarea name="blog_description" rows="2" placeholder="A short description of your blog..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${esc(blogSettings.blog_description || '')}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1">Posts Per Page</label>
                    <input type="number" name="posts_per_page" value="${blogSettings.posts_per_page || 10}" min="1" max="50" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                </div>
                <button type="submit" class="px-6 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">Save Settings</button>
            </form>
        </div>`;
    }

    // ─── Event Binding ──────────────────────────────────────────────────────────
    function bindTabEvents(el) {
        // Tab switching
        el.querySelectorAll('[data-blog-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                blogTab = btn.dataset.blogTab;
                renderBlogPage(el);
            });
        });

        // Add post button
        el.querySelector('#blog-add-post')?.addEventListener('click', () => showPostModal(null, el));

        // Add category button
        el.querySelector('#blog-add-category')?.addEventListener('click', () => showCategoryModal(null, el));

        // Edit/delete post buttons
        el.querySelectorAll('[data-edit-post]').forEach(btn => {
            btn.addEventListener('click', () => {
                const post = blogPosts.find(p => p.id == btn.dataset.editPost);
                if (post) showPostModal(post, el);
            });
        });
        el.querySelectorAll('[data-delete-post]').forEach(btn => {
            btn.addEventListener('click', () => deletePost(btn.dataset.deletePost, el));
        });

        // Edit/delete category buttons
        el.querySelectorAll('[data-edit-category]').forEach(btn => {
            btn.addEventListener('click', () => {
                const cat = blogCategories.find(c => c.id == btn.dataset.editCategory);
                if (cat) showCategoryModal(cat, el);
            });
        });
        el.querySelectorAll('[data-delete-category]').forEach(btn => {
            btn.addEventListener('click', () => deleteCategory(btn.dataset.deleteCategory, el));
        });

        // Settings form
        el.querySelector('#blog-settings-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            const res = await apiCall('save_blog_settings', data, 'POST');
            if (res.success) {
                toast('Blog settings saved');
                blogSettings = { ...blogSettings, ...data };
            } else {
                toast(res.message || 'Failed to save settings', 'error');
            }
        });

        // Blog visibility toggle — controls whether blog appears on the live site
        el.querySelector('#blog-enabled-toggle')?.addEventListener('change', async (e) => {
            const enabled = e.target.checked ? 1 : 0;
            const res = await apiCall('save_blog_settings', { blog_enabled: enabled }, 'POST');
            if (res.success) {
                blogSettings.blog_enabled = enabled;
                D.blog_enabled = !!enabled;
                toast(enabled ? 'Blog is now visible on your site.' : 'Blog hidden from your site.');
            } else {
                // Revert toggle on failure
                e.target.checked = !e.target.checked;
                toast(res.message || 'Failed to update blog visibility', 'error');
            }
        });

        // Show on home screen toggle — controls whether a recent posts preview appears on homepage
        el.querySelector('#blog-show-on-home-toggle')?.addEventListener('change', async (e) => {
            const onHome = e.target.checked ? 1 : 0;
            const res = await apiCall('save_blog_settings', { blog_show_on_home: onHome }, 'POST');
            if (res.success) {
                blogSettings.blog_show_on_home = onHome;
                toast(onHome ? 'Blog preview enabled on homepage.' : 'Blog preview removed from homepage.');
            } else {
                e.target.checked = !e.target.checked;
                toast(res.message || 'Failed to update home screen setting', 'error');
            }
        });
    }

    // ─── Post Modal ─────────────────────────────────────────────────────────────
    function showPostModal(post, containerEl) {
        const isEdit = !!post;
        let modal = document.getElementById('blog-post-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'blog-post-modal';
            document.body.appendChild(modal);
        }
        
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="absolute inset-0 bg-black/70" id="blog-modal-overlay"></div>
            <div class="relative z-10 w-full max-w-4xl bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6 overflow-y-auto max-h-[90vh]">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-bold">${isEdit ? 'Edit Post' : 'Add Post'}</h3>
                    <button id="blog-modal-close" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="blog-post-form" class="space-y-4">
                    ${isEdit ? `<input type="hidden" name="id" value="${post.id}">` : ''}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Title *</label>
                            <input name="title" value="${esc(post?.title || '')}" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Slug</label>
                            <input name="slug" value="${esc(post?.slug || '')}" placeholder="auto-generated" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Excerpt</label>
                        <textarea name="excerpt" rows="2" placeholder="Brief summary..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${esc(post?.excerpt || '')}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Content *</label>
                        <textarea name="content" rows="8" required placeholder="Write your blog post content here..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500 resize-none">${esc(post?.content || '')}</textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Featured Image</label>
                            <input name="featured_image" value="${esc(post?.featured_image || '')}" placeholder="https://..." class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Category</label>
                            <select name="category_id" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                                <option value="">None</option>
                                ${blogCategories.map(cat => `<option value="${cat.id}" ${post?.category_id == cat.id ? 'selected' : ''}>${esc(cat.name)}</option>`).join('')}
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Status</label>
                        <select name="status" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                            <option value="draft" ${post?.status === 'draft' ? 'selected' : ''}>Draft</option>
                            <option value="published" ${post?.status === 'published' ? 'selected' : ''}>Published</option>
                            <option value="archived" ${post?.status === 'archived' ? 'selected' : ''}>Archived</option>
                        </select>
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="flex-1 px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">
                            ${isEdit ? 'Save Changes' : 'Add Post'}
                        </button>
                        <button type="button" id="blog-modal-cancel" class="px-4 py-2.5 bg-white/10 border border-white/10 rounded-xl text-sm font-semibold hover:bg-white/15">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        `;

        function closeModal() { modal.remove(); }
        modal.querySelector('#blog-modal-overlay').addEventListener('click', closeModal);
        modal.querySelector('#blog-modal-close').addEventListener('click', closeModal);
        modal.querySelector('#blog-modal-cancel').addEventListener('click', closeModal);

        modal.querySelector('#blog-post-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            
            const res = await apiCall('save_blog_post', data, 'POST');
            if (res.success) {
                toast(isEdit ? 'Post updated' : 'Post created');
                closeModal();
                loadBlogData();
                renderBlogPage(containerEl);
            } else {
                toast(res.message || 'Failed to save post', 'error');
            }
        });
    }

    // ─── Category Modal ─────────────────────────────────────────────────────────
    function showCategoryModal(category, containerEl) {
        const isEdit = !!category;
        let modal = document.getElementById('blog-category-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'blog-category-modal';
            document.body.appendChild(modal);
        }
        
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="absolute inset-0 bg-black/70" id="blog-cat-modal-overlay"></div>
            <div class="relative z-10 w-full max-w-md bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-bold">${isEdit ? 'Edit Category' : 'Add Category'}</h3>
                    <button id="blog-cat-modal-close" class="p-2 rounded-lg hover:bg-white/10 text-gray-400 hover:text-white">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="blog-category-form" class="space-y-4">
                    ${isEdit ? `<input type="hidden" name="id" value="${category.id}">` : ''}
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Name *</label>
                        <input name="name" value="${esc(category?.name || '')}" required class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1">Slug</label>
                        <input name="slug" value="${esc(category?.slug || '')}" placeholder="auto-generated" class="w-full px-3 py-2.5 bg-white/5 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:border-brand-500">
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="flex-1 px-4 py-2.5 gradient-accent rounded-xl text-sm font-semibold hover:opacity-90">
                            ${isEdit ? 'Save Changes' : 'Add Category'}
                        </button>
                        <button type="button" id="blog-cat-modal-cancel" class="px-4 py-2.5 bg-white/10 border border-white/10 rounded-xl text-sm font-semibold hover:bg-white/15">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        `;

        function closeModal() { modal.remove(); }
        modal.querySelector('#blog-cat-modal-overlay').addEventListener('click', closeModal);
        modal.querySelector('#blog-cat-modal-close').addEventListener('click', closeModal);
        modal.querySelector('#blog-cat-modal-cancel').addEventListener('click', closeModal);

        modal.querySelector('#blog-category-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const data = Object.fromEntries(fd);
            
            const res = await apiCall('save_blog_category', data, 'POST');
            if (res.success) {
                toast(isEdit ? 'Category updated' : 'Category created');
                closeModal();
                loadBlogData();
                renderBlogPage(containerEl);
            } else {
                toast(res.message || 'Failed to save category', 'error');
            }
        });
    }

    // ─── Delete Functions ─────────────────────────────────────────────────────────
    async function deletePost(id, containerEl) {
        if (!confirm('Delete this post? It will be archived and can be restored later.')) return;
        const res = await apiCall('delete_blog_post', { post_id: id }, 'POST');
        if (res.success) {
            toast('Post deleted');
            loadBlogData();
            renderBlogPage(containerEl);
        } else {
            toast(res.message || 'Failed to delete post', 'error');
        }
    }

    async function deleteCategory(id, containerEl) {
        if (!confirm('Delete this category? Posts in this category will become uncategorized.')) return;
        const res = await apiCall('delete_blog_category', { category_id: id }, 'POST');
        if (res.success) {
            toast('Category deleted');
            loadBlogData();
            renderBlogPage(containerEl);
        } else {
            toast(res.message || 'Failed to delete category', 'error');
        }
    }

    // ─── Load Data ───────────────────────────────────────────────────────────────
    async function loadBlogData() {
        const [postsRes, categoriesRes, settingsRes, statsRes] = await Promise.all([
            apiCall('get_blog_posts'),
            apiCall('get_blog_categories'),
            apiCall('get_blog_settings'),
            apiCall('get_blog_stats')
        ]);

        if (postsRes.success) blogPosts = postsRes.posts || [];
        if (categoriesRes.success) blogCategories = categoriesRes.categories || [];
        if (settingsRes.success) {
            // Merge so blog_enabled from USER_DATA survives until API responds
            const s = settingsRes.settings || {};
            if (!('blog_enabled' in s)) s.blog_enabled = D.blog_enabled !== false ? 1 : 0;
            blogSettings = s;
        }
        if (statsRes.success) blogStats = statsRes.stats || {};
    }

    // ─── Expose to page router ──────────────────────────────────────────────────
    window._blogRenderPage = renderBlogPage;
})();

// ─── Helper ───────────────────────────────────────────────────────────────────
function esc(str) {
    return str ? str.replace(/[&<>"']/g, s => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[s]) : '';
}
