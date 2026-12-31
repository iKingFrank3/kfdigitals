<?php

namespace App\Commands;

use App\Services\Growth\Adapters\AdapterRegistry;
use App\Services\Growth\EvidenceService;
use App\Services\Growth\HostRegistry;
use App\Services\Growth\KeywordIntelligence;
use App\Services\Growth\MarketAssetPublisher;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\ResearchRunner;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Muse market-discovery pipeline — one command, whole loop:
 *   candidates file → register markets → research run (live adapters)
 *   → score → approve evidence-backed winners → publish market sites.
 *
 *   php spark growth:muse data/muse-candidates.csv --dry-run
 *   php spark growth:muse data/muse-candidates.csv
 *   php spark growth:muse data/muse-candidates.csv --approve=55
 *   php spark growth:muse data/muse-candidates.csv --approve=55 --publish --template=5
 *
 * File formats (either):
 *   CSV   header: service,geo_type,city,state,county,zip,metro
 *   JSON  [{"service":"water heater repair","geo_type":"city","city":"Katy","state":"TX"}]
 * geo_type: city | county | zip | metro | cbsa
 *
 * --approve=N only approves markets whose LOWER score reaches N AND that
 * pass the evidence gate (no hard disqualifier, observed unmet-need +
 * economics evidence, real-evidence coverage floor). Nothing is approved
 * on score alone — the gate is the same one the UI review applies.
 * --publish creates the market asset, claims {service}-{geo} host label,
 * and publishes — the site goes live at {label}.kfdigitals.com.
 */
class GrowthMuse extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:muse';
    protected $description = 'Muse market discovery: register + research + score (+ approve + publish)';
    protected $usage       = 'growth:muse <file> [--dry-run] [--approve=SCORE] [--publish] [--template=N] [--staff=N] [--sources=a,b,c]';

    private const DEFAULT_SOURCES = ['places_api', 'keyword_api', 'serp_api'];

    public function run(array $params)
    {
        $db = Database::connect();

        // CI4 delivers raw tokens: integer keys = positionals, string keys
        // are option names ('approve=55' arrives as a literal key, so we
        // split it ourselves; '--approve 55' arrives as 'approve' => '55').
        $file = null;
        $opts = [];
        foreach ($params as $k => $v) {
            if (is_int($k)) {
                $file ??= $v;
            } elseif (str_contains((string) $k, '=')) {
                [$ok, $ov] = explode('=', (string) $k, 2);
                $opts[$ok] = $ov;
            } else {
                $opts[$k] = $v ?? true;
            }
        }
        $dryRun    = isset($opts['dry-run']);
        $approveAt = $opts['approve'] ?? null;
        $doPublish = isset($opts['publish']);
        $template  = (int) ($opts['template'] ?? 0);
        $staffId   = (int) ($opts['staff'] ?? 0);
        $srcOpt    = $opts['sources'] ?? null;
        $sources   = $srcOpt ? array_map('trim', explode(',', (string) $srcOpt)) : self::DEFAULT_SOURCES;

        // spark chdirs to public/ — resolve relative paths against ROOTPATH.
        if ($file !== null && ! is_file($file) && is_file(ROOTPATH . $file)) {
            $file = ROOTPATH . $file;
        }
        if (! $file || ! is_file($file)) {
            CLI::error('Candidates file required: php spark growth:muse <file.csv|file.json>');
            return;
        }
        $candidates = $this->loadCandidates($file);
        if ($candidates === []) {
            CLI::error('No usable candidates in ' . $file);
            return;
        }
        if ($staffId === 0) {
            $staffId = (int) ($db->table('users')->where('role', 'admin')->orderBy('id')->limit(1)->get()->getRowArray()['id'] ?? 1);
        }
        if ($doPublish && $template === 0) {
            $template = (int) ($db->table('templates')->orderBy('id')->limit(1)->get()->getRowArray()['id'] ?? 0);
            CLI::write("No --template given — defaulting to template #{$template}", 'yellow');
        }

        $registry = new MarketRegistry($db);
        $evidence = new EvidenceService($db);
        $scoring  = new MarketScoring($db, $evidence);
        $runner   = new ResearchRunner($db, $registry, $scoring, new KeywordIntelligence($db), new AdapterRegistry());

        // ---- 1. register + seed keywords ------------------------------------
        // keyword_api measures market_keywords rows — without seeded
        // keywords the source captures nothing. Seed the obvious
        // transactional phrases per market; staff can refine after.
        $kw         = new KeywordIntelligence($db);
        $marketIds  = [];
        $markets    = [];
        foreach ($candidates as $cand) {
            $row = $registry->register($cand['service'], $cand['geo_type'], $cand['geo']);
            if (! $row) {
                CLI::write("skip (invalid): {$cand['service']} @ {$cand['geo_type']}", 'yellow');
                continue;
            }
            $marketIds[] = (int) $row['id'];
            $markets[]   = $row;
            if (! $dryRun) {
                // No commas — DataForSEO treats them literally and
                // geo-qualified long-tail returns no volume. Mix head
                // terms (national demand) with clean geo phrases.
                $geo = trim(str_replace(',', '', (string) ($row['geo_name'] ?? '')));
                $svc = (string) ($row['service_name'] ?? '');
                foreach (array_unique([
                    $svc,
                    "{$svc} {$geo}",
                    "{$svc} near me",
                    "{$svc} in {$geo}",
                    "{$svc} cost {$geo}",
                    "{$svc} company {$geo}",
                ]) as $phrase) {
                    $kw->upsertKeyword((int) $row['id'], $phrase, 'transactional');
                }
            }
        }
        CLI::write('registered ' . count($marketIds) . ' markets', 'green');

        // ---- 2. research run (synchronous — no queue hop) --------------------
        $req = $runner->requestRun(null, ['candidates' => $candidates, 'sources' => $sources], $staffId, 'manual', false);
        if (! $req) {
            CLI::error('Could not create research run');
            return;
        }
        CLI::write('run #' . $req['id'] . ' executing (' . implode(',', $sources) . ')…');
        $status = $runner->execute((int) $req['id'], $dryRun);
        CLI::write("run status: {$status}", $status === 'complete' ? 'green' : 'yellow');

        if ($dryRun) {
            CLI::write('dry-run — nothing was written beyond registrations.', 'yellow');
            return;
        }

        // ---- 3. report -------------------------------------------------------
        $rows = [];
        foreach ($marketIds as $mid) {
            $m   = $registry->find($mid);
            $s   = $db->table('market_scores')->where('market_id', $mid)->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
            $ver = $scoring->canApprove($mid);
            $rows[] = [
                'id'         => $mid,
                'market'     => ($m['service_name'] ?? '?') . ' — ' . ($m['geo_name'] ?? '?'),
                'status'     => $m['status'] ?? '?',
                'score'      => $s ? $s['lower_score'] . '–' . $s['upper_score'] : '—',
                'coverage'   => $s ? round(((float) $s['evidence_coverage']) * 100) . '%' : '—',
                'score_id'   => (int) ($s['id'] ?? 0),
                'lower'      => (float) ($s['lower_score'] ?? 0),
                'gate'       => $ver['ok'] ? 'pass' : implode('; ', $ver['blockers']),
                'gate_ok'    => $ver['ok'],
            ];
        }
        CLI::table(array_map(static fn ($r) => [
            'id' => $r['id'], 'market' => $r['market'], 'score' => $r['score'],
            'coverage' => $r['coverage'], 'gate' => $r['gate_ok'] ? 'pass' : 'BLOCKED',
        ], $rows), ['id', 'market', 'score', 'coverage', 'gate']);

        // ---- 4. approve ------------------------------------------------------
        if ($approveAt !== null) {
            $threshold = is_numeric($approveAt) ? (float) $approveAt : 50.0;
            foreach ($rows as $r) {
                if (! $r['gate_ok'] || $r['lower'] < $threshold) {
                    continue;
                }
                foreach (['researching', 'review', 'approved'] as $to) {
                    if (! $registry->transition($r['id'], $to, $staffId, 'muse auto: score ' . $r['score'] . ', coverage ' . $r['coverage'])) {
                        break;
                    }
                }
                if ($r['score_id']) {
                    $scoring->markApproved($r['id'], $r['score_id']);
                }
                CLI::write("approved #{$r['id']} {$r['market']}", 'green');
            }
        }

        // ---- 5. publish ------------------------------------------------------
        if ($doPublish) {
            $publisher = new MarketAssetPublisher($db);
            $hosts     = new HostRegistry($db);
            foreach ($rows as $r) {
                $m = $registry->find($r['id']);
                if (($m['status'] ?? '') !== 'approved') {
                    continue;
                }
                $res = $publisher->createForMarket($r['id'], $template, $staffId);
                if ($res['error'] !== null && ! $res['asset']) {
                    CLI::write("asset failed #{$r['id']}: {$res['error']}", 'red');
                    continue;
                }
                $asset = $res['asset'];
                $label = $this->hostLabel($m, $hosts);
                if ($label !== null) {
                    $hosts->claimForAsset($label, (int) $asset['id']);
                    $publisher->syncCanonicalOrigin((int) $asset['id']);
                }
                $pub = $publisher->publish((int) $asset['id'], $staffId, (int) $asset['lock_version']);
                if ($pub['ok']) {
                    $root = env('infra.rootDomain') ?: 'kfdigitals.com';
                    CLI::write('LIVE  ' . ($label ? 'https://' . $label . '.' . $root : "asset #{$asset['id']}") . '  — ' . $r['market'], 'green');
                } else {
                    CLI::write("publish refused #{$r['id']}: {$pub['error']}", 'red');
                }
            }
        }
    }

    /** Parse CSV (header row) or JSON array into normalized candidates. */
    private function loadCandidates(string $file): array
    {
        $raw = file_get_contents($file);
        $out = [];
        if (str_ends_with(strtolower($file), '.json') || ltrim((string) $raw)[0] === '[') {
            foreach (json_decode((string) $raw, true) ?: [] as $row) {
                $out[] = $this->normRow($row);
            }
        } else {
            $fh   = fopen($file, 'r');
            $head = fgetcsv($fh);
            while (($row = fgetcsv($fh)) !== false) {
                $out[] = $this->normRow(array_combine($head, $row) ?: []);
            }
            fclose($fh);
        }
        return array_values(array_filter($out));
    }

    private function normRow(array $row): ?array
    {
        $service = trim((string) ($row['service'] ?? ''));
        $geoType = strtolower(trim((string) ($row['geo_type'] ?? 'city')));
        if ($service === '') {
            return null;
        }
        $geo = $row['geo'] ?? $row;
        return ['service' => $service, 'geo_type' => $geoType, 'geo' => [
            'city' => $geo['city'] ?? null, 'state' => $geo['state'] ?? null,
            'county' => $geo['county'] ?? null, 'zip' => $geo['zip'] ?? null,
            'metro' => $geo['metro'] ?? null, 'cbsa' => $geo['cbsa'] ?? null,
        ]];
    }

    /** service-geo host label: 'water-heater-repair' + 'katy-tx' → short slug ≤63. */
    private function hostLabel(array $market, HostRegistry $hosts): ?string
    {
        $svc = substr((string) $market['service_key'], 0, 24);
        $geo = substr(str_replace('_', '-', (string) $market['geo_key']), 0, 30);
        $base = trim(preg_replace('/-+/', '-', "{$svc}-{$geo}"), '-');
        for ($i = 0; $i < 5; $i++) {
            $label = $i === 0 ? $base : "{$base}-{$i}";
            if (strlen($label) > 63) {
                continue;
            }
            if (HostRegistry::normalize($label) !== null && $hosts->resolve($label) === null) {
                return $label;
            }
        }
        return null;
    }
}
