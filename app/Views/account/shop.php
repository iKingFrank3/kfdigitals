<?php /** /account/shop. Vars: $products, $orders, $stripe, $editId */
$edit = null;
foreach ($products ?? [] as $p) {
    if ((int) $p['id'] === (int) ($editId ?? 0)) { $edit = $p; break; }
}
$ordBadge = ['pending' => 'bg-amber-500/20 text-amber-300', 'processing' => 'bg-brand-500/20 text-brand-300', 'shipped' => 'bg-green-500/20 text-green-300', 'delivered' => 'bg-green-500/20 text-green-300', 'cancelled' => 'bg-gray-500/20 text-gray-400', 'refunded' => 'bg-red-500/20 text-red-300'];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold">Shop</h1>
            <p class="text-sm text-gray-400 mt-1">Products on your site's shop page + orders.</p>
        </div>
        <button id="newProd" class="px-4 py-2.5 rounded-xl gradient-accent text-sm font-semibold"><i class="fas fa-plus mr-1"></i>New product</button>
    </div>

    <?php if (isset($_GET['stripe_connected'])): ?>
    <div class="mb-5 px-4 py-3 rounded-xl bg-green-500/10 border border-green-500/30 text-sm text-green-300"><i class="fas fa-check-circle mr-2"></i>Stripe account connected.</div>
    <?php endif; ?>
    <?php if (isset($_GET['stripe_error'])): ?>
    <div class="mb-5 px-4 py-3 rounded-xl bg-red-500/10 border border-red-500/30 text-sm text-red-300"><i class="fas fa-exclamation-circle mr-2"></i>Stripe connection failed — <?= esc($_GET['stripe_error']) ?></div>
    <?php endif; ?>

    <!-- Payouts -->
    <div class="glass rounded-2xl p-5 mb-6 flex flex-wrap items-center gap-4">
        <div class="w-11 h-11 rounded-xl bg-white/5 border border-white/10 flex items-center justify-center"><i class="fab fa-stripe-s text-lg"></i></div>
        <div class="flex-1 min-w-0">
            <div class="font-bold text-sm">Payouts</div>
            <?php if (!empty($stripe['connected'])): ?>
            <div class="text-xs text-gray-400">Stripe connected — <?= !empty($stripe['payouts_enabled']) ? 'payouts enabled' : 'finish setup in Stripe to enable payouts' ?></div>
            <?php else: ?>
            <div class="text-xs text-gray-400">Connect Stripe to accept card payments.</div>
            <?php endif; ?>
        </div>
        <?php if (empty($stripe['connected'])): ?>
        <button id="connectStripe" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold">Connect Stripe</button>
        <?php endif; ?>
    </div>

    <!-- Product editor -->
    <div id="editor" class="glass rounded-2xl p-6 mb-6 <?= $edit ? '' : 'hidden' ?>">
        <h2 class="font-bold mb-4"><?= $edit ? 'Edit product' : 'New product' ?></h2>
        <form id="prodForm" class="space-y-4">
            <input type="hidden" name="id" id="prodId" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <div><label class="field-label">Name</label><input name="name" id="prodName" required value="<?= esc($edit['name'] ?? '') ?>"></div>
            <div><label class="field-label">Description</label><textarea name="description" rows="3"><?= esc($edit['description'] ?? '') ?></textarea></div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="field-label">Price</label><input name="price" type="number" step="0.01" min="0" required value="<?= esc($edit['price'] ?? '') ?>"></div>
                <div><label class="field-label">Sale price</label><input name="sale_price" type="number" step="0.01" min="0" value="<?= esc($edit['sale_price'] ?? '') ?>"></div>
                <div><label class="field-label">SKU</label><input name="sku" value="<?= esc($edit['sku'] ?? '') ?>"></div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="field-label">Type</label>
                    <select name="product_type"><option value="physical" <?= ($edit['product_type'] ?? '') !== 'digital' ? 'selected' : '' ?>>Physical</option><option value="digital" <?= ($edit['product_type'] ?? '') === 'digital' ? 'selected' : '' ?>>Digital</option></select></div>
                <div><label class="field-label">Stock</label><input name="stock_quantity" type="number" min="0" value="<?= esc($edit['stock_quantity'] ?? 0) ?>"></div>
                <div class="flex flex-col justify-end gap-1 text-xs text-gray-400">
                    <label><input type="checkbox" name="track_inventory" value="1" class="!w-auto" <?= !empty($edit['track_inventory']) ? 'checked' : '' ?>> Track inventory</label>
                    <label><input type="checkbox" name="is_active" value="1" class="!w-auto" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Show on site</label>
                </div>
            </div>
            <div>
                <label class="field-label">Images <span class="font-normal text-gray-600">(up to 6)</span></label>
                <div id="imgRow" class="flex flex-wrap gap-2">
                    <?php foreach (json_decode($edit['images'] ?? '[]', true) ?: [] as $img): ?>
                    <div class="img-chip relative w-16 h-16 rounded-lg bg-cover bg-center border border-white/10" style="background-image:url(<?= esc($img, 'attr') ?>)" data-url="<?= esc($img, 'attr') ?>">
                        <button type="button" class="img-rm absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-500 text-[10px]">×</button>
                    </div>
                    <?php endforeach; ?>
                    <label class="w-16 h-16 rounded-lg border border-dashed border-white/20 flex items-center justify-center cursor-pointer text-gray-500 hover:text-white hover:border-white/40"><i class="fas fa-plus"></i><input type="file" id="imgFile" accept="image/*" hidden></label>
                </div>
                <p class="text-[10px] text-gray-600 leading-relaxed mt-1.5 max-w-md"><?= esc(\App\Compliance\Services\Clickwrap::uploadRights()) ?></p>
            </div>
            <div class="flex items-center gap-3">
                <button class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Save product</button>
                <button type="button" id="edCancel" class="text-xs text-gray-400 hover:text-white">Cancel</button>
            </div>
        </form>
    </div>

    <!-- Products -->
    <?php if (empty($products)): ?>
    <div class="glass rounded-2xl p-10 text-center mb-8">
        <i class="fas fa-store text-3xl text-gray-600 mb-3"></i>
        <p class="text-gray-400 text-sm">No products yet.</p>
    </div>
    <?php else: ?>
    <div class="grid sm:grid-cols-2 gap-3 mb-8">
        <?php foreach ($products as $p):
            $imgs = json_decode($p['images'] ?? '[]', true) ?: [];
            $thumb = $imgs[0] ?? ''; ?>
        <div class="glass rounded-xl p-4 flex items-center gap-3">
            <div class="w-14 h-14 rounded-lg bg-white/5 bg-cover bg-center border border-white/10 shrink-0" <?= $thumb ? 'style="background-image:url(' . esc($thumb, 'attr') . ')"' : '' ?>></div>
            <div class="flex-1 min-w-0">
                <div class="font-semibold truncate"><?= esc($p['name']) ?></div>
                <div class="text-xs text-gray-400">
                    $<?= esc(number_format((float) $p['price'], 2)) ?>
                    <?php if (!empty($p['sale_price'])): ?><span class="text-green-400">→ $<?= esc(number_format((float) $p['sale_price'], 2)) ?></span><?php endif; ?>
                    <?php if (empty($p['is_active'])): ?><span class="text-gray-600">· hidden</span><?php endif; ?>
                    <?php if (!empty($p['track_inventory'])): ?><span class="text-gray-600">· <?= (int) $p['stock_quantity'] ?> in stock</span><?php endif; ?>
                </div>
            </div>
            <a href="?edit=<?= (int) $p['id'] ?>" class="text-xs text-brand-300 hover:text-brand-400 px-2">Edit</a>
            <button class="del-prod text-xs text-red-400/70 hover:text-red-400 px-2" data-id="<?= (int) $p['id'] ?>">Delete</button>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Orders -->
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Orders</h2>
    <?php if (empty($orders)): ?>
    <div class="glass rounded-2xl p-8 text-center"><p class="text-gray-400 text-sm">No orders yet.</p></div>
    <?php else: ?>
    <div class="space-y-2">
        <?php foreach ($orders as $o): $st = (string) ($o['status'] ?? 'pending'); ?>
        <div class="glass rounded-xl p-4 flex items-center gap-3">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="font-semibold">#<?= esc($o['order_number']) ?></span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $ordBadge[$st] ?? $ordBadge['pending'] ?>"><?= esc(strtoupper($st)) ?></span>
                </div>
                <div class="text-xs text-gray-400 truncate"><?= esc($o['customer_name'] ?? '') ?> · <?= esc($o['customer_email'] ?? '') ?> · <?= esc(substr((string) $o['created_at'], 0, 16)) ?></div>
            </div>
            <div class="font-bold">$<?= esc(number_format((float) $o['total'], 2)) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script>
(function () {
    document.getElementById('connectStripe')?.addEventListener('click', function () {
        acctPost('shop/connect', {}).then(function (r) {
            if (r.url) location.href = r.url; else acctToast(r.message || 'Failed', false);
        });
    });
    document.getElementById('newProd').onclick = function () {
        document.getElementById('editor').classList.remove('hidden');
        document.getElementById('prodForm').reset();
        document.getElementById('prodId').value = 0;
        document.querySelectorAll('#imgRow .img-chip').forEach(function (c) { c.remove(); });
        document.getElementById('prodName').focus();
    };
    document.getElementById('edCancel').onclick = function () {
        document.getElementById('editor').classList.add('hidden');
    };
    document.getElementById('imgFile').addEventListener('change', function () {
        if (!this.files[0]) return;
        var fd = new FormData();
        fd.append(window.ACCOUNT.csrfName, window.ACCOUNT.csrf);
        fd.append('image', this.files[0]);
        fetch('/account/shop/upload', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (j) {
            if (!j.url) { acctToast(j.message || 'Upload failed', false); return; }
            var row = document.getElementById('imgRow');
            if (row.querySelectorAll('.img-chip').length >= 6) { acctToast('Max 6 images', false); return; }
            var d = document.createElement('div');
            d.className = 'img-chip relative w-16 h-16 rounded-lg bg-cover bg-center border border-white/10';
            d.style.backgroundImage = 'url(' + j.url + ')';
            d.dataset.url = j.url;
            d.innerHTML = '<button type="button" class="img-rm absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-500 text-[10px]">×</button>';
            row.insertBefore(d, row.lastElementChild);
        });
    });
    document.getElementById('imgRow').addEventListener('click', function (e) {
        if (e.target.classList.contains('img-rm')) e.target.closest('.img-chip').remove();
    });
    document.getElementById('prodForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var data = Object.fromEntries(new FormData(e.target));
        var imgs = [];
        document.querySelectorAll('#imgRow .img-chip').forEach(function (c) { imgs.push(c.dataset.url); });
        var fd = {};
        Object.keys(data).forEach(function (k) { fd[k] = data[k]; });
        imgs.forEach(function (u, i) { fd['images[' + i + ']'] = u; });
        acctPost('shop/save', fd).then(function (r) {
            acctToast(r.success ? 'Saved' : (r.message || 'Failed'), r.success);
            if (r.success) location.href = '/account/shop';
        });
    });
    document.querySelectorAll('.del-prod').forEach(function (b) {
        b.onclick = function () {
            if (!confirm('Delete this product?')) return;
            acctPost('shop/delete', { id: b.dataset.id }).then(function (r) {
                if (r.success) location.reload(); else acctToast(r.message || 'Failed', false);
            });
        };
    });
})();
</script>
