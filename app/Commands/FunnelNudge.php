<?php

namespace App\Commands;

use App\Models\DraftModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Abandoned-funnel nudges + draft expiry.
 *
 *   php spark funnel:nudge
 *
 * Schedule via cron: * /15 * * * * php /path/spark funnel:nudge
 *   - expires drafts past expires_at
 *   - emails saved-but-unpaid drafts at ~1h, ~24h and ~72h
 */
class FunnelNudge extends BaseCommand
{
    protected $group       = 'Funnel';
    protected $name        = 'funnel:nudge';
    protected $description = 'Expire stale drafts and email abandoned-checkout reminders (1h/24h/72h).';

    /** windows: event → [older_than, newer_than] — prevents repeat sends */
    private const WINDOWS = [
        'nudge_1h'  => ['-1 hour',   '-30 minutes'],
        'nudge_24h' => ['-24 hours', '-23 hours'],
        'nudge_72h' => ['-72 hours', '-71 hours'],
    ];

    public function run(array $params)
    {
        $drafts = new DraftModel();
        $db     = \Config\Database::connect();

        $expired = $drafts->expireStale();
        CLI::write("Expired drafts: {$expired}");

        foreach (self::WINDOWS as $event => [$older, $newer]) {
            $candidates = $drafts->nudgeCandidates(
                date('Y-m-d H:i:s', strtotime($older)),
                date('Y-m-d H:i:s', strtotime($newer))
            );

            $sent = 0;
            foreach ($candidates as $d) {
                // Skip if this nudge already went out for this draft.
                $already = $db->table('funnel_events')
                    ->where('draft_id', $d['id'])->where('event', $event)
                    ->countAllResults();
                if ($already) {
                    continue;
                }

                // Honor opt-outs — the lead record carries unsubscribed_at,
                // and the central suppression list covers every withdrawal
                // path (unsubscribe link, privacy preferences, staff block)
                // even when the lead row is missing or stale.
                $lead = $d['lead_id']
                    ? $db->table('leads')->select('unsubscribed_at')->where('id', $d['lead_id'])->get()->getRowArray()
                    : null;
                if ($lead && $lead['unsubscribed_at']) {
                    continue;
                }
                try {
                    if ((new \App\Compliance\Services\Suppressions())->isSuppressed((string) $d['email'], 'email')) {
                        continue;
                    }
                } catch (\Throwable) {
                    // Nudges are marketing-adjacent reminders with an
                    // unsubscribe link — fail closed when the suppression
                    // check itself is broken.
                    continue;
                }

                // Only record the nudge when the send actually succeeded —
                // a failed send must not suppress the next window's retry.
                if (! $this->sendNudge($d, $event)) {
                    continue;
                }
                $db->table('funnel_events')->insert([
                    'draft_id'   => $d['id'],
                    'lead_id'    => $d['lead_id'],
                    'event'      => $event,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $sent++;
            }
            CLI::write("{$event}: sent {$sent}");
        }
    }

    private function sendNudge(array $draft, string $event): bool
    {
        $content = json_decode($draft['content'] ?: '{}', true) ?: [];
        $biz     = $content['branding']['business_name'] ?? $content['meta']['business_name'] ?? 'your website';
        $link    = rtrim(env('app.baseURL'), '/') . '/create/' . $draft['code'] . '?src=nudge';
        $unsub   = (new \App\Services\UnsubscribeToken())->link((string) $draft['email']);

        $subject = match ($event) {
            'nudge_1h'  => "Your {$biz} website is waiting",
            'nudge_24h' => "Finish {$biz} — your draft is still saved",
            default     => "Last reminder: your {$biz} draft expires soon",
        };

        $body = view('funnel/email_nudge', ['biz' => $biz, 'link' => $link, 'event' => $event, 'unsub' => $unsub]);
        $sent = service('email', null, false)
            // RFC 8058 one-click unsubscribe — powers the native
            // Unsubscribe button in Gmail/Yahoo; required for bulk senders.
            ->setHeader('List-Unsubscribe', '<' . $unsub . '>')
            ->setHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click')
            ->setTo($draft['email'])
            ->setSubject($subject)
            ->setMessage($body)
            ->setMailType('html')
            ->send();
        if (! $sent) {
            CLI::error('Nudge send failed for draft ' . $draft['id'] . ' :: ' . service('email')->printDebugger(['headers']));
        }
        return (bool) $sent;
    }
}
