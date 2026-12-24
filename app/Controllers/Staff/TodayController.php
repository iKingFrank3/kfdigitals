<?php

namespace App\Controllers\Staff;

use App\Academy\Targets;
use App\Services\AcademyService;
use App\Services\VaMetricsService;

/**
 * /staff/today — the VA's daily-duties hub: schedule, cadence, opening /
 * closing checklists, live queues, and the §36 daily report.
 */
class TodayController extends StaffBase
{
    private VaMetricsService $metrics;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->metrics = new VaMetricsService($this->db);
    }

    /** GET /staff/today */
    public function index()
    {
        $me    = (int) $this->staff['id'];
        $today = date('Y-m-d');

        // 30-day week counter from sign-off (or onboarding start) date.
        $ob       = (new AcademyService($this->db))->row($me);
        $anchor   = substr((string) ($ob['signed_off_at'] ?? $ob['started_at'] ?? ''), 0, 10)
            ?: $today;
        $dayIndex = max(0, (int) floor((strtotime($today) - strtotime($anchor)) / 86400));
        $weekNo   = min(4, (int) floor($dayIndex / 7) + 1);

        // Current schedule block = minutes since opening checklist saved.
        $opening  = $this->metrics->checklistRun($me, $today, 'opening');
        $closing  = $this->metrics->checklistRun($me, $today, 'closing');
        $elapsed  = $opening
            ? max(0, (int) floor((time() - strtotime((string) $opening['updated_at'])) / 60))
            : null;

        $report   = $this->metrics->reportFor($me, $today);
        $prefill  = $this->metrics->dailyPrefill($me, $today);

        return $this->response->setBody($this->staffView('today', [
            'schedule'    => Targets::schedule(),
            'cadence'     => Targets::weeklyCadence()[(int) date('N')] ?? 'Weekend — review the week and prep Monday.',
            'weekNo'      => $weekNo,
            'weekFocus'   => Targets::thirtyDayWeeks()[$weekNo - 1] ?? '',
            'opening'     => $opening,
            'closing'     => $closing,
            'openingItems'=> Targets::openingChecklist(),
            'closingItems'=> Targets::closingChecklist(),
            'elapsed'     => $elapsed,
            'queues'      => $this->metrics->queues($me),
            'report'      => $report,
            'reportFields'=> Targets::reportFields(),
            'prefill'     => $prefill,
            'today'       => $today,
        ], 'today', 'Today | KF Staff'));
    }

    /** POST {kind, items[], top3[]} — save an opening/closing checklist run. */
    public function checklist()
    {
        $kind = (string) $this->request->getPost('kind');
        if (! in_array($kind, ['opening', 'closing'], true)) {
            return $this->bad('Invalid checklist kind', 422);
        }
        $items = array_map('intval', (array) $this->request->getPost('items'));
        $max   = count($kind === 'opening' ? Targets::openingChecklist() : Targets::closingChecklist());
        $items = array_values(array_filter($items, static fn ($i) => $i >= 0 && $i < $max));
        $top3  = array_map(static fn ($s) => mb_substr(trim((string) $s), 0, 200),
            (array) $this->request->getPost('top3'));

        $this->metrics->saveChecklist((int) $this->staff['id'], date('Y-m-d'), $kind, $items, array_slice($top3, 0, 3));
        $this->audit('va.checklist', 'user', (int) $this->staff['id'], ['kind' => $kind, 'items' => count($items)]);
        return $this->ok(['message' => ucfirst($kind) . ' checklist saved']);
    }

    /** POST — submit/update today's daily report (§36). */
    public function report()
    {
        $metrics = [];
        foreach (Targets::reportFields() as $f) {
            $v = $this->request->getPost('m_' . $f['key']);
            if ($f['source'] === 'manual_text') {
                $metrics[$f['key']] = mb_substr(trim((string) $v), 0, 200);
            } else {
                $metrics[$f['key']] = is_numeric($v) ? (float) $v : 0;
            }
        }
        $hours = $this->request->getPost('hours');
        $this->metrics->saveReport((int) $this->staff['id'], date('Y-m-d'), [
            'hours'    => is_numeric($hours) ? (float) $hours : null,
            'metrics'  => $metrics,
            'blockers' => (string) $this->request->getPost('blockers'),
            'learning' => (string) $this->request->getPost('learning'),
            'tomorrow' => (array) $this->request->getPost('tomorrow'),
        ]);
        $this->audit('va.daily_report', 'user', (int) $this->staff['id']);
        return $this->ok(['message' => 'Daily report submitted']);
    }
}
