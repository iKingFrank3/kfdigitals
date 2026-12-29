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

    /** POST /account/domains/subdomain — disabled under T2.2 (grandfathered
     *  claims keep resolving; no NEW kfdigitals.com customer addresses). */
    public function subdomain()
    {
        return $this->bad(
            'Subdomain addresses are no longer issued — connect a domain you own, or ask us to register one for you below',
            403
        );
    }

    /** POST /account/domains/assist — we register the domain for you (T2.1). */
    public function assist()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        $host = strtolower((string) $this->request->getPost('host'));
        if (! preg_match('/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}$/', $host)) {
            return $this->bad('Enter a valid domain like yourbusiness.com', 422);
        }
        if ($this->hostTaken($host)) {
            return $this->bad('That domain is already connected to an account', 422);
        }
        $r = (new \App\Services\Growth\DomainService($this->db))->requestDomain(
            $host, 'assist', (int) $this->user['id'], null,
            ['site_id' => (int) $this->site['id'], 'source' => 'account_domains']
        );
        if (! empty($r['error'])) {
            return $this->bad('Could not queue the request — try again', 500);
        }
        return $this->ok(['message' => "Got it — we'll look into {$host} and follow up with a quote"]);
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
        // Commercial registry row + staff task (DNS attach is domain_requests).
        try {
            if ($this->db->tableExists('growth_domains')) {
                (new \App\Services\Growth\DomainService($this->db))->requestDomain(
                    $host, 'connect', (int) $this->user['id'], null,
                    ['site_id' => (int) $this->site['id'], 'source' => 'account_domains']
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'domain registry row failed :: ' . $e->getMessage());
        }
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
