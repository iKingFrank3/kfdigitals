<?php

namespace App\Controllers\Account;

/**
 * /account/domains — request a {label}.kfdigitals.com subdomain
 * (business+) or a custom domain (pro). Requests are queued in
 * domain_requests and drained by `spark domains:process`.
 */
class DomainsController extends AccountBase
{
    /** GET /account/domains */
    public function index()
    {
        if (! $this->site) {
            return $this->response->setBody($this->noSiteView('domains', 'Domains | KF Digitals'));
        }
        return $this->response->setBody($this->accountView('domains', [
            'domain'   => (string) ($this->site['domain'] ?? ''),
            'requests' => $this->requests(),
            'plan'     => (string) ($this->features['plan'] ?? 'starter'),
            'username' => (string) ($this->user['username'] ?? ''),
        ], 'domains', 'Domains | KF Digitals'));
    }

    /** POST /account/domains/subdomain — {label} */
    public function subdomain()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        $plan = (string) ($this->features['plan'] ?? 'starter');
        if (! in_array($plan, ['business', 'pro'], true)) {
            return $this->bad('A subdomain address is included in the Business plan and above', 403);
        }

        $label = strtolower((string) $this->request->getPost('label'));
        $label = preg_replace('/[^a-z0-9-]/', '', $label) ?? '';
        if ($label === '' || strlen($label) > 40) {
            return $this->bad('Enter a valid label (letters, numbers, dashes)', 422);
        }
        $host = "{$label}.kfdigitals.com";

        if ($this->hostTaken($host)) {
            return $this->bad('That address is already taken — try another', 422);
        }
        $this->queue('subdomain', $host);
        return $this->ok(['message' => "Subdomain requested — we'll set up {$host} shortly"]);
    }

    /** POST /account/domains/custom — {host} */
    public function custom()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        $plan = (string) ($this->features['plan'] ?? 'starter');
        if ($plan !== 'pro') {
            return $this->bad('A custom domain is included in the Pro plan', 403);
        }

        $host = strtolower(preg_replace('/^www\./', '', trim((string) $this->request->getPost('host'))));
        if (! preg_match('/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}$/', $host)) {
            return $this->bad('Enter a valid domain like yourbusiness.com', 422);
        }

        if ($this->hostTaken($host)) {
            return $this->bad('That domain is already connected to an account', 422);
        }
        $this->queue('domain', $host);
        return $this->ok(['message' => "Domain request queued — point {$host}'s nameservers at ours and we'll finish setup"]);
    }

    /** POST /account/domains/remove — {host} */
    public function remove()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        $host = strtolower(trim((string) $this->request->getPost('host')));
        if ($host === '' || $host !== (string) ($this->site['domain'] ?? '')) {
            return $this->bad('That domain is not connected to this site', 422);
        }
        $this->queue(str_ends_with($host, '.kfdigitals.com') ? 'subdomain' : 'domain', $host, 'delete');
        $this->db->table('user_templates')->where('id', (int) $this->site['id'])
            ->update(['domain' => null]);
        return $this->ok(['message' => 'Removal queued']);
    }

    // ------------------------------------------------------------ helpers --

    private function requests(): array
    {
        try {
            return $this->db->table('domain_requests')
                ->where('user_id', (int) $this->user['id'])
                ->orderBy('id', 'DESC')->get(10)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    /** Host already owned by another site or already queued. */
    private function hostTaken(string $host): bool
    {
        $taken = $this->db->table('user_templates')->where('domain', $host)
            ->where('id !=', (int) $this->site['id'])->countAllResults() > 0;
        if ($taken) {
            return true;
        }
        try {
            return $this->db->table('domain_requests')
                ->where('host', $host)->where('status', 'pending')
                ->where('action', 'create')->countAllResults() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Insert a pending domain_requests row (no-op duplicates). */
    private function queue(string $kind, string $host, string $action = 'create'): void
    {
        try {
            $this->db->table('domain_requests')->insert([
                'user_id'    => (int) $this->user['id'],
                'kind'       => $kind,
                'host'       => $host,
                'action'     => $action,
                'status'     => 'pending',
                'detail'     => 'queued via customer portal',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            // Track the requested address on the site so ops + the public
            // resolver can finish wiring when the queue drains.
            if ($action === 'create') {
                $this->db->table('user_templates')->where('id', (int) $this->site['id'])
                    ->update(['domain' => $host]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'domain_requests insert: ' . $e->getMessage());
        }
    }
}
