<?php

namespace App\Controllers\Staff;

use App\Academy\Modules;
use App\Academy\Targets;
use App\Services\AcademyService;
use App\Services\VaMetricsService;

/**
 * /staff/academy — the VA learning journey (hard-gated until admin
 * sign-off) plus the admin oversight view.
 *
 * Course content lives in app/Academy/*.php — versioned, deploy-gated.
 * Every attempt is stored; the JSON response includes per-question
 * correctness so retries are cheap and reviewable.
 */
class AcademyController extends StaffBase
{
    private AcademyService $academy;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->academy = new AcademyService($this->db);
    }

    // ------------------------------------------------------------ VA side --

    /** GET /staff/academy — course index with progress. */
    public function index()
    {
        $me = (int) $this->staff['id'];
        if (! $this->isAdmin()) {
            $this->academy->touchStarted($me);
        }
        return $this->response->setBody($this->staffView('academy/index', [
            'modules' => Modules::all(),
            'progress' => $this->isAdmin() ? null : $this->academy->progress($me),
            'ob'       => $this->isAdmin() ? null : $this->academy->row($me),
            'isAdmin'  => $this->isAdmin(),
        ], 'academy', 'Academy | KF Staff'));
    }

    /** GET /staff/academy/{key} — one module: lessons + quiz. */
    public function module(string $key)
    {
        $module = Modules::find($key);
        if (! $module) {
            return redirect()->to('/staff/academy');
        }
        $me = (int) $this->staff['id'];
        return $this->response->setBody($this->staffView('academy/module', [
            'module'   => $module,
            'progress' => $this->isAdmin() ? null : $this->academy->progress($me),
            'md'       => fn (string $t): string => AcademyService::md($t),
            'isAdmin'  => $this->isAdmin(),
        ], 'academy', $module['title'] . ' | Academy'));
    }

    /** POST {lesson} — mark a lesson complete (read/ack/tour/open/tool). */
    public function complete()
    {
        if ($this->isAdmin()) {
            return $this->ok(['message' => 'Admins don\'t track progress']);
        }
        $key = (string) $this->request->getPost('lesson');
        $ok  = $this->academy->completeLesson((int) $this->staff['id'], $key);
        if (! $ok) {
            return $this->bad('Unknown lesson', 422);
        }
        $this->audit('academy.lesson', 'user', (int) $this->staff['id'], ['lesson' => $key]);
        return $this->ok([
            'message'  => 'Lesson complete',
            'progress' => $this->academy->progress((int) $this->staff['id']),
            'status'   => $this->academy->status((int) $this->staff['id']),
        ]);
    }

    /** POST {module, answers[i]} — grade a quiz attempt (unlimited). */
    public function quiz()
    {
        if ($this->isAdmin()) {
            return $this->ok(['message' => 'Admins don\'t take quizzes']);
        }
        $key     = (string) $this->request->getPost('module');
        $answers = (array) $this->request->getPost('answers');
        $result  = $this->academy->gradeQuiz((int) $this->staff['id'], $key, $answers);
        if ($result === null) {
            return $this->bad('Unknown module', 422);
        }
        $this->audit('academy.quiz', 'user', (int) $this->staff['id'],
            ['module' => $key, 'score' => $result['score'], 'passed' => $result['passed']]);
        return $this->ok($result + [
            'message' => $result['passed']
                ? 'Passed — ' . $result['score'] . '%'
                : 'Score ' . $result['score'] . '% — need ' . Modules::PASS_SCORE . '% to pass. Try again.',
            'status' => $this->academy->status((int) $this->staff['id']),
        ]);
    }

    /** GET /staff/academy/manifest — course structure for tooling (no answers). */
    public function manifest()
    {
        $modules = [];
        foreach (Modules::all() as $m) {
            $modules[] = [
                'key'     => $m['key'],
                'title'   => $m['title'],
                'lessons' => array_map(static fn ($l) => [
                    'key' => $l['key'], 'title' => $l['title'], 'type' => $l['type'] ?? 'read',
                    'tour_url' => $l['tour_url'] ?? null, 'open_url' => $l['open_url'] ?? null,
                ], $m['lessons']),
                'quiz_count' => count($m['quiz']),
                'pass_score' => Modules::PASS_SCORE,
            ];
        }
        return $this->response->setJSON(['success' => true, 'modules' => $modules]);
    }

    // --------------------------------------------------------- admin side --

    /** GET /staff/academy/admin — per-VA detail + founder checklist. */
    public function admin()
    {
        $vaId   = (int) $this->request->getGet('va');
        $detail = null;
        if ($vaId > 0) {
            $detail = [
                'progress' => $this->academy->progress($vaId),
                'attempts' => $this->academy->attemptsFor($vaId),
                'ob'       => $this->academy->row($vaId),
            ];
        }

        // Founder checklist state — one shared row (user_id 0, pinned date).
        $founderDone = [];
        if ($this->db->tableExists('va_checklist_runs')) {
            $row = $this->db->table('va_checklist_runs')
                ->where('user_id', 0)->where('kind', 'founder')->get()->getRowArray();
            $founderDone = json_decode((string) ($row['items'] ?? '[]'), true) ?: [];
        }

        return $this->response->setBody($this->staffView('academy/admin', [
            'vas'          => $this->academy->adminRows(),
            'vaId'         => $vaId,
            'detail'       => $detail,
            'modules'      => Modules::all(),
            'founderItems' => Targets::founderChecklist(),
            'founderDone'  => $founderDone,
        ], 'academy', 'Academy admin | KF Staff'));
    }

    /** POST {user_id} — sign off: status→complete + grant default caps. */
    public function signoff()
    {
        $vaId = (int) $this->request->getPost('user_id');
        if (! $this->vaExists($vaId)) {
            return $this->bad('Not a VA account', 422);
        }
        $n = $this->academy->signOff($vaId, (int) $this->staff['id']);
        $this->audit('academy.signoff', 'user', $vaId, ['caps' => $n]);
        return $this->ok(['message' => "Signed off — {$n} capabilities granted"]);
    }

    /** POST {user_id} — re-arm the onboarding gate for a VA. */
    public function requireOnboarding()
    {
        $vaId = (int) $this->request->getPost('user_id');
        if (! $this->vaExists($vaId)) {
            return $this->bad('Not a VA account', 422);
        }
        $this->academy->requireOnboarding($vaId);
        $this->audit('academy.require', 'user', $vaId);
        return $this->ok(['message' => 'Onboarding required — VA returns to the Academy']);
    }

    /** POST {user_id} — wipe progress entirely. */
    public function reset()
    {
        $vaId = (int) $this->request->getPost('user_id');
        if (! $this->vaExists($vaId)) {
            return $this->bad('Not a VA account', 422);
        }
        $this->academy->reset($vaId);
        $this->audit('academy.reset', 'user', $vaId);
        return $this->ok(['message' => 'Progress reset']);
    }

    /** POST {items[]} — save the shared founder setup checklist. */
    public function founderChecklist()
    {
        $items = array_map('intval', (array) $this->request->getPost('items'));
        $max   = count(Targets::founderChecklist());
        $items = array_values(array_filter($items, static fn ($i) => $i >= 0 && $i < $max));
        (new VaMetricsService($this->db))->saveChecklist(0, '2000-01-01', 'founder', $items);
        $this->audit('academy.founder_checklist', 'user', 0, ['items' => count($items)]);
        return $this->ok(['message' => 'Founder checklist saved']);
    }

    private function vaExists(int $vaId): bool
    {
        return $vaId > 0 && $this->db->table('users')
            ->where('id', $vaId)->where('role', 'va')->countAllResults() > 0;
    }
}
