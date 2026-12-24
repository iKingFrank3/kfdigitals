<?php

namespace App\Services;

use App\Academy\Modules;

/**
 * VA Academy state machine.
 *
 *   va_onboarding.status:  not_started → in_progress → awaiting_signoff → complete
 *
 * A VA enters 'complete' only via admin sign-off (which also grants the
 * default capability set). 'requireOnboarding' re-arms the gate for an
 * existing VA; 'reset' wipes progress entirely.
 *
 * Every method tolerates missing tables (pre-migration environment) so
 * the staff portal never hard-fails on a partially-deployed schema.
 */
class AcademyService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: \Config\Database::connect();
    }

    // ------------------------------------------------------------ gate ----

    /**
     * Whether the onboarding tables exist at all. False → no gating
     * (pre-migration environment must keep working).
     */
    public function schemaReady(): bool
    {
        return $this->db->tableExists('va_onboarding');
    }

    /**
     * Onboarding status for a user. A missing row means 'not_started'
     * (gated); a missing table means null → caller treats as ungated.
     */
    public function status(int $userId): ?string
    {
        if (! $this->schemaReady()) {
            return null;
        }
        $row = $this->row($userId);
        return $row['status'] ?? 'not_started';
    }

    /**
     * The gate predicate: true when a VA must stay in training mode.
     * Admins never reach this — StaffAuth checks role first.
     */
    public function isGated(int $userId): bool
    {
        $status = $this->status($userId);
        return $status !== null && $status !== 'complete';
    }

    /** The raw va_onboarding row (created lazily). */
    public function row(int $userId): ?array
    {
        if (! $this->schemaReady()) {
            return null;
        }
        $row = $this->db->table('va_onboarding')->where('user_id', $userId)->get()->getRowArray();
        if (! $row) {
            $this->db->table('va_onboarding')->ignore(true)->insert([
                'user_id' => $userId,
                'status'  => 'not_started',
            ]);
            $row = $this->db->table('va_onboarding')->where('user_id', $userId)->get()->getRowArray();
        }
        return $row ?: null;
    }

    /** First academy hit flips not_started → in_progress. */
    public function touchStarted(int $userId): void
    {
        $row = $this->row($userId);
        if ($row && $row['status'] === 'not_started') {
            $this->db->table('va_onboarding')->where('user_id', $userId)->update([
                'status'     => 'in_progress',
                'started_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    // -------------------------------------------------------- progress ----

    /**
     * Completion state for one VA:
     * [ lesson_key => true ] plus per-module {lessons_done, lessons_total,
     * quiz_passed, best_score, complete} and overall percent.
     */
    public function progress(int $userId): array
    {
        $done    = $this->doneLessons($userId);
        $passed  = $this->passedModules($userId);
        $best    = $this->bestScores($userId);
        $modules = [];
        $totalLessons = $doneLessons = 0;

        foreach (Modules::all() as $m) {
            $lt = count($m['lessons']);
            $ld = 0;
            foreach ($m['lessons'] as $l) {
                if (isset($done[$l['key']])) {
                    $ld++;
                }
            }
            $totalLessons += $lt;
            $doneLessons  += $ld;
            $modules[$m['key']] = [
                'lessons_done'  => $ld,
                'lessons_total' => $lt,
                'quiz_passed'   => isset($passed[$m['key']]),
                'best_score'    => $best[$m['key']] ?? null,
                'complete'      => $ld === $lt && isset($passed[$m['key']]),
            ];
        }

        $moduleCount = count($modules);
        $complete    = 0;
        foreach ($modules as $s) {
            if ($s['complete']) {
                $complete++;
            }
        }

        return [
            'lessons'        => $done,
            'modules'        => $modules,
            'percent'        => $moduleCount > 0 ? (int) round(($complete / $moduleCount) * 100) : 0,
            'lesson_percent' => $totalLessons > 0 ? (int) round(($doneLessons / $totalLessons) * 100) : 0,
            'all_complete'   => $complete === $moduleCount,
        ];
    }

    /** lesson_key => completed_at for rows actually in the course. */
    public function doneLessons(int $userId): array
    {
        if (! $this->db->tableExists('va_lesson_progress')) {
            return [];
        }
        $out = [];
        foreach ($this->db->table('va_lesson_progress')
            ->select('lesson_key, completed_at')->where('user_id', $userId)
            ->get()->getResultArray() as $r) {
            $out[$r['lesson_key']] = $r['completed_at'];
        }
        return $out;
    }

    /** module_key => true for modules with at least one passing attempt. */
    public function passedModules(int $userId): array
    {
        if (! $this->db->tableExists('va_quiz_attempts')) {
            return [];
        }
        $out = [];
        foreach ($this->db->table('va_quiz_attempts')
            ->select('module_key')->where('user_id', $userId)->where('passed', 1)
            ->groupBy('module_key')->get()->getResultArray() as $r) {
            $out[$r['module_key']] = true;
        }
        return $out;
    }

    /** module_key => best score seen. */
    public function bestScores(int $userId): array
    {
        if (! $this->db->tableExists('va_quiz_attempts')) {
            return [];
        }
        $out = [];
        foreach ($this->db->table('va_quiz_attempts')
            ->select('module_key, MAX(score) best')->where('user_id', $userId)
            ->groupBy('module_key')->get()->getResultArray() as $r) {
            $out[$r['module_key']] = (int) $r['best'];
        }
        return $out;
    }

    /**
     * Mark a lesson complete (idempotent). Returns false for unknown keys.
     * After each write the overall status is re-evaluated.
     */
    public function completeLesson(int $userId, string $lessonKey): bool
    {
        if (Modules::lessonByKey($lessonKey) === null || ! $this->db->tableExists('va_lesson_progress')) {
            return false;
        }
        $this->db->table('va_lesson_progress')->ignore(true)->insert([
            'user_id'      => $userId,
            'lesson_key'   => $lessonKey,
            'completed_at' => date('Y-m-d H:i:s'),
        ]);
        $this->evaluate($userId);
        return true;
    }

    // ------------------------------------------------------------ quiz ----

    /**
     * Grade a quiz submission. $answers = [q_index => option_index].
     * Stores EVERY attempt (unlimited retries) and returns per-question
     * correctness so the UI can show what was missed.
     *
     * @return array{score:int,passed:bool,total:int,correct:int,correctness:bool[]}
     */
    public function gradeQuiz(int $userId, string $moduleKey, array $answers): ?array
    {
        $module = Modules::find($moduleKey);
        if (! $module || empty($module['quiz'])) {
            return null;
        }
        $total = count($module['quiz']);
        $right = 0;
        $correctness = [];
        foreach ($module['quiz'] as $i => $q) {
            $ok = isset($answers[$i]) && (int) $answers[$i] === (int) $q['correct'];
            $correctness[$i] = $ok;
            if ($ok) {
                $right++;
            }
        }
        $score  = (int) round(($right / $total) * 100);
        $passed = $score >= Modules::PASS_SCORE;

        if ($this->db->tableExists('va_quiz_attempts')) {
            $this->db->table('va_quiz_attempts')->insert([
                'user_id'    => $userId,
                'module_key' => $moduleKey,
                'score'      => $score,
                'passed'     => $passed ? 1 : 0,
                'answers'    => json_encode($answers),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        if ($passed) {
            $this->evaluate($userId);
        }

        return [
            'score'       => $score,
            'passed'      => $passed,
            'total'       => $total,
            'correct'     => $right,
            'correctness' => $correctness,
        ];
    }

    /**
     * Re-check whether every module is now complete; on transition set
     * status=awaiting_signoff + submitted_at (once).
     */
    public function evaluate(int $userId): void
    {
        if (! $this->schemaReady()) {
            return;
        }
        $row = $this->row($userId);
        if (! $row || in_array($row['status'], ['awaiting_signoff', 'complete'], true)) {
            return;
        }
        if ($this->progress($userId)['all_complete']) {
            $this->db->table('va_onboarding')->where('user_id', $userId)->update([
                'status'       => 'awaiting_signoff',
                'submitted_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    // ---------------------------------------------------------- admin ----

    /**
     * Admin sign-off: status → complete, stamps, grants the default VA
     * capability set (idempotent). Returns granted capability count.
     */
    public function signOff(int $userId, int $adminId): int
    {
        if (! $this->schemaReady()) {
            return 0;
        }
        $this->row($userId);
        $this->db->table('va_onboarding')->where('user_id', $userId)->update([
            'status'        => 'complete',
            'submitted_at'  => $this->db->table('va_onboarding')->select('submitted_at')
                ->where('user_id', $userId)->get()->getRow('submitted_at') ?: date('Y-m-d H:i:s'),
            'signed_off_by' => $adminId,
            'signed_off_at' => date('Y-m-d H:i:s'),
        ]);

        $granted = 0;
        if ($this->db->tableExists('staff_capabilities')) {
            foreach (\App\Config\StaffCapabilities::defaultVaSet() as $cap) {
                $this->db->table('staff_capabilities')->ignore(true)->insert([
                    'user_id'    => $userId,
                    'capability' => $cap,
                    'granted_by' => $adminId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $granted++;
            }
        }
        return $granted;
    }

    /**
     * 'Require onboarding' — re-arm the gate for an existing VA without
     * wiping their progress (status back to in_progress).
     */
    public function requireOnboarding(int $userId): void
    {
        if (! $this->schemaReady()) {
            return;
        }
        $this->row($userId);
        $this->db->table('va_onboarding')->where('user_id', $userId)->update([
            'status'        => 'in_progress',
            'started_at'    => date('Y-m-d H:i:s'),
            'signed_off_by' => null,
            'signed_off_at' => null,
        ]);
    }

    /** 'Reset' — wipe lessons, attempts and status back to not_started. */
    public function reset(int $userId): void
    {
        foreach (['va_lesson_progress', 'va_quiz_attempts'] as $t) {
            if ($this->db->tableExists($t)) {
                $this->db->table($t)->where('user_id', $userId)->delete();
            }
        }
        if ($this->schemaReady()) {
            $this->row($userId);
            $this->db->table('va_onboarding')->where('user_id', $userId)->update([
                'status'        => 'not_started',
                'started_at'    => null,
                'submitted_at'  => null,
                'signed_off_by' => null,
                'signed_off_at' => null,
            ]);
        }
    }

    /**
     * Admin overview: every VA with status + progress + last quiz scores.
     */
    public function adminRows(): array
    {
        $vas = $this->db->table('users')
            ->select('id, username, email, first_name, last_name, is_active')
            ->where('role', 'va')->orderBy('id')->get()->getResultArray();
        $out = [];
        foreach ($vas as $va) {
            $uid       = (int) $va['id'];
            $out[$uid] = $va + [
                'onboarding' => $this->row($uid) ?: ['status' => 'not_started'],
                'progress'   => $this->progress($uid),
            ];
        }
        return $out;
    }

    /** Full quiz-attempt history (answers included) for one VA. */
    public function attemptsFor(int $userId): array
    {
        if (! $this->db->tableExists('va_quiz_attempts')) {
            return [];
        }
        return $this->db->table('va_quiz_attempts')
            ->where('user_id', $userId)->orderBy('id', 'DESC')->limit(200)
            ->get()->getResultArray();
    }

    // ------------------------------------------------------------ misc ----

    /**
     * Minimal markdown-ish renderer for lesson bodies: headings are
     * already stripped — handles **bold**, *italic*, `code`, tables,
     * lists and paragraphs. Content is trusted (lives in code).
     */
    public static function md(string $text): string
    {
        $inline = static function (string $s): string {
            $s = esc($s);
            $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
            $s = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $s);
            $s = preg_replace('/`(.+?)`/', '<code class="text-brand-300">$1</code>', $s);
            return $s;
        };

        $html   = '';
        $lines  = explode("\n", trim($text));
        $inList = false;
        $inTable = false;
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '') {
                if ($inList)  { $html .= '</ul>';  $inList = false; }
                if ($inTable) { $html .= '</tbody></table>'; $inTable = false; }
                continue;
            }
            // Table row
            if (str_starts_with($t, '|') && str_ends_with($t, '|')) {
                $cells = array_map('trim', explode('|', trim($t, '|')));
                if (preg_match('/^:?-{2,}:?$/', $cells[0] ?? '')) {
                    continue; // separator row
                }
                if (! $inTable) {
                    $html .= '<table class="std my-3"><tbody>';
                    $inTable = true;
                    $tag = 'th';
                } else {
                    $tag = 'td';
                }
                $html .= '<tr>';
                foreach ($cells as $c) {
                    $html .= '<' . $tag . '>' . $inline($c) . '</' . $tag . '>';
                }
                $html .= '</tr>';
                continue;
            }
            if ($inTable) { $html .= '</tbody></table>'; $inTable = false; }
            // List item (- or 1.)
            if (preg_match('/^([-*]|\d+\.)\s+(.*)$/', $t, $m)) {
                if (! $inList) { $html .= '<ul class="list-disc pl-5 my-2 space-y-1 text-gray-300">'; $inList = true; }
                $html .= '<li>' . $inline($m[2]) . '</li>';
                continue;
            }
            if ($inList) { $html .= '</ul>'; $inList = false; }
            $html .= '<p class="my-2 text-gray-300">' . $inline($t) . '</p>';
        }
        if ($inList)  { $html .= '</ul>'; }
        if ($inTable) { $html .= '</tbody></table>'; }
        return $html;
    }
}
