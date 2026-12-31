<?php

namespace App\Services\Growth;

use App\Services\Growth\Adapters\AdapterRegistry;
use CodeIgniter\Database\BaseConnection;

/**
 * Research run orchestration per contract §3/T2 + T9 queue rules.
 *
 * Invariants:
 *  - on-demand and scheduled runs execute the SAME pipeline and converge on
 *    the same idempotent records (markets, evidence, keywords — never
 *    duplicated regardless of trigger)
 *  - no overlap: a schedule or market with a queued/running run refuses a
 *    second one; the existing run id is returned instead
 *  - dry-run computes the full plan and writes NOTHING
 *  - source-budget controls: sources listed in filters are checked against
 *    ApiBudget before work; a denied source is skipped and the run lands
 *    'partial' — never silently absent data masquerading as zero
 *  - partial/error data stays visible in source_summary
 *  - retry: transient failure inside a run throws → JobQueue retry/backoff;
 *    cancel only touches queued runs, never running ones
 */
class ResearchRunner
{
    public const JOB_TYPE = 'research.run';

    /** Nominal reservation per source call — adapters settle actuals once wired. */
    private const SOURCE_ESTIMATE_MICROS = 100000;

    private AdapterRegistry $adapters;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly MarketRegistry $registry,
        private readonly MarketScoring $scoring,
        private readonly KeywordIntelligence $keywords,
        ?AdapterRegistry $adapters = null,
    ) {
        $this->adapters = $adapters ?? new AdapterRegistry();
    }

    // ------------------------------------------------------------ schedules --

    public function createSchedule(string $name, array $filters, int $intervalMinutes, string $timezone, int $createdBy): ?int
    {
        if (trim($name) === '' || $intervalMinutes < 60 || ! in_array($timezone, timezone_identifiers_list(), true) || $filters === []) {
            return null;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('research_schedules')->insert([
            'name'             => mb_substr(trim($name), 0, 150),
            'filters'          => json_encode($filters),
            'interval_minutes' => $intervalMinutes,
            'timezone'         => $timezone,
            'enabled'          => 0, // disabled until explicitly enabled — fail closed
            'next_run_at'      => null,
            'created_by'       => $createdBy,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        return (int) $this->db->insertID();
    }

    /** Enable + schedule first run. Returns false when the schedule doesn't exist. */
    public function enableSchedule(int $scheduleId): bool
    {
        $row = $this->db->table('research_schedules')->where('id', $scheduleId)->get()->getRowArray();
        if (! $row) {
            return false;
        }
        return (bool) $this->db->table('research_schedules')->where('id', $scheduleId)->update([
            'enabled'     => 1,
            'next_run_at' => gmdate('Y-m-d H:i:s'),
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function disableSchedule(int $scheduleId): bool
    {
        return (bool) $this->db->table('research_schedules')->where('id', $scheduleId)->update([
            'enabled'     => 0,
            'next_run_at' => null,
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** Reschedule to a specific next-run time (snooze/cadence correction). */
    public function reschedule(int $scheduleId, string $nextRunAt): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $nextRunAt)) {
            return false;
        }
        return (bool) $this->db->table('research_schedules')->where('id', $scheduleId)->where('enabled', 1)->update([
            'next_run_at' => $nextRunAt,
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ]);
    }

    // ---------------------------------------------------------------- runs --

    /**
     * Request an on-demand run. Converges with any queued/running run for
     * the same market+filters — returns ['id','created','overlap'].
     */
    public function requestRun(?int $marketId, array $filters, ?int $requestedBy, string $trigger = 'manual', bool $enqueue = true): ?array
    {
        if ($marketId === null && $filters === []) {
            return null; // a run must target something
        }
        if ($marketId !== null && ! $this->db->table('markets')->where('id', $marketId)->get()->getRowArray()) {
            return null;
        }

        ksort($filters);
        $slot  = gmdate('Y-m-d H:i'); // minute granularity — double-clicks dedupe, later re-runs allowed
        $key   = hash('sha256', implode('|', [$trigger, '0', (string) $marketId, json_encode($filters), $slot]));

        // No-overlap: identical market+filters already active?
        $active = $this->db->table('research_runs')
            ->where('market_id', $marketId ?? 0)
            ->whereIn('status', ['queued', 'running'])
            ->get()->getResultArray();
        foreach ($active as $row) {
            $af = json_decode((string) $row['filters'], true);
            if (is_array($af)) {
                ksort($af);
            }
            if (json_encode($af) === json_encode($filters) && $row['trigger_type'] === $trigger) {
                return ['id' => (int) $row['id'], 'created' => false, 'overlap' => true];
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        try {
            $this->db->table('research_runs')->insert([
                'schedule_id'  => null,
                'market_id'    => $marketId,
                'requested_by' => $requestedBy,
                'trigger_type' => $trigger,
                'run_key'      => $key,
                'filters'      => json_encode($filters),
                'status'       => 'queued',
                'created_at'   => $now,
            ]);
            $runId = (int) $this->db->insertID();
        } catch (\Throwable $e) {
            // run_key UNIQUE: identical market+filters already ran this
            // minute — converge on that row instead of erroring out.
            $existing = $this->db->table('research_runs')->where('run_key', $key)->get()->getRowArray();
            if ($existing) {
                return ['id' => (int) $existing['id'], 'created' => false, 'overlap' => true];
            }
            throw $e;
        }

        if ($enqueue) {
            $queue = new JobQueue($this->db);
            $queue->enqueue(self::JOB_TYPE, ['run_id' => $runId], 'run-' . $key);
        }

        return ['id' => $runId, 'created' => true, 'overlap' => false];
    }

    /** Cancel a queued run. Running/complete runs are untouchable. */
    public function cancelRun(int $runId): bool
    {
        $this->db->table('research_runs')
            ->where('id', $runId)->where('status', 'queued')
            ->update(['status' => 'cancelled', 'completed_at' => gmdate('Y-m-d H:i:s')]);
        return $this->db->affectedRows() === 1;
    }

    /**
     * Sweep due schedules and enqueue their runs. No overlap: a schedule
     * with an active run is skipped (and its next_run_at still advances so
     * a stuck run doesn't pile up duplicates).
     */
    public function sweepDue(int $limit = 20): array
    {
        $now  = gmdate('Y-m-d H:i:s');
        $due  = $this->db->table('research_schedules')
            ->where('enabled', 1)->where('next_run_at <=', $now)
            ->orderBy('next_run_at', 'asc')->limit($limit)
            ->get()->getResultArray();

        $enqueued = 0;
        $skipped  = 0;
        foreach ($due as $sched) {
            $sid      = (int) $sched['id'];
            $interval = max(60, (int) $sched['interval_minutes']);
            $next     = gmdate('Y-m-d H:i:s', time() + $interval * 60);

            $activeCount = $this->db->table('research_runs')
                ->where('schedule_id', $sid)->whereIn('status', ['queued', 'running'])
                ->countAllResults();

            if ($activeCount > 0) {
                $skipped++;
            } else {
                $filters = json_decode((string) $sched['filters'], true) ?: [];
                ksort($filters);
                $slot = gmdate('Y-m-d H:i:s', (int) (floor(time() / ($interval * 60)) * $interval * 60));
                $key  = hash('sha256', implode('|', ['scheduled', (string) $sid, json_encode($filters), $slot]));

                $this->db->table('research_runs')->insert([
                    'schedule_id'  => $sid,
                    'market_id'    => null,
                    'requested_by' => null,
                    'trigger_type' => 'scheduled',
                    'run_key'      => $key,
                    'filters'      => json_encode($filters),
                    'status'       => 'queued',
                    'created_at'   => $now,
                ]);
                $runId = (int) $this->db->insertID();
                (new JobQueue($this->db))->enqueue(self::JOB_TYPE, ['run_id' => $runId], 'run-' . $key);
                $enqueued++;
            }

            $this->db->table('research_schedules')->where('id', $sid)->update([
                'next_run_at' => $next,
                'last_run_at' => $now,
                'updated_at'  => $now,
            ]);
        }

        return ['due' => count($due), 'enqueued' => $enqueued, 'skipped_overlap' => $skipped];
    }

    /**
     * Execute a run — the shared pipeline for manual AND scheduled triggers.
     * dry_run writes nothing. Returns final status; throws on hard failure
     * so the job queue can retry.
     */
    public function execute(int $runId, bool $dryRun = false): string
    {
        $run = $this->db->table('research_runs')->where('id', $runId)->get()->getRowArray();
        if (! $run || in_array($run['status'], ['complete', 'cancelled', 'running', 'partial'], true)) {
            return $run['status'] ?? 'failed';
        }

        $startedAt = gmdate('Y-m-d H:i:s');
        if (! $dryRun) {
            $this->db->table('research_runs')->where('id', $runId)->update([
                'status' => 'running', 'started_at' => $startedAt,
            ]);
        }

        $filters = json_decode((string) $run['filters'], true) ?: [];
        $summary = [
            'dry_run'          => $dryRun,
            'markets_matched'  => 0,
            'markets_scored'   => 0,
            'keywords_scored'  => 0,
            'sources'          => [],
            'missing_data'     => [],
        ];

        // ---- source-budget controls + adapter gating ------------------------
        // A source only enters $activeSources when its adapter exists, is
        // configured, AND budget allowed a reservation. Everything else is
        // reported honestly in the summary — never silently absent.
        $sourcesRequested = array_values(array_filter((array) ($filters['sources'] ?? [])));
        $budget        = new ApiBudget($this->db);
        $activeSources = []; // src => ['usage','adapter','cost','failed','rows']
        foreach ($sourcesRequested as $src) {
            $src = (string) $src;
            if ($dryRun) {
                // Dry-run writes NOTHING — budget state reported as unchecked.
                $summary['sources'][] = ['source' => $src, 'allowed' => null, 'reason' => 'dry_run_unchecked'];
                continue;
            }
            $adapter = $this->adapters->for($src);
            if ($adapter === null) {
                $summary['sources'][] = ['source' => $src, 'allowed' => null, 'reason' => 'no_adapter'];
                continue;
            }
            if (! $adapter->configured()) {
                $summary['sources'][] = ['source' => $src, 'allowed' => null, 'reason' => 'unconfigured'];
                continue;
            }
            $usageId = $budget->reserve($src, self::SOURCE_ESTIMATE_MICROS, 'run-' . $runId . '-' . $src, null, $run['market_id'] !== null ? (int) $run['market_id'] : null);
            if ($usageId === null) {
                $summary['sources'][] = ['source' => $src, 'allowed' => false, 'reason' => 'budget_denied'];
                continue;
            }
            $activeSources[$src] = ['usage' => $usageId, 'adapter' => $adapter, 'cost' => 0, 'failed' => false, 'rows' => 0];
        }

        // ---- market resolution ---------------------------------------------
        $markets = [];
        if ($run['market_id'] !== null) {
            $m = $this->registry->find((int) $run['market_id']);
            if ($m) {
                $markets[] = $m;
            }
        } else {
            // Filters may register NEW candidate markets or match existing ones.
            $candidates = (array) ($filters['candidates'] ?? []);
            foreach ($candidates as $cand) {
                if (! is_array($cand) || empty($cand['service']) || empty($cand['geo_type'])) {
                    continue;
                }
                if ($dryRun) {
                    $markets[] = ['id' => null, 'service_key' => MarketRegistry::serviceKey((string) $cand['service']), 'dry' => true];
                } else {
                    $row = $this->registry->register(
                        (string) $cand['service'],
                        (string) $cand['geo_type'],
                        (array) ($cand['geo'] ?? [])
                    );
                    if ($row) {
                        $markets[] = $row;
                    }
                }
            }
            $searchFilters = array_intersect_key($filters, array_flip(['service', 'geo_type', 'state', 'status', 'q']));
            if ($searchFilters !== []) {
                foreach ($this->registry->search($searchFilters, 'created', 'desc', 100) as $row) {
                    $markets[] = $row;
                }
            }
        }
        // Deduplicate resolved markets by id.
        $seen = [];
        $markets = array_values(array_filter($markets, static function ($m) use (&$seen) {
            $k = $m['id'] ?? ('dry-' . ($m['service_key'] ?? '?'));
            if (isset($seen[$k])) {
                return false;
            }
            $seen[$k] = true;
            return true;
        }));
        $summary['markets_matched'] = count($markets);

        // ---- per-market: evidence collection THEN recompute ----------------
        // Adapters run first so freshly captured evidence feeds this same
        // run's scoring recompute — one pass, no stale reads.
        $evidenceSvc = new EvidenceService($this->db);
        $composite   = new CompositeScoring(
            $this->db,
            new SeoOpportunityScoring($this->db, $evidenceSvc),
            new MonetizationOpportunityScoring($this->db, $evidenceSvc)
        );
        foreach ($markets as $market) {
            if ($dryRun || $market['id'] === null) {
                continue;
            }
            $mid = (int) $market['id'];

            $kwRows = $this->db->table('market_keywords')->where('market_id', $mid)->get()->getResultArray();

            foreach ($activeSources as $src => &$state) {
                $input             = $market;
                $input['keywords'] = array_column($kwRows, 'keyword');
                $result            = $state['adapter']->collect($input);
                $state['cost'] += (int) ($result['cost'] ?? 0);
                if (in_array($result['status'] ?? 'error', ['error', 'partial'], true)) {
                    $state['failed'] = true;
                }
                foreach ((array) ($result['rows'] ?? []) as $row) {
                    $rec = $evidenceSvc->record($mid, $row + [
                        'run_id'      => $runId,
                        'source_type' => $src,
                        'source_name' => $state['adapter']->sourceName(),
                        'observed_at' => gmdate('Y-m-d'),
                    ]);
                    if ($rec !== null && $rec['created']) {
                        $state['rows']++;
                    }
                }
            }
            unset($state);

            // Derive market-level aggregates (monthly_search_volume,
            // cpc_high_cents) from any freshly captured per-keyword rows so
            // automated adapter data actually feeds the scoring recompute.
            (new EvidenceAggregator($this->db, $evidenceSvc))->derive($mid, $runId);

            $scored = $this->scoring->score($mid, $runId);
            if ($scored) {
                $summary['markets_scored']++;
                foreach (MarketScoring::MAX as $crit => $_max) {
                    if (($scored['criteria'][$crit] ?? null) === null) {
                        $summary['missing_data'][] = ['market_id' => $mid, 'criterion' => $crit];
                    }
                }
            }

            // Three-score composite: append-only row snapshotting the 40/30/30
            // weights, computed AFTER the market score recompute so it reads
            // this run's fresh inputs.
            if ($composite->compute($mid) !== null) {
                $summary['composites_computed'] = ($summary['composites_computed'] ?? 0) + 1;
            }

            $providerCount = (int) $this->db->table('market_businesses')
                ->where('market_id', $mid)->whereIn('role_type', ['supplier', 'both'])->where('active_state', 'active')
                ->countAllResults();
            foreach ($kwRows as $kw) {
                if ($this->keywords->scoreKeyword((int) $kw['id'], $providerCount) !== null) {
                    $summary['keywords_scored']++;
                }
            }
        }

        // ---- settle budgets with actuals + report capture ----------------------
        $adapterFailed = false;
        foreach ($activeSources as $src => $state) {
            $budget->settle($state['usage'], $state['cost'], ! $state['failed']);
            if ($state['failed']) {
                $adapterFailed = true;
            }
            $summary['sources'][] = [
                'source'  => $src,
                'allowed' => true,
                'reason'  => $state['failed'] ? 'adapter_errors' : 'captured',
                'rows'    => $state['rows'],
                'cost_micros' => $state['cost'],
            ];
        }

        // ---- final status ---------------------------------------------------------
        $deniedSources  = array_filter($summary['sources'], static fn ($s) => ($s['allowed'] ?? null) === false);
        $blockedSources = array_filter($summary['sources'], static fn ($s) => in_array($s['reason'] ?? '', ['unconfigured', 'no_adapter'], true));
        $status = 'complete';
        if ($deniedSources !== [] || $blockedSources !== [] || $adapterFailed || $summary['missing_data'] !== []) {
            $status = 'partial'; // visible partiality — never silent zeros
        }

        if (! $dryRun) {
            $this->db->table('research_runs')->where('id', $runId)->update([
                'status'         => $status,
                'source_summary' => json_encode($summary),
                'completed_at'   => gmdate('Y-m-d H:i:s'),
            ]);
        }

        return $status;
    }

    /** JobWorker handler wiring — call once when booting the worker. */
    public function registerHandler(JobWorker $worker): void
    {
        $runner = $this;
        $worker->register(self::JOB_TYPE, static function (array $payload, array $job) use ($runner): void {
            $runId  = (int) ($payload['run_id'] ?? 0);
            $dryRun = (bool) ($payload['dry_run'] ?? false);
            if ($runId <= 0) {
                throw new \RuntimeException('missing run_id');
            }
            $runner->execute($runId, $dryRun);
        });
    }
}
