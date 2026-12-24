/**
 * KF Digitals — Blog Template Renderer
 * Visitor-facing blog component for live sites
 */

(() => {
    'use strict';

    const DATA = window.BLOG_DATA || {};
    const API_BASE = '/api/blog';
    const userId = DATA.user_id || 0;
    const primaryColor = DATA.primary_color || '#1e3a8a';
    const accentColor = DATA.accent_color || '#b8860b';

    let currentPage = 1;
    let postsPerPage = 10;
    let currentCategory = null;
    let blogSettings = {};
    let allPosts = [];
    let categories = [];

    // ─── CSS Injection ─────────────────────────────────────────────────────────
    const css = `
        #kf-blog {
            font-family: 'Inter', sans-serif;
        }
        .blog-header {
            background: linear-gradient(135deg, ${primaryColor}d9 0%, ${primaryColor}bf 100%);
            color: white;
            padding: 4rem 0 2rem;
            text-align: center;
        }
        .blog-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        .blog-post-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }
        .blog-post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }
        .blog-post-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        }
        .blog-post-content {
            padding: 1.5rem;
        }
        .blog-post-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.75rem;
            line-height: 1.4;
        }
        .blog-post-excerpt {
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        .blog-post-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.875rem;
            color: #9ca3af;
        }
        .blog-post-category {
            background: ${accentColor}20;
            color: ${accentColor};
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: 500;
        }
        .blog-sidebar {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .blog-sidebar h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .blog-category-list {
            list-style: none;
            padding: 0;
        }
        .blog-category-item {
            padding: 0.5rem 0;
            border-bottom: 1px solid #f3f4f6;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        .blog-category-item:hover {
            color: ${primaryColor};
        }
        .blog-category-item.active {
            color: ${primaryColor};
            font-weight: 500;
        }
        .blog-pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        .blog-page-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            background: white;
            color: #374151;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .blog-page-btn:hover:not(:disabled) {
            background: ${primaryColor};
            color: white;
            border-color: ${primaryColor};
        }
        .blog-page-btn.active {
            background: ${primaryColor};
            color: white;
            border-color: ${primaryColor};
        }
        .blog-page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .blog-loading {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }
        .blog-empty {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }
        .blog-post-detail {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .blog-detail-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
        }
        .blog-detail-content {
            padding: 2rem;
        }
        .blog-detail-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        .blog-detail-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            color: #6b7280;
            font-size: 0.875rem;
        }
        .blog-detail-body {
            color: #374151;
            line-height: 1.8;
            font-size: 1.125rem;
        }
        .blog-detail-body p {
            margin-bottom: 1.5rem;
        }
        .blog-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            padding: 0.75rem 1.5rem;
            background: white;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            color: #374151;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .blog-back-btn:hover {
            background: ${primaryColor};
            color: white;
            border-color: ${primaryColor};
        }
        @media (max-width: 768px) {
            .blog-grid {
                grid-template-columns: 1fr;
            }
            .blog-container {
                padding: 1rem;
            }
            .blog-detail-title {
                font-size: 1.5rem;
            }
        }
    `;

    // Inject CSS
    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    // ─── API Functions ───────────────────────────────────────────────────────────
    async function fetchPosts(page = 1, category = null) {
        const params = new URLSearchParams({
            user_id: userId,
            page: page.toString(),
            limit: postsPerPage.toString(),
            status: 'published'
        });
        if (category) params.append('category', category);

        try {
            const res = await fetch(`${API_BASE}/posts?${params}`);
            if (!res.ok) throw new Error('Failed to fetch posts');
            return await res.json();
        } catch (error) {
            console.error('Blog API error:', error);
            return { success: false, posts: [], total: 0 };
        }
    }

    async function fetchCategories() {
        try {
            const res = await fetch(`${API_BASE}/categories?user_id=${userId}`);
            if (!res.ok) throw new Error('Failed to fetch categories');
            return await res.json();
        } catch (error) {
            console.error('Blog categories API error:', error);
            return { success: false, categories: [] };
        }
    }

    async function fetchSettings() {
        try {
            const res = await fetch(`${API_BASE}/settings?user_id=${userId}`);
            if (!res.ok) throw new Error('Failed to fetch settings');
            return await res.json();
        } catch (error) {
            console.error('Blog settings API error:', error);
            return { success: false, settings: { posts_per_page: 10 } };
        }
    }

    // ─── Rendering Functions ─────────────────────────────────────────────────────
    function renderBlogList(posts, total) {
        const totalPages = Math.ceil(total / postsPerPage);
        const container = document.getElementById('kf-blog');
        
        if (!container) return;

        const postsHtml = posts.length > 0 ? posts.map(post => renderPostCard(post)).join('') : 
            '<div class="blog-empty"><h3>No posts found</h3><p>Check back later for new blog posts.</p></div>';

        const paginationHtml = totalPages > 1 ? renderPagination(currentPage, totalPages) : '';

        container.innerHTML = `
            <div class="blog-header">
                <h1>${blogSettings.blog_name || 'Blog'}</h1>
                ${blogSettings.blog_description ? `<p>${blogSettings.blog_description}</p>` : ''}
            </div>
            <div class="blog-container">
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                    <div class="lg:col-span-3">
                        <div class="blog-grid">
                            ${postsHtml}
                        </div>
                        ${paginationHtml}
                    </div>
                    <div class="lg:col-span-1">
                        ${renderSidebar()}
                    </div>
                </div>
            </div>
        `;

        bindPostClickEvents();
        bindPaginationEvents(totalPages);
        bindCategoryEvents();
    }

    function renderPostCard(post) {
        const date = new Date(post.published_at || post.created_at).toLocaleDateString();
        const categoryHtml = post.category_name ? 
            `<span class="blog-post-category">${post.category_name}</span>` : '';

        return `
            <div class="blog-post-card" data-post-id="${post.id}">
                ${post.featured_image ? 
                    `<img src="${post.featured_image}" alt="${post.title}" class="blog-post-image">` :
                    `<img src="https://images.unsplash.com/photo-1499750310107-5fef28a66643?w=800&h=400&fit=crop" alt="${post.title}" class="blog-post-image">`
                }
                <div class="blog-post-content">
                    <h2 class="blog-post-title">${escapeHtml(post.title)}</h2>
                    ${post.excerpt ? `<p class="blog-post-excerpt">${escapeHtml(post.excerpt)}</p>` : ''}
                    <div class="blog-post-meta">
                        <span>${date}</span>
                        ${categoryHtml}
                    </div>
                </div>
            </div>
        `;
    }

    function renderSidebar() {
        const categoriesHtml = categories.length > 0 ? 
            categories.map(cat => `
                <li class="blog-category-item ${currentCategory === cat.slug ? 'active' : ''}" data-category="${cat.slug}">
                    ${cat.name} (${cat.post_count || 0})
                </li>
            `).join('') : 
            '<li class="blog-category-item">No categories</li>';

        return `
            <div class="blog-sidebar">
                <h3>Categories</h3>
                <ul class="blog-category-list">
                    <li class="blog-category-item ${!currentCategory ? 'active' : ''}" data-category="">All Posts</li>
                    ${categoriesHtml}
                </ul>
            </div>
        `;
    }

    function renderPagination(current, total) {
        let html = '<div class="blog-pagination">';
        
        // Previous button
        html += `<button class="blog-page-btn" ${current === 1 ? 'disabled' : ''} data-page="${current - 1}">Previous</button>`;
        
        // Page numbers
        for (let i = 1; i <= total; i++) {
            if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
                html += `<button class="blog-page-btn ${i === current ? 'active' : ''}" data-page="${i}">${i}</button>`;
            } else if (i === current - 2 || i === current + 2) {
                html += '<span>...</span>';
            }
        }
        
        // Next button
        html += `<button class="blog-page-btn" ${current === total ? 'disabled' : ''} data-page="${current + 1}">Next</button>`;
        
        html += '</div>';
        return html;
    }

    function renderPostDetail(post) {
        const container = document.getElementById('kf-blog');
        if (!container) return;

        const date = new Date(post.published_at || post.created_at).toLocaleDateString();
        const categoryHtml = post.category_name ? 
            `<span class="blog-post-category">${post.category_name}</span>` : '';

        container.innerHTML = `
            <div class="blog-container">
                <a href="#" class="blog-back-btn" id="blog-back">
                    <i class="fas fa-arrow-left"></i> Back to Blog
                </a>
                <div class="blog-post-detail">
                    ${post.featured_image ? 
                        `<img src="${post.featured_image}" alt="${post.title}" class="blog-detail-image">` :
                        `<div class="blog-detail-image"></div>`
                    }
                    <div class="blog-detail-content">
                        <h1 class="blog-detail-title">${escapeHtml(post.title)}</h1>
                        <div class="blog-detail-meta">
                            <span>${date}</span>
                            ${categoryHtml}
                        </div>
                        <div class="blog-detail-body">
                            ${formatContent(post.content)}
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.getElementById('blog-back').addEventListener('click', (e) => {
            e.preventDefault();
            loadBlogPosts();
        });
    }

    // ─── Event Binding ───────────────────────────────────────────────────────────
    function bindPostClickEvents() {
        document.querySelectorAll('.blog-post-card').forEach(card => {
            card.addEventListener('click', () => {
                const postId = card.dataset.postId;
                const post = allPosts.find(p => p.id == postId);
                if (post) renderPostDetail(post);
            });
        });
    }

    function bindPaginationEvents(totalPages) {
        document.querySelectorAll('.blog-page-btn[data-page]').forEach(btn => {
            btn.addEventListener('click', () => {
                const page = parseInt(btn.dataset.page);
                if (page !== currentPage && page >= 1 && page <= totalPages) {
                    currentPage = page;
                    loadBlogPosts();
                }
            });
        });
    }

    function bindCategoryEvents() {
        document.querySelectorAll('.blog-category-item[data-category]').forEach(item => {
            item.addEventListener('click', () => {
                const category = item.dataset.category;
                currentCategory = category === '' ? null : category;
                currentPage = 1;
                loadBlogPosts();
            });
        });
    }

    // ─── Content Formatting ───────────────────────────────────────────────────────
    function formatContent(content) {
        // Simple HTML formatting - convert newlines to paragraphs
        return content
            .split('\n\n')
            .map(paragraph => `<p>${escapeHtml(paragraph)}</p>`)
            .join('');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ─── Loading Functions ─────────────────────────────────────────────────────────
    async function loadBlogPosts() {
        const container = document.getElementById('kf-blog');
        if (!container) return;

        container.innerHTML = '<div class="blog-loading"><i class="fas fa-spinner fa-spin"></i> Loading posts...</div>';

        // Preview mode: use mock data if provided
        if (DATA.mock_posts && DATA.mock_posts.length > 0) {
            allPosts = DATA.mock_posts;
            categories = DATA.mock_categories || [];
            blogSettings = { blog_name: 'Blog', posts_per_page: 10 };
            renderBlogList(allPosts, allPosts.length);
            return;
        }

        const [postsRes, catsRes, settingsRes] = await Promise.all([
            fetchPosts(currentPage, currentCategory),
            fetchCategories(),
            fetchSettings()
        ]);

        if (postsRes.success) {
            allPosts = postsRes.posts || [];
            renderBlogList(allPosts, postsRes.total || 0);
        } else {
            container.innerHTML = '<div class="blog-empty"><h3>Unable to load posts</h3><p>Please try again later.</p></div>';
        }

        if (catsRes.success) {
            categories = catsRes.categories || [];
        }

        if (settingsRes.success) {
            blogSettings = settingsRes.settings || {};
            postsPerPage = blogSettings.posts_per_page || 10;
        }
    }

    // ─── Initialize ─────────────────────────────────────────────────────────────
    if (document.getElementById('kf-blog')) {
        loadBlogPosts();
    }
})();
