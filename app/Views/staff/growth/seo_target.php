<?php
$t = $target;
$statusColor = ['active' => '#86efac', 'paused' => '#fcd34d', 'retired' => '#94a3b8', 'pending' => '#93c5fd'][$t['status']] ?? '#cbd5e1';
$connLabel = ['verified' => 'verified', 'pending' => 'pending', 'revoked' => 'revoked', 'error' => 'error', 'not_connected' => 'not connected'];
?>
<h1 style="font-size:1.3rem;margin:0 0 .5rem">SEO target #<?= (int) $t['id'] ?></h1>
<p style="color:#94a3b8;font-size:.85rem;margin:0 0 1rem">
  <?php if (! empty($t['asset_id'])): ?>
    Market asset #<?= (int) $t['asset_id'] ?><?= isset($asset) && $asset ? ' — ' . esc($asset['name']) : '' ?>
  <?php else: ?>
    Managed site #<?= (int) $t['site_id'] ?><?= isset($site) && $site ? ' — ' . esc($site['domain'] ?? $site['slug']) : '' ?>
  <?php endif; ?>
  · status <span style="color:<?= $statusColor ?>;font-weight:600"><?= esc($t['status']) ?></span>
  · serving_mode <b><?= esc($serving_mode) ?></b>
  · canonical <code><?= esc($t['canonical_origin'] ?? '—') ?></code>
</p>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:rgba(34,197,94,.15);color:#86efac;border:1px solid rgba(34,197,94,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">

  <section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem">
    <h2 style="font-size:.95rem;margin:0 0 .75rem">Connections</h2>
    <table style="width:100%;font-size:.82rem;border-collapse:collapse">
      <?php foreach ($connections as $key => $state): ?>
        <tr><td style="padding:4px;text-transform:uppercase;color:#cbd5e1"><?= esc($key) ?></td>
            <td style="color:<?= $state === 'verified' ? '#86efac' : '#94a3b8' ?>"><?= esc($connLabel[$state] ?? $state) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <form method="post" action="/staff/growth/seo/<?= (int) $t['id'] ?>/connection" style="margin-top:.75rem;display:flex;gap:8px;align-items:end">
      <?= csrf_field() ?>
      <select name="integration" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.8rem">
        <option value="gsc">GSC</option><option value="ga4">GA4</option>
        <option value="rank">Rank vendor</option><option value="pagespeed">PageSpeed</option>
      </select>
      <input name="property_ref" placeholder="Property ref" style="flex:1;padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.8rem">
      <button style="padding:6px 10px;border:0;border-radius:6px;background:#6366f1;color:#fff;font-size:.8rem;cursor:pointer">Register</button>
    </form>
    <form method="post" action="/staff/growth/seo/<?= (int) $t['id'] ?>/automation" style="margin-top:.9rem">
      <?= csrf_field() ?>
      <?php if ((int) $t['automation_enabled'] === 1): ?>
        <input type="hidden" name="enable" value="0">
        <span style="font-size:.8rem;color:#86efac">Autopublish opt-in recorded <?= esc((string) $t['automation_accepted_at']) ?> UTC</span>
        <button style="margin-left:8px;padding:5px 10px;border:1px solid rgba(239,68,68,.5);color:#f87171;background:rgba(255,255,255,.05);border-radius:6px;font-size:.78rem;cursor:pointer">Disable</button>
      <?php else: ?>
        <input type="hidden" name="enable" value="1">
        <button style="padding:5px 10px;border:1px solid rgba(99,102,241,.5);color:#93c5fd;background:rgba(255,255,255,.05);border-radius:6px;font-size:.78rem;cursor:pointer">Opt in to low-risk autopublish</button>
      <?php endif; ?>
    </form>
  </section>

  <section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem">
    <h2 style="font-size:.95rem;margin:0 0 .75rem">30-day funnel (server-side)</h2>
    <table style="width:100%;font-size:.82rem;border-collapse:collapse">
      <?php
      $stages = ['impression' => 'Impressions', 'visit' => 'Visits', 'cta_interaction' => 'CTA interactions',
                 'form_start' => 'Form starts', 'form_submit' => 'Submissions', 'qualified_lead' => 'Qualified',
                 'purchased_lead' => 'Purchased', 'confirmed_outcome' => 'Outcomes'];
      $fmap = [];
      foreach ($funnel as $f) { $fmap[$f['stage']] = (int) $f['n']; }
      foreach ($stages as $k => $label): ?>
        <tr><td style="padding:3px;color:#cbd5e1"><?= $label ?></td><td style="text-align:right;font-weight:600"><?= $fmap[$k] ?? 0 ?></td></tr>
      <?php endforeach; ?>
    </table>
    <h2 style="font-size:.95rem;margin:1rem 0 .5rem">Metrics (30d)</h2>
    <?php if (empty($metrics)): ?>
      <p style="font-size:.8rem;color:#94a3b8">No metric rows — collection requires a verified connection.</p>
    <?php else: ?>
      <table style="width:100%;font-size:.78rem;border-collapse:collapse">
        <tr style="color:#94a3b8;text-align:left"><th>Date</th><th>Source</th><th>Clicks</th><th>Impr.</th><th>Sessions</th><th>Leads</th></tr>
        <?php foreach (array_slice($metrics, -14) as $m): ?>
          <tr><td><?= esc($m['metric_date']) ?></td><td><?= esc($m['source']) ?></td>
              <td><?= (int) $m['clicks'] ?></td><td><?= (int) $m['impressions'] ?></td>
              <td><?= (int) $m['sessions'] ?></td><td><?= (int) $m['qualified_leads'] + (int) $m['sold_leads'] ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </section>
</div>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem;margin-top:1.25rem">
  <h2 style="font-size:.95rem;margin:0 0 .75rem">Keyword targets</h2>
  <?php if (empty($keywords)): ?>
    <p style="font-size:.82rem;color:#94a3b8">None mapped — run <code>spark growth:seo --commit</code> to map research keywords.</p>
  <?php else: ?>
    <table style="width:100%;font-size:.8rem;border-collapse:collapse">
      <tr style="color:#94a3b8;text-align:left"><th>Keyword</th><th>Intent</th><th>Priority</th><th>Page</th><th>Geo</th><th>Last result</th><th>Position</th></tr>
      <?php foreach ($keywords as $k): ?>
        <tr style="border-top:1px solid rgba(255,255,255,.08)">
          <td style="padding:5px"><?= esc($k['keyword'] ?? ('kw#' . $k['keyword_id'])) ?></td>
          <td><?= esc($k['intent'] ?? '—') ?></td><td><?= esc($k['priority'] ?? '—') ?></td>
          <td><?= esc($k['page_path']) ?></td><td><?= esc($k['geo_key']) ?></td>
          <td><?= esc($k['last_state'] ?? 'not measured') ?></td>
          <td><?= $k['last_position'] !== null ? (int) $k['last_position'] : '—' ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</section>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem;margin-top:1.25rem">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
    <h2 style="font-size:.95rem;margin:0">Recommendations</h2>
    <form method="post" action="/staff/growth/seo/<?= (int) $t['id'] ?>/audit">
      <?= csrf_field() ?>
      <button style="padding:6px 12px;border:1px solid rgba(99,102,241,.5);color:#93c5fd;background:rgba(255,255,255,.05);border-radius:6px;font-size:.8rem;cursor:pointer">Run baseline audit</button>
    </form>
  </div>

  <details style="margin-bottom:1rem">
    <summary style="font-size:.82rem;color:#93c5fd;cursor:pointer">Propose a change</summary>
    <form method="post" action="/staff/growth/seo/<?= (int) $t['id'] ?>/propose" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:.75rem;font-size:.8rem">
      <?= csrf_field() ?>
      <input name="seo_title" placeholder="seo.title" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <input name="seo_description" placeholder="seo.description" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <input name="hero_headline" placeholder="hero.headline" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <input name="hero_subheadline" placeholder="hero.subheadline" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <input name="cta_heading" placeholder="cta.heading" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <input name="cta_text" placeholder="cta.text" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <textarea name="rationale" placeholder="Rationale (required)" required style="grid-column:1/-1;padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px" rows="2"></textarea>
      <div style="grid-column:1/-1">
        <label style="display:block;color:#cbd5e1;margin-bottom:4px">Keyword basis (required — research keywords only)</label>
        <?php foreach (array_slice($keyword_options, 0, 12) as $ko): ?>
          <label style="display:inline-block;margin-right:12px"><input type="checkbox" name="keyword_refs[]" value="<?= (int) $ko['id'] ?>"> <?= esc($ko['keyword']) ?></label>
        <?php endforeach; ?>
      </div>
      <input name="evidence_refs" placeholder="Evidence refs, comma-separated (e.g. evidence:12, evidence:44)" required style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
      <select name="kind" style="padding:6px;border:1px solid rgba(255,255,255,.18);border-radius:6px">
        <option value="seo">SEO</option><option value="cro">CRO</option>
      </select>
      <button style="grid-column:1/-1;padding:8px;border:0;border-radius:6px;background:#6366f1;color:#fff;font-size:.82rem;cursor:pointer">Propose</button>
    </form>
  </details>

  <?php if (empty($recommendations)): ?>
    <p style="font-size:.82rem;color:#94a3b8">No recommendations yet.</p>
  <?php else: ?>
    <table style="width:100%;font-size:.8rem;border-collapse:collapse">
      <tr style="color:#94a3b8;text-align:left"><th>#</th><th>Kind</th><th>Risk</th><th>Status</th><th>Base→Applied</th><th>Rationale</th><th>Actions</th></tr>
      <?php foreach ($recommendations as $r): ?>
        <tr style="border-top:1px solid rgba(255,255,255,.08)">
          <td style="padding:6px"><?= (int) $r['id'] ?></td>
          <td><?= esc($r['kind'] ?? 'seo') ?></td>
          <td><?= esc($r['risk']) ?></td>
          <td><?= esc($r['status']) ?></td>
          <td><?= esc($r['base_revision'] ?? '?') ?> → <?= esc($r['applied_revision'] ?? '—') ?></td>
          <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= esc($r['rationale']) ?>"><?= esc(mb_strimwidth((string) $r['rationale'], 0, 60, '…')) ?></td>
          <td style="white-space:nowrap">
            <?php if ($r['status'] === 'proposed'): ?>
              <form method="post" action="/staff/growth/seo/recs/<?= (int) $r['id'] ?>/approve" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#86efac;cursor:pointer;font-size:.8rem">Approve</button></form>
              <form method="post" action="/staff/growth/seo/recs/<?= (int) $r['id'] ?>/reject" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#fca5a5;cursor:pointer;font-size:.8rem">Reject</button></form>
            <?php elseif ($r['status'] === 'approved'): ?>
              <form method="post" action="/staff/growth/seo/recs/<?= (int) $r['id'] ?>/apply" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#93c5fd;cursor:pointer;font-size:.8rem">Publish</button></form>
              <form method="post" action="/staff/growth/seo/recs/<?= (int) $r['id'] ?>/reject" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#fca5a5;cursor:pointer;font-size:.8rem">Reject</button></form>
            <?php elseif ($r['status'] === 'published'): ?>
              <form method="post" action="/staff/growth/seo/recs/<?= (int) $r['id'] ?>/rollback" style="display:inline" onsubmit="return confirm('Roll back to base revision?')"><?= csrf_field() ?><button style="border:0;background:none;color:#fca5a5;cursor:pointer;font-size:.8rem">Rollback</button></form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</section>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem;margin-top:1.25rem">
  <h2 style="font-size:.95rem;margin:0 0 .75rem">Experiments</h2>
  <?php if (empty($experiments)): ?>
    <p style="font-size:.82rem;color:#94a3b8">None — experiments are created when a recommendation is published.</p>
  <?php else: ?>
    <table style="width:100%;font-size:.8rem;border-collapse:collapse">
      <tr style="color:#94a3b8;text-align:left"><th>#</th><th>Rec</th><th>Status</th><th>Window</th><th>Min days</th><th>Decision</th></tr>
      <?php foreach ($experiments as $e): ?>
        <tr style="border-top:1px solid rgba(255,255,255,.08)">
          <td style="padding:6px"><?= (int) $e['id'] ?></td>
          <td>#<?= (int) $e['recommendation_id'] ?></td>
          <td><?= esc($e['status']) ?></td>
          <td><?= esc($e['evaluation_start']) ?> + <?= (int) $e['minimum_days'] ?>d</td>
          <td><?= (int) $e['minimum_days'] ?></td>
          <td>
            <?php if (in_array($e['status'], ['planned', 'running'], true)): ?>
              <form method="post" action="/staff/growth/seo/experiments/<?= (int) $e['id'] ?>/decide" style="display:flex;gap:6px;align-items:center">
                <?= csrf_field() ?>
                <select name="decision" style="padding:4px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.78rem">
                  <option value="retain">Retain</option><option value="revise">Revise</option><option value="revert">Revert</option>
                </select>
                <button style="padding:4px 10px;border:0;border-radius:6px;background:#6366f1;color:#fff;font-size:.78rem;cursor:pointer">Decide</button>
              </form>
            <?php else: ?>
              <?= esc($e['decision_reason'] ?? '—') ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</section>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem;margin-top:1.25rem">
  <h2 style="font-size:.95rem;margin:0 0 .75rem">Audits</h2>
  <?php foreach ($audits as $a): ?>
    <details style="border-top:1px solid rgba(255,255,255,.08);padding:6px 0">
      <summary style="font-size:.82rem;cursor:pointer"><?= esc($a['created_at']) ?> · <?= esc($a['source']) ?> · <b><?= esc($a['status']) ?></b></summary>
      <table style="width:100%;font-size:.78rem;margin-top:6px;border-collapse:collapse">
        <?php foreach ((json_decode((string) $a['findings'], true) ?: []) as $f): ?>
          <tr><td style="padding:3px;width:180px"><?= esc($f['check'] ?? '') ?></td>
              <td style="width:80px;color:<?= ($f['state'] ?? '') === 'pass' ? '#86efac' : (($f['state'] ?? '') === 'fail' ? '#fca5a5' : '#94a3b8') ?>"><?= esc($f['state'] ?? '') ?></td>
              <td style="color:#94a3b8"><?= esc($f['detail'] ?? '') ?></td></tr>
        <?php endforeach; ?>
      </table>
    </details>
  <?php endforeach; ?>
  <?php if (empty($audits)): ?><p style="font-size:.82rem;color:#94a3b8">No audits yet.</p><?php endif; ?>
</section>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1rem;margin-top:1.25rem">
  <h2 style="font-size:.95rem;margin:0 0 .75rem">Revisions</h2>
  <table style="width:100%;font-size:.8rem;border-collapse:collapse">
    <tr style="color:#94a3b8;text-align:left"><th>Rev</th><th>Scope</th><th>Reason</th><th>Hash</th><th>Created</th></tr>
    <?php foreach ($versions as $v): ?>
      <tr style="border-top:1px solid rgba(255,255,255,.08)">
        <td style="padding:5px"><?= (int) $v['revision'] ?></td><td><?= esc($v['scope']) ?></td><td><?= esc($v['reason']) ?></td>
        <td style="font-family:monospace;font-size:.72rem"><?= esc(substr((string) $v['content_hash'], 0, 12)) ?></td>
        <td><?= esc($v['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($versions)): ?><tr><td colspan="5" style="padding:10px;color:#94a3b8">No revisions.</td></tr><?php endif; ?>
  </table>
</section>
