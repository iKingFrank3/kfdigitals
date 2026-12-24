<?php

namespace App\Compliance\Services;

/**
 * Clickwrap acceptance evidence + append-only consent event log.
 *
 * Every acceptance writes:
 *   - one user_legal_acceptances row PER document version accepted
 *     (version id pins the sha256, so evidence is provable forever)
 *   - one consent_events row per purpose-state change
 *
 * What a clickwrap record proves:
 *   who (user/lead email/draft), what (version, consent text), when
 *   (accepted_at), how (method: checkbox), from where (ip, user agent).
 */
class ConsentRecorder
{
    private $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?: \Config\Database::connect();
    }

    /**
     * Record legal-document acceptances for a touchpoint.
     *
     *   $docs       LegalDocuments::requiredCurrentVersions($touchpoint)
     *               or a subset — [slug => ['id','version','sha256']]
     *   $subject    ['user_id'=>?, 'lead_email'=>?, 'draft_id'=>?]
     *   $context    ['ip'=>?, 'user_agent'=>?, 'method'=>'checkbox']
     *   $consentText the exact label text shown next to the checkbox
     *
     * Idempotent per (subject, version): duplicates are skipped, so
     * double-clicks and retries can't double-write.
     */
    public function recordAcceptances(array $docs, array $subject, array $context, string $consentText, string $touchpoint): void
    {
        $now  = date('Y-m-d H:i:s');
        $ua   = mb_substr((string) ($context['user_agent'] ?? ''), 0, 400);
        $ip   = mb_substr((string) ($context['ip'] ?? ''), 0, 45) ?: null;
        $user = isset($subject['user_id']) ? (int) $subject['user_id'] : null;
        $em   = isset($subject['lead_email']) ? strtolower(trim((string) $subject['lead_email'])) : null;
        $draft = isset($subject['draft_id']) ? (int) $subject['draft_id'] : null;

        foreach ($docs as $slug => $v) {
            $vid = (int) ($v['id'] ?? 0);
            if ($vid <= 0) {
                continue;
            }
            // Duplicate check — one acceptance per subject/version.
            $q = $this->db->table('user_legal_acceptances')->where('version_id', $vid);
            if ($user) {
                $q->groupStart()->where('user_id', $user);
                if ($em) {
                    $q->orWhere('lead_email', $em);
                }
                $q->groupEnd();
            } elseif ($em) {
                $q->where('lead_email', $em);
            } else {
                continue; // no subject to bind to — never write orphan rows
            }
            if ($q->countAllResults() > 0) {
                continue;
            }
            $this->db->table('user_legal_acceptances')->insert([
                'user_id'      => $user,
                'lead_email'   => $em,
                'draft_id'     => $draft,
                'version_id'   => $vid,
                'touchpoint'   => mb_substr($touchpoint, 0, 30),
                'method'       => mb_substr((string) ($context['method'] ?? 'checkbox'), 0, 30),
                'consent_text' => $consentText,
                'ip_address'   => $ip,
                'user_agent'   => $ua,
                'accepted_at'  => $now,
            ]);
        }
    }

    /**
     * Append a consent grant/withdrawal event. Append-only — withdrawal
     * never deletes the original grant; the CURRENT state is the newest
     * event for (subject, purpose).
     */
    public function event(string $purpose, bool $granted, array $subject, string $source, ?string $consentText = null, array $context = []): void
    {
        $this->db->table('consent_events')->insert([
            'user_id'       => isset($subject['user_id']) ? (int) $subject['user_id'] : null,
            'subject_email' => isset($subject['email']) ? strtolower(trim((string) $subject['email'])) : null,
            'purpose'       => mb_substr($purpose, 0, 40),
            'granted'       => $granted ? 1 : 0,
            'source'        => mb_substr($source, 0, 40),
            'consent_text'  => $consentText,
            'ip_address'    => mb_substr((string) ($context['ip'] ?? ''), 0, 45) ?: null,
            'user_agent'    => mb_substr((string) ($context['user_agent'] ?? ''), 0, 400) ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Current consent state for (email-or-user, purpose), newest event
     * wins. Returns ['granted'=>bool, 'created_at'=>…] or null when the
     * subject has never made a choice (treat null as "not granted" for
     * optional purposes).
     */
    public function current(string $purpose, ?int $userId = null, ?string $email = null): ?array
    {
        $q = $this->db->table('consent_events')
            ->where('purpose', $purpose)
            ->orderBy('id', 'DESC')->limit(1);
        $q->groupStart();
        if ($userId) {
            $q->where('user_id', $userId);
        }
        if ($email) {
            $q->{ $userId ? 'orWhere' : 'where' }('subject_email', strtolower(trim($email)));
        }
        $q->groupEnd();
        if (! $userId && ! $email) {
            return null;
        }
        $row = $q->get()->getRowArray();
        if (! $row) {
            return null;
        }
        return ['granted' => (bool) $row['granted'], 'created_at' => $row['created_at']];
    }

    /**
     * Upload-rights consent — recorded the first time a subject uploads
     * media. Uploaders affirm (via the inline notice at every upload
     * control) that they own or are licensed for what they upload; the
     * event captures when that representation was first made, with the
     * exact notice text. One row per subject — deduped, since the notice
     * text is constant and repeat uploads restate the same representation.
     */
    public function recordUploadRights(array $subject, string $noticeText, array $context = []): void
    {
        $user  = isset($subject['user_id']) ? (int) $subject['user_id'] : null;
        $email = isset($subject['email']) ? strtolower(trim((string) $subject['email'])) : null;
        if (! $user && ! $email) {
            return;
        }
        if ($this->current('upload_rights', $user, $email) !== null) {
            return; // already on record — append-only log needs one row
        }
        $this->event('upload_rights', true, $subject, 'media_upload', $noticeText, $context);
    }

    /**
     * Link pre-account acceptances: after account creation, stamp user_id
     * onto rows previously captured by lead email so evidence follows
     * the account. Same for draft-bound rows.
     */
    public function linkToUser(int $userId, ?string $email = null, ?int $draftId = null): void
    {
        if ($email) {
            $this->db->table('user_legal_acceptances')
                ->where('lead_email', strtolower(trim($email)))
                ->where('user_id IS NULL', null, false)
                ->update(['user_id' => $userId]);
        }
        if ($draftId) {
            $this->db->table('user_legal_acceptances')
                ->where('draft_id', $draftId)
                ->where('user_id IS NULL', null, false)
                ->update(['user_id' => $userId]);
            $this->db->table('billing_authorizations')
                ->where('draft_id', $draftId)
                ->where('user_id IS NULL', null, false)
                ->update(['user_id' => $userId]);
        }
    }

    /**
     * Evidence export for staff CSV download: all acceptance rows for a
     * subject, joined to document + version metadata.
     */
    public function evidenceFor(?int $userId = null, ?string $email = null): array
    {
        $q = $this->db->table('user_legal_acceptances a')
            ->select('a.id, a.user_id, a.lead_email, a.touchpoint, a.method, a.consent_text, a.ip_address, a.accepted_at, d.slug, d.title, v.version, v.sha256')
            ->join('legal_document_versions v', 'v.id = a.version_id')
            ->join('legal_documents d', 'd.id = v.document_id')
            ->orderBy('a.accepted_at', 'DESC');
        $q->groupStart();
        if ($userId) {
            $q->where('a.user_id', $userId);
        }
        if ($email) {
            $q->{ $userId ? 'orWhere' : 'where' }('a.lead_email', strtolower(trim($email)));
        }
        $q->groupEnd();
        if (! $userId && ! $email) {
            return [];
        }
        return $q->get()->getResultArray();
    }
}
