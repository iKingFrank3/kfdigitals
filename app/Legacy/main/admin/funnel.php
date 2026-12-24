<?php
/**
 * Admin — Sales Funnel overview.
 * Funnel-stage pipeline, live drafts, and the Premium-domain setup queue.
 * Auth: same require_auth('admin') gate as the dashboard.
 */
require_once __DIR__ . '/../assets/php/config.php';
require_once __DIR__ . '/../assets/php/auth.php';
init_session();
require_auth('admin');

$conn = get_db_connection();

// ---- funnel stages (leads from the self-serve funnel) ----
$stages = ['visitor','draft','saved','contact','checkout','won','abandoned'];
$stageCounts = array_fill_keys($stages, 0);
$r = $conn->query("SELECT funnel_stage, COUNT(*) c FROM leads WHERE funnel_stage IS NOT NULL GROUP BY funnel_stage");
while ($row = $r->fetch_assoc()) { $stageCounts[$row['funnel_stage']] = (int)$row['c']; }

// ---- stage filter ----
$filter = preg_replace('/[^a-z]/', '', $_GET['stage'] ?? '');
$where  = $filter && isset($stageCounts[$filter]) ? "WHERE funnel_stage = '$filter'" : "WHERE funnel_stage IS NOT NULL";
$leads  = $conn->query("SELECT id, business_name, email, phone, funnel_stage, source, marketing_consent, last_seen_at, created_at
                        FROM leads $where ORDER BY COALESCE(last_seen_at, created_at) DESC LIMIT 200");

// ---- live drafts ----
$drafts = [];
if ($conn->query("SHOW TABLES LIKE 'site_drafts'")->num_rows) {
    $dr = $conn->query("SELECT sd.*, t.name AS template_name FROM site_drafts sd LEFT JOIN templates t ON t.id = sd.template_id ORDER BY sd.updated_at DESC LIMIT 100");
    while ($d = $dr->fetch_assoc()) { $drafts[] = $d; }
}

// ---- Premium domain queue ----
$domains = $conn->query("SELECT sd.code, sd.web_address, sd.email, sd.status, sd.updated_at, l.business_name
                         FROM site_drafts sd LEFT JOIN leads l ON l.id = sd.lead_id
                         WHERE sd.hosting_tier = 'premium' ORDER BY sd.status = 'paid' DESC, sd.updated_at DESC");
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Funnel | KF Digitals Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>body{font-family:Inter,system-ui,sans-serif}</style>
</head><body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-4 py-8">
  <div class="flex items-center justify-between mb-8">
    <h1 class="text-2xl font-bold"><i class="fas fa-filter text-indigo-400 mr-2"></i>Sales Funnel</h1>
    <a href="/admin/dashboard.php" class="text-sm text-indigo-400 hover:text-indigo-300"><i class="fas fa-arrow-left mr-1"></i>Dashboard</a>
  </div>

  <!-- stage pipeline -->
  <div class="grid grid-cols-4 md:grid-cols-7 gap-2 mb-10">
    <?php foreach ($stageCounts as $s => $c): ?>
    <a href="?stage=<?= $s ?>" class="rounded-xl p-4 text-center border <?= $filter === $s ? 'border-indigo-500 bg-indigo-500/10' : 'border-white/10 bg-white/5' ?>">
      <div class="text-2xl font-bold <?= $s === 'won' ? 'text-green-400' : 'text-slate-200' ?>"><?= $c ?></div>
      <div class="text-xs uppercase tracking-wider text-slate-500"><?= $s ?></div>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- premium domain queue -->
  <h2 class="font-bold mb-3"><i class="fas fa-globe text-amber-400 mr-2"></i>Premium Domain Queue</h2>
  <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden mb-10">
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-slate-500 border-b border-white/10"><tr><th class="p-3">Domain</th><th class="p-3">Business</th><th class="p-3">Email</th><th class="p-3">Draft</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
      <tbody>
      <?php while ($d = $domains->fetch_assoc()): ?>
      <tr class="border-b border-white/5">
        <td class="p-3 font-mono text-indigo-300"><?= htmlspecialchars($d['web_address']) ?></td>
        <td class="p-3"><?= htmlspecialchars($d['business_name'] ?? '—') ?></td>
        <td class="p-3 text-slate-400"><?= htmlspecialchars($d['email'] ?? '—') ?></td>
        <td class="p-3"><a href="/create/<?= $d['code'] ?>" class="text-indigo-400 hover:underline" target="_blank"><?= $d['code'] ?></a></td>
        <td class="p-3"><?= $d['status'] === 'paid' ? '<span class="text-green-400">paid</span>' : '<span class="text-amber-400">' . htmlspecialchars($d['status']) . '</span>' ?></td>
        <td class="p-3 text-xs text-slate-500"><?= htmlspecialchars($d['updated_at']) ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php if (!$domains->num_rows): ?><p class="p-4 text-sm text-slate-500">No premium domain requests yet.</p><?php endif; ?>
  </div>

  <!-- live drafts -->
  <h2 class="font-bold mb-3"><i class="fas fa-file-alt text-indigo-400 mr-2"></i>Active Drafts</h2>
  <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden mb-10">
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-slate-500 border-b border-white/10"><tr><th class="p-3">Code</th><th class="p-3">Template</th><th class="p-3">Step</th><th class="p-3">Email</th><th class="p-3">Tier</th><th class="p-3">Address</th><th class="p-3">Status</th><th class="p-3">Expires</th></tr></thead>
      <tbody>
      <?php foreach ($drafts as $d): ?>
      <tr class="border-b border-white/5">
        <td class="p-3"><a href="/create/<?= $d['code'] ?>" class="text-indigo-400 hover:underline" target="_blank"><?= $d['code'] ?></a></td>
        <td class="p-3"><?= htmlspecialchars($d['template_name'] ?? '—') ?></td>
        <td class="p-3"><?= $d['step'] ?>/7</td>
        <td class="p-3 text-slate-400"><?= htmlspecialchars($d['email'] ?? '—') ?></td>
        <td class="p-3"><?= htmlspecialchars($d['hosting_tier']) ?></td>
        <td class="p-3 font-mono text-xs"><?= htmlspecialchars($d['web_address'] ?? '—') ?></td>
        <td class="p-3"><?= htmlspecialchars($d['status']) ?></td>
        <td class="p-3 text-xs text-slate-500"><?= htmlspecialchars($d['expires_at']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$drafts): ?><p class="p-4 text-sm text-slate-500">No drafts yet.</p><?php endif; ?>
  </div>

  <!-- leads -->
  <h2 class="font-bold mb-3"><i class="fas fa-users text-indigo-400 mr-2"></i>Funnel Leads <?= $filter ? "<span class='text-sm text-indigo-400'>— {$filter} <a href='?' class='text-xs text-slate-500'>(clear)</a></span>" : '' ?></h2>
  <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-slate-500 border-b border-white/10"><tr><th class="p-3">Business</th><th class="p-3">Email</th><th class="p-3">Phone</th><th class="p-3">Stage</th><th class="p-3">Source</th><th class="p-3">Consent</th><th class="p-3">Last seen</th></tr></thead>
      <tbody>
      <?php while ($l = $leads->fetch_assoc()): ?>
      <tr class="border-b border-white/5">
        <td class="p-3 font-semibold"><?= htmlspecialchars($l['business_name']) ?></td>
        <td class="p-3 text-slate-400"><?= htmlspecialchars($l['email']) ?></td>
        <td class="p-3 text-slate-400"><?= htmlspecialchars($l['phone'] ?? '—') ?></td>
        <td class="p-3"><span class="px-2 py-0.5 rounded text-xs <?= $l['funnel_stage'] === 'won' ? 'bg-green-500/20 text-green-300' : 'bg-indigo-500/20 text-indigo-300' ?>"><?= htmlspecialchars($l['funnel_stage']) ?></span></td>
        <td class="p-3 text-xs text-slate-500"><?= htmlspecialchars($l['source'] ?? '—') ?></td>
        <td class="p-3"><?= $l['marketing_consent'] ? '<i class="fas fa-check text-green-400"></i>' : '<i class="fas fa-times text-slate-600"></i>' ?></td>
        <td class="p-3 text-xs text-slate-500"><?= htmlspecialchars($l['last_seen_at'] ?? $l['created_at']) ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
