<?php
/**
 * Public sanitized market report. Vars: $r — the allowlisted payload from
 * ShareReport::sanitizedPayload(). NOTHING ELSE is available here by design.
 */
$stateBadge = [
    'observed' => '#15803d', 'not_found' => '#6b7280', 'unknown' => '#b45309', 'error' => '#b91c1c',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Market opportunity report — <?= esc($r['service']) ?>, <?= esc($r['geo_name']) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; }
        body { font-family: -apple-system, 'Segoe UI', system-ui, sans-serif; background: #0f1117; color: #e5e7eb; line-height: 1.5; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 24px; margin-bottom: 4px; }
        .sub { color: #9ca3af; font-size: 14px; margin-bottom: 24px; }
        .card { background: #1a1d27; border: 1px solid #2a2e3d; border-radius: 14px; padding: 20px; margin-bottom: 16px; }
        .card h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .06em; color: #9ca3af; margin-bottom: 12px; }
        .score { font-size: 34px; font-weight: 700; }
        .score small { font-size: 14px; color: #9ca3af; font-weight: 400; }
        .meta { font-size: 12px; color: #6b7280; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; color: #6b7280; font-weight: 500; font-size: 11px; padding: 6px 8px 6px 0; }
        td { padding: 6px 8px 6px 0; border-top: 1px solid #232736; vertical-align: top; }
        .bar { height: 6px; border-radius: 3px; background: #232736; overflow: hidden; margin-top: 4px; }
        .bar > div { height: 100%; border-radius: 3px; background: #6366f1; }
        .bar > div.proxy { background: #d97706; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .disc { font-size: 12px; color: #6b7280; margin-top: 20px; border-top: 1px solid #232736; padding-top: 16px; }
        .critlabel { width: 40%; color: #9ca3af; }
        .unk { color: #4b5563; font-style: italic; font-size: 12px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1><?= esc($r['service']) ?></h1>
    <div class="sub"><?= esc($r['geo_name']) ?> · <?= esc(ucfirst((string) $r['geo_type'])) ?> market · Generated <?= esc($r['generated_at']) ?></div>

    <div class="card">
        <h2>Opportunity assessment</h2>
        <?php if ($r['score']): ?>
        <div class="score"><?= esc(number_format($r['score']['lower'], 1)) ?><small>–<?= esc(number_format($r['score']['upper'], 1)) ?> / 100</small></div>
        <div class="meta">Evidence coverage <?= (int) $r['score']['coverage'] ?>% · ranges reflect uncertainty in available data</div>
        <?php else: ?>
        <p class="unk">Assessment pending — evidence is still being gathered for this market.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Assessment criteria</h2>
        <table>
            <?php foreach ($r['criteria'] as $crit): ?>
            <tr>
                <td class="critlabel"><?= esc($crit['label']) ?></td>
                <td>
                    <?php if ($crit['points'] === null): ?>
                    <span class="unk">insufficient data</span>
                    <?php else: ?>
                    <?= esc(number_format($crit['points'], 1)) ?> / <?= (int) $crit['max'] ?>
                    <div class="bar"><div class="<?= $crit['proxy'] ? 'proxy' : '' ?>" style="width: <?= max(0, min(100, ($crit['points'] / max(1, $crit['max'])) * 100)) ?>%"></div></div>
                    <?php if ($crit['proxy']): ?><div class="meta">based on indirect proxy data</div><?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <?php if ($r['evidence'] !== []): ?>
    <div class="card">
        <h2>Supporting evidence</h2>
        <table>
            <tr><th>Date</th><th>Measure</th><th>Value</th><th>Source type</th><th>Result</th></tr>
            <?php foreach ($r['evidence'] as $ev): ?>
            <tr>
                <td><?= esc($ev['observed_at']) ?></td>
                <td><?= esc(str_replace('_', ' ', (string) $ev['metric_key'])) ?></td>
                <td><?= $ev['metric_value'] !== null ? esc(rtrim(rtrim(number_format($ev['metric_value'], 2), '0'), '.')) . ($ev['unit'] ? ' ' . esc($ev['unit']) : '') : '<span class="unk">qualitative</span>' ?></td>
                <td><?= esc(str_replace('_', ' ', (string) $ev['source_type'])) ?></td>
                <td><span class="badge" style="color:#fff;background:<?= $stateBadge[$ev['result_state']] ?? '#374151' ?>"><?= esc(str_replace('_', ' ', (string) $ev['result_state'])) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($r['keywords'] !== []): ?>
    <div class="card">
        <h2>Search demand signals</h2>
        <table>
            <tr><th>Intent</th><th>Cluster</th><th>Opportunity</th></tr>
            <?php foreach ($r['keywords'] as $kw): ?>
            <tr>
                <td><?= esc($kw['intent']) ?></td>
                <td><?= esc((string) ($kw['cluster'] ?? '—')) ?></td>
                <td><?= esc(number_format($kw['score'], 1)) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>

    <div class="disc">
        Demand figures in this report are estimates derived from the cited evidence — they are not guarantees
        of market performance. Missing data is shown as "insufficient data" rather than assumed. Prepared by
        KF Digitals market research; shared privately and not intended for redistribution.
    </div>
</div>
</body>
</html>
