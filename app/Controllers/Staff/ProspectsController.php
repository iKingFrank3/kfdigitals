<?php

namespace App\Controllers\Staff;

use App\Models\DraftModel;
use App\Templates\Manifest;

/**
 * /staff/prospects — turn a CRM lead into a funnel draft or checkout
 * link. Staff minting only creates the site_drafts row; the public
 * /create/{code} and /checkout/{code} flows serve it unchanged.
 *
 * Prices are never taken from the request — checkout renders catalog
 * prices from template_prices/hosting_plans, so there is no
 * discounting surface to abuse.
 */
class ProspectsController extends StaffBase
{
    /**
     * POST {lead_id, template_id} — mint a site_drafts row for a lead.
     * Returns the builder + preview links to share with the prospect.
     */
    public function preview()
    {
        $lead = $this->leadFor();
        if (! is_array($lead)) {
            return $lead; // error response
        }
        $tplId = (int) $this->request->getPost('template_id');
        $tpl   = $this->db->table('templates')->where('id', $tplId)->where('is_active', 1)->get()->getRowArray();
        if (! $tpl) {
            return $this->bad('Template not found', 404);
        }

        $preset = Manifest::exists((string) $tpl['slug'])
            ? Manifest::preset((string) $tpl['slug'])
            : [];

        $drafts = new DraftModel();
        $draft  = $drafts->createDraft((int) $tpl['id'], [
            'utm_source'   => 'staff',
            'utm_medium'   => 'va_preview',
            'utm_campaign' => 'staff-' . (int) $this->staff['id'],
        ], $preset);

        $patch = [
            'lead_id'    => (int) $lead['id'],
            // Staff-minted previews are sales assets, not half-finished
            // buyer drafts — a link sent Monday must not die Tuesday.
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
        ];
        if ($this->db->fieldExists('created_by_staff_id', 'site_drafts')) {
            $patch['created_by_staff_id'] = (int) $this->staff['id'];
        }
        if (! empty($lead['email'])) {
            $patch['email'] = $lead['email'];
        }
        $drafts->update($draft['id'], $patch);

        $this->logInteraction((int) $lead['id'], 'note',
            'Preview created (' . ($tpl['name'] ?? 'template') . ')');
        $this->db->table('leads')->where('id', (int) $lead['id'])->update([
            'lead_status'       => 'preview_sent',
            'last_contact_date' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('prospect.preview', 'lead', (int) $lead['id'], [
            'draft_id' => (int) $draft['id'], 'template' => $tpl['slug'] ?? '',
        ]);

        $base = rtrim((string) env('app.baseURL'), '/');
        $biz  = trim((string) ($lead['business_name'] ?? $lead['name'] ?? ''));
        return $this->ok([
            'draft_id'    => (int) $draft['id'],
            'create_url'  => $base . '/create/' . $draft['code'],
            'preview_url' => $base . '/create/' . $draft['code'] . '/preview',
            'copy_text'   => 'Hi! I put together a website preview for '
                . ($biz !== '' ? $biz : 'your business')
                . ' — you can view it here: ' . $base . '/create/' . $draft['code'] . '/preview'
                . ' . If you\'d like to move forward, I can help you get it published.',
            'message'     => 'Preview link created',
        ]);
    }

    /**
     * POST {lead_id|draft_id} — hand back the checkout link for a live
     * draft. No price input exists in the request surface at all.
     */
    public function checkoutLink()
    {
        $draftId = (int) $this->request->getPost('draft_id');
        $leadId  = (int) $this->request->getPost('lead_id');

        $drafts = new DraftModel();
        if ($draftId > 0) {
            $draft = $drafts->find($draftId);
        } elseif ($leadId > 0) {
            $draft = $this->db->table('site_drafts')
                ->where('lead_id', $leadId)
                ->whereNotIn('status', ['paid', 'expired', 'abandoned'])
                ->orderBy('id', 'DESC')->get(1)->getRowArray();
        } else {
            return $this->bad('lead_id or draft_id required', 422);
        }
        if (! $draft) {
            return $this->bad('No live draft found — create a preview first', 404);
        }
        if (! $drafts->isLive($draft)) {
            return $this->bad('Draft is expired or already paid', 410);
        }

        // Ownership: the lead attached to the draft (or the requested
        // lead when the draft predates the linkage) must be claimable.
        $leadId = (int) ($draft['lead_id'] ?? 0) ?: $leadId;
        if ($leadId > 0) {
            $lead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray();
            if ($lead && ! $this->leadOwned($lead)) {
                return $this->bad('Lead is owned by another VA', 403);
            }
        }

        if ($leadId > 0) {
            $this->logInteraction($leadId, 'note', 'Checkout link sent');
            $this->db->table('leads')->where('id', $leadId)->update([
                'lead_status'       => 'checkout_sent',
                'last_contact_date' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->db->table('site_drafts')->where('id', (int) $draft['id'])
            ->update(['status' => 'checkout']);
        $this->audit('prospect.checkout_link', 'draft', (int) $draft['id'], ['lead_id' => $leadId]);

        $base = rtrim((string) env('app.baseURL'), '/');
        return $this->ok([
            'checkout_url' => $base . '/checkout/' . $draft['code'],
            'message'      => 'Checkout link ready',
        ]);
    }

    /**
     * POST {draft_id|lead_id} — issue (or rotate) the client-portal
     * access code + 6-digit passcode for a live draft. Extends the
     * draft TTL so sent sites don't expire in 24h. The plaintext
     * passcode is returned ONCE — only the hash is stored.
     */
    public function access()
    {
        $draft = $this->liveDraft();
        if (! is_array($draft)) {
            return $draft; // error response
        }

        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O/1/I/L
        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'KF' . $suffix;
        } while ($this->db->table('site_drafts')->where('access_code', $code)->countAllResults() > 0);
        $pass = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->db->table('site_drafts')->where('id', (int) $draft['id'])->update([
            'access_code'      => $code,
            'access_pass_hash' => password_hash($pass, PASSWORD_DEFAULT),
            'access_sent_at'   => date('Y-m-d H:i:s'),
            'expires_at'       => date('Y-m-d H:i:s', strtotime('+60 days')),
        ]);

        if (! empty($draft['lead_id'])) {
            $this->logInteraction((int) $draft['lead_id'], 'note', 'Client access issued (' . $code . ')');
        }
        $this->audit('prospect.access', 'draft', (int) $draft['id'], ['code' => $code]);

        $base = rtrim((string) env('app.baseURL'), '/');
        return $this->ok([
            'portal_url'  => $base . '/my-site',
            'access_code' => $code,
            'passcode'    => $pass,
            'copy_text'   => "Your website is ready to review! Go to {$base}/my-site and sign in — Access code: {$code} · Passcode: {$pass}. You'll see your site, can tweak the content, pick your plan and go live.",
            'message'     => 'Client access issued — copy it now, the passcode won\'t be shown again',
        ]);
    }

    /**
     * draft_id-or-lead_id → live draft row, with lead ownership gating.
     * Shared by access().
     */
    private function liveDraft()
    {
        $draftId = (int) $this->request->getPost('draft_id');
        $leadId  = (int) $this->request->getPost('lead_id');
        if ($draftId > 0) {
            $draft = $this->db->table('site_drafts')->where('id', $draftId)->get()->getRowArray();
        } elseif ($leadId > 0) {
            $draft = $this->db->table('site_drafts')
                ->where('lead_id', $leadId)
                ->whereNotIn('status', ['paid', 'expired', 'abandoned'])
                ->orderBy('id', 'DESC')->get(1)->getRowArray();
        } else {
            return $this->bad('lead_id or draft_id required', 422);
        }
        if (! $draft) {
            return $this->bad('No live draft found', 404);
        }
        $drafts = new DraftModel();
        if (! $drafts->isLive($draft)) {
            return $this->bad('Draft is expired or already paid', 410);
        }
        $leadId = (int) ($draft['lead_id'] ?? 0) ?: $leadId;
        if ($leadId > 0) {
            $lead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray();
            if ($lead && ! $this->leadOwned($lead)) {
                return $this->bad('Lead is owned by another VA', 403);
            }
        }
        return $draft;
    }

    // ------------------------------------------------------------ helpers --

    /**
     * Lead lookup + ownership gate shared by both endpoints. Returns
     * the lead row or an error response.
     */
    private function leadFor()
    {
        $leadId = (int) $this->request->getPost('lead_id');
        $lead   = $leadId > 0
            ? $this->db->table('leads')->where('id', $leadId)->get()->getRowArray()
            : null;
        if (! $lead) {
            return $this->bad('Lead not found', 404);
        }
        if (! $this->leadOwned($lead)) {
            return $this->bad('Lead is owned by another VA', 403);
        }
        return $lead;
    }

    /** Append a lead_interactions row (best effort — table may lag). */
    private function logInteraction(int $leadId, string $kind, string $body): void
    {
        if (! $this->db->tableExists('lead_interactions')) {
            return;
        }
        try {
            $this->db->table('lead_interactions')->insert([
                'lead_id'    => $leadId,
                'va_id'      => (int) ($this->staff['id'] ?? 0),
                'kind'       => mb_substr($kind, 0, 16),
                'body'       => $body,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'lead_interactions insert failed :: ' . $e->getMessage());
        }
    }
}
