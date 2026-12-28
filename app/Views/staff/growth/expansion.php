<h1 style="font-size:1.3rem;margin:0 0 1rem">Expansion + monetization</h1>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:#e3f5e9;color:#14532d;border:1px solid #b7e2c5;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:#fdecec;color:#7a1f1f;border:1px solid #f2c9c9;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.25rem;margin-bottom:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Business milestones</h2>
  <p style="font-size:.8rem;color:#64748b;margin:0 0 .75rem">
    Expansion gate: <b><?= $gateOpen ? 'OPEN (verified)' : 'closed' ?></b> — suggestions can only be accepted while it is open.
  </p>
  <table style="width:100%;font-size:.82rem;border-collapse:collapse">
    <tr style="color:#64748b;text-align:left"><th>Key</th><th>Definition</th><th>Achieved</th><th>Verified</th><th></th></tr>
    <?php foreach ($milestones as $m): $def = json_decode((string) $m['definition_json'], true) ?: []; ?>
      <tr style="border-top:1px solid #f1f5f9">
        <td style="padding:6px;font-weight:600"><?= esc($m['milestone_key']) ?></td>
        <td style="color:#475569"><?= esc($def['label'] ?? '') ?> <span style="color:#94a3b8">(<?= esc($def['metric'] ?? 'manual') ?> ≥ <?= (int) ($def['threshold'] ?? 1) ?>)</span></td>
        <td><?= $m['achieved_at'] ? esc($m['achieved_at']) : '—' ?></td>
        <td><?= $m['verified_by'] ? 'user #' . (int) $m['verified_by'] : '<span style="color:#b91c1c">unverified</span>' ?></td>
        <td>
          <?php if (! $m['verified_by']): ?>
            <form method="post" action="/staff/growth/expansion/milestones/<?= esc($m['milestone_key']) ?>/verify">
              <?= csrf_field() ?>
              <button style="padding:4px 10px;border:1px solid #1e40af;color:#1e40af;background:#fff;border-radius:6px;font-size:.78rem;cursor:pointer">Verify</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($milestones)): ?><tr><td colspan="5" style="padding:10px;color:#64748b">No milestones — run <code>spark growth:expansion --commit</code>.</td></tr><?php endif; ?>
  </table>
</section>

<section style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.25rem;margin-bottom:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .5rem">Monetization recommendations</h2>
  <p style="font-size:.8rem;color:#64748b;margin:0 0 .75rem">Review-only — accepting records intent; a human applies changes outside this panel.</p>
  <table style="width:100%;font-size:.8rem;border-collapse:collapse">
    <tr style="color:#64748b;text-align:left"><th>#</th><th>Scope</th><th>Type</th><th>Current</th><th>Recommended</th><th>Confidence</th><th>Status</th><th></th></tr>
    <?php foreach ($recs as $r): $cur = json_decode((string) $r['current_value_json'], true) ?: []; $new = json_decode((string) $r['recommended_value_json'], true) ?: []; ?>
      <tr style="border-top:1px solid #f1f5f9">
        <td style="padding:6px"><?= (int) $r['id'] ?></td>
        <td><?= esc($r['scope_type']) ?> #<?= (int) $r['scope_id'] ?></td>
        <td><?= esc($r['recommendation_type']) ?></td>
        <td style="font-size:.75rem;color:#475569;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= esc(json_encode($cur)) ?></td>
        <td style="font-size:.75rem;color:#334155;max-width:240px" title="<?= esc(json_encode($new)) ?>"><?= esc($new['reason'] ?? json_encode($new)) ?></td>
        <td><?= esc($r['confidence']) ?></td>
        <td><?= esc($r['status']) ?><?= $r['applied_at'] ? ' · applied ' . esc($r['applied_at']) : '' ?></td>
        <td style="white-space:nowrap">
          <?php if ($r['status'] === 'proposed'): ?>
            <form method="post" action="/staff/growth/expansion/recs/<?= (int) $r['id'] ?>/accepted" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#14532d;cursor:pointer;font-size:.8rem">Accept</button></form>
            <form method="post" action="/staff/growth/expansion/recs/<?= (int) $r['id'] ?>/rejected" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#b91c1c;cursor:pointer;font-size:.8rem">Reject</button></form>
          <?php elseif ($r['status'] === 'accepted' && ! $r['applied_at']): ?>
            <form method="post" action="/staff/growth/expansion/recs/<?= (int) $r['id'] ?>/applied" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#1e40af;cursor:pointer;font-size:.8rem">Mark applied</button></form>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($recs)): ?><tr><td colspan="8" style="padding:10px;color:#64748b">No recommendations yet.</td></tr><?php endif; ?>
  </table>
</section>

<section style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Expansion suggestions</h2>
  <table style="width:100%;font-size:.8rem;border-collapse:collapse">
    <tr style="color:#64748b;text-align:left"><th>#</th><th>From market</th><th>Suggested geo</th><th>Confidence</th><th>Status</th><th>Result</th><th></th></tr>
    <?php foreach ($suggestions as $s): ?>
      <tr style="border-top:1px solid #f1f5f9">
        <td style="padding:6px"><?= (int) $s['id'] ?></td>
        <td><?= esc(($s['source_service'] ?? '?') . ' — ' . ($s['source_geo'] ?? '?')) ?></td>
        <td><?= esc($s['suggested_geo']) ?></td>
        <td><?= esc($s['confidence']) ?></td>
        <td><?= esc($s['status']) ?></td>
        <td><?= $s['created_market_id'] ? 'market #' . (int) $s['created_market_id'] : '—' ?></td>
        <td style="white-space:nowrap">
          <?php if ($s['status'] === 'pending'): ?>
            <form method="post" action="/staff/growth/expansion/suggestions/<?= (int) $s['id'] ?>/accept" style="display:inline"<?= $gateOpen ? '' : ' onsubmit="return confirm(\'Gate is closed — this will fail. Continue?\')"' ?>><?= csrf_field() ?><button style="border:0;background:none;color:#14532d;cursor:pointer;font-size:.8rem">Accept</button></form>
            <form method="post" action="/staff/growth/expansion/suggestions/<?= (int) $s['id'] ?>/reject" style="display:inline"><?= csrf_field() ?><button style="border:0;background:none;color:#b91c1c;cursor:pointer;font-size:.8rem">Reject</button></form>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($suggestions)): ?><tr><td colspan="7" style="padding:10px;color:#64748b">No suggestions yet.</td></tr><?php endif; ?>
  </table>
</section>
