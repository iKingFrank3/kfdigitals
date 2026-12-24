<?php /** /account/blog. Vars: $posts, $settings, $editId */
$edit = null;
foreach ($posts ?? [] as $p) {
    if ((int) $p['id'] === (int) ($editId ?? 0)) { $edit = $p; break; }
}
$statusBadge = ['published' => 'bg-green-500/20 text-green-300', 'draft' => 'bg-amber-500/20 text-amber-300', 'archived' => 'bg-gray-500/20 text-gray-400'];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Blog</h1>
            <p class="text-sm text-gray-400 mt-1">Posts appear on your site's blog page.</p>
        </div>
        <button id="newPost" class="px-4 py-2.5 rounded-xl gradient-accent text-sm font-semibold"><i class="fas fa-plus mr-1"></i>New post</button>
    </div>

    <!-- Editor (hidden until a post is opened) -->
    <div id="editor" class="glass rounded-2xl p-6 mb-6 <?= $edit ? '' : 'hidden' ?>">
        <h2 class="font-bold mb-4" id="edTitle"><?= $edit ? 'Edit post' : 'New post' ?></h2>
        <form id="postForm" class="space-y-4">
            <input type="hidden" name="id" id="postId" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <div><label class="field-label">Title</label><input name="title" id="postTitle" required value="<?= esc($edit['title'] ?? '') ?>"></div>
            <div><label class="field-label">Excerpt <span class="font-normal text-gray-600">(shown in the list)</span></label><input name="excerpt" id="postExcerpt" value="<?= esc($edit['excerpt'] ?? '') ?>"></div>
            <div>
                <label class="field-label">Featured image</label>
                <div class="flex items-center gap-3">
                    <input type="hidden" name="featured_image" id="postImg" value="<?= esc($edit['featured_image'] ?? '') ?>">
                    <div id="postThumb" class="w-16 h-16 rounded-lg bg-white/5 border border-white/10 bg-cover bg-center shrink-0" <?= !empty($edit['featured_image']) ? 'style="background-image:url(' . esc($edit['featured_image'], 'attr') . ')"' : '' ?>></div>
                    <label class="px-3 py-2 rounded-lg bg-white/10 hover:bg-white/15 text-xs font-semibold cursor-pointer">Upload<input type="file" id="postImgFile" accept="image/*" hidden></label>
                </div>
                <p class="text-[10px] text-gray-600 leading-relaxed mt-1.5 max-w-md"><?= esc(\App\Compliance\Services\Clickwrap::uploadRights()) ?></p>
            </div>
            <div>
                <label class="field-label">Content <span class="font-normal text-gray-600">(markdown-lite: blank line = paragraph, ## = heading)</span></label>
                <textarea name="content" id="postContent" rows="10"><?= esc($edit['content'] ?? '') ?></textarea>
            </div>
            <div class="flex items-center gap-3">
                <select name="status" id="postStatus" class="!w-auto">
                    <option value="draft" <?= ($edit['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= ($edit['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                </select>
                <button class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Save post</button>
                <button type="button" id="edCancel" class="text-xs text-gray-400 hover:text-white">Cancel</button>
            </div>
        </form>
    </div>

    <!-- List -->
    <?php if (empty($posts)): ?>
    <div class="glass rounded-2xl p-10 text-center">
        <i class="fas fa-pen-nib text-3xl text-gray-600 mb-3"></i>
        <p class="text-gray-400 text-sm">No posts yet — write your first one.</p>
    </div>
    <?php else: ?>
    <div class="space-y-2">
        <?php foreach ($posts as $p): ?>
        <div class="glass rounded-xl p-4 flex items-center gap-3">
            <?php if (!empty($p['featured_image'])): ?><div class="w-12 h-12 rounded-lg bg-cover bg-center shrink-0" style="background-image:url(<?= esc($p['featured_image'], 'attr') ?>)"></div><?php endif; ?>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="font-semibold truncate"><?= esc($p['title']) ?></span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $statusBadge[$p['status'] ?? 'draft'] ?? $statusBadge['draft'] ?>"><?= esc(strtoupper($p['status'] ?? 'draft')) ?></span>
                </div>
                <div class="text-xs text-gray-500 truncate"><?= esc($p['slug']) ?><?= !empty($p['published_at']) ? ' · ' . esc(substr($p['published_at'], 0, 10)) : '' ?></div>
            </div>
            <a href="?edit=<?= (int) $p['id'] ?>" class="text-xs text-brand-300 hover:text-brand-400 px-2">Edit</a>
            <button class="del-post text-xs text-red-400/70 hover:text-red-400 px-2" data-id="<?= (int) $p['id'] ?>">Delete</button>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Settings -->
    <div class="glass rounded-2xl p-6 mt-8">
        <h2 class="font-bold mb-4">Blog settings</h2>
        <form id="blogSettings" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">Blog name</label><input name="blog_name" value="<?= esc($settings['blog_name'] ?? '') ?>" placeholder="Journal"></div>
                <div><label class="field-label">Description</label><input name="blog_description" value="<?= esc($settings['blog_description'] ?? '') ?>"></div>
            </div>
            <button class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold">Save settings</button>
        </form>
    </div>
</div>
<script>
(function () {
    document.getElementById('newPost').onclick = function () {
        document.getElementById('editor').classList.remove('hidden');
        document.getElementById('edTitle').textContent = 'New post';
        document.getElementById('postForm').reset();
        document.getElementById('postId').value = 0;
        document.getElementById('postThumb').style.backgroundImage = '';
        document.getElementById('postImg').value = '';
        document.getElementById('postTitle').focus();
    };
    document.getElementById('edCancel').onclick = function () {
        document.getElementById('editor').classList.add('hidden');
    };
    document.getElementById('postImgFile').addEventListener('change', function () {
        if (!this.files[0]) return;
        var fd = new FormData();
        fd.append(window.ACCOUNT.csrfName, window.ACCOUNT.csrf);
        fd.append('image', this.files[0]);
        fetch('/account/blog/upload', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (j) {
            if (j.url) {
                document.getElementById('postImg').value = j.url;
                document.getElementById('postThumb').style.backgroundImage = 'url(' + j.url + ')';
            } else acctToast(j.message || 'Upload failed', false);
        });
    });
    document.getElementById('postForm').addEventListener('submit', function (e) {
        e.preventDefault();
        acctPost('blog/save', Object.fromEntries(new FormData(e.target))).then(function (r) {
            acctToast(r.success ? 'Saved' : (r.message || 'Failed'), r.success);
            if (r.success) location.href = '/account/blog';
        });
    });
    document.getElementById('blogSettings').addEventListener('submit', function (e) {
        e.preventDefault();
        acctPost('blog/settings', Object.fromEntries(new FormData(e.target))).then(function (r) {
            acctToast(r.message || 'Saved', r.success);
        });
    });
    document.querySelectorAll('.del-post').forEach(function (b) {
        b.onclick = function () {
            if (!confirm('Delete this post?')) return;
            acctPost('blog/delete', { id: b.dataset.id }).then(function (r) {
                if (r.success) b.closest('.glass').remove();
                else acctToast(r.message || 'Failed', false);
            });
        };
    });
})();
</script>
