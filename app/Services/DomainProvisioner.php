<?php

namespace App\Services;

/**
 * Provisions customer web addresses on the cPanel/LiteSpeed host — the
 * same method used to stand up new.kfdigitals.com / newsales.kfdigitals.com:
 * a docroot dir under /home/{cpanelUser}/{host} whose `public` is a symlink
 * to the shared app's public/, plus a cPanel vhost entry via `uapi`.
 *
 *   Pro tier     {username}.kfdigitals.com  → uapi SubDomain::addsubdomain
 *   Premium tier yourbrand.com             → uapi AddonDomain::addaddondomain
 *
 * uapi is invoked through exec(). On hosts where exec is disabled the
 * request is queued in `domain_requests` and drained by
 * `spark domains:process` (cron/admin) — callers never fail the checkout.
 *
 * DNS note: for pro subdomains the kfdigitals.com zone gets its record
 * from cPanel automatically when the subdomain is created. For custom
 * domains the client only buys the domain and points its nameservers at
 * the host's nameservers; the vhost here does the rest.
 */
class DomainProvisioner
{
    /** Home dir of the cPanel account — where each {host}/ docroot lives. */
    private string $homeDir;

    /** Absolute path to the shared app's public dir (the symlink target). */
    private string $appPublic;

    /** Parent domain that customer subdomains hang off. */
    private string $rootDomain;

    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
        // ROOTPATH = <app>/  → public is <app>/public, home is two levels up
        // only on the cPanel layout; allow env overrides for other hosts.
        $this->appPublic  = env('infra.appPublic') ?: rtrim(FCPATH, '/');
        $this->homeDir    = env('infra.cpanelHome') ?: dirname(rtrim(ROOTPATH, '/'));
        $this->rootDomain = env('infra.rootDomain')
            ?: (parse_url(env('app.baseURL') ?: 'https://kfdigitals.com', PHP_URL_HOST) ?: 'kfdigitals.com');
    }

    // ------------------------------------------------------------- public --

    /**
     * Provision the address implied by the hosting tier.
     * Returns true when the infra op succeeded inline; false means it was
     * queued for `spark domains:process`.
     */
    public function provisionAddress(int $userId, string $tier, string $host): bool
    {
        $host = strtolower(trim($host));
        if ($host === '') {
            return false;
        }

        if ($tier === 'pro') {
            $label = preg_split('/[.\/]/', $host)[0];
            $host  = $label . '.' . $this->rootDomain;
            return $this->createSubdomain($userId, $host);
        }
        if ($tier === 'premium') {
            $host = preg_replace('/^www\./', '', $host);
            return $this->createAddonDomain($userId, $host);
        }
        return true; // free — path address needs no infra
    }

    /**
     * Tear down a previously provisioned address (downgrade/cancel).
     * Same inline-then-queue semantics as provisionAddress().
     */
    public function removeAddress(int $userId, string $host, string $kind = 'subdomain'): bool
    {
        $host = strtolower(preg_replace('/^www\./', '', trim($host)));
        if ($host === '') {
            return false;
        }
        return $kind === 'domain'
            ? $this->deleteAddonDomain($userId, $host)
            : $this->deleteSubdomain($userId, $host);
    }

    // ------------------------------------------------- inline operations --

    private function createSubdomain(int $userId, string $host): bool
    {
        $label = strstr($host, '.', true) ?: $host;
        $dir   = $this->hostDir($host);

        $ok = $this->uapi('SubDomain', 'addsubdomain', [
            'domain'     => $label,
            'rootdomain' => $this->rootDomain,
            'dir'        => $dir,
            'can_off'    => 1,
        ]);
        if ($ok) {
            $ok = $this->linkDocroot($dir);
        }
        $this->record($userId, 'subdomain', $host, 'create', $ok ? 'done' : 'pending',
            $ok ? 'provisioned via uapi' : 'queued — uapi/exec unavailable or failed');
        return $ok;
    }

    private function createAddonDomain(int $userId, string $host): bool
    {
        $dir  = $this->hostDir($host);
        $sub  = preg_replace('/[^a-z0-9]+/', '', substr(strtok($host, '.'), 0, 16)) ?: 'site';

        $ok = $this->uapi('AddonDomain', 'addaddondomain', [
            'newdomain' => $host,
            'subdomain' => $sub,
            'dir'       => $dir,
        ]);
        if ($ok) {
            $ok = $this->linkDocroot($dir);
        }
        $this->record($userId, 'domain', $host, 'create', $ok ? 'done' : 'pending',
            $ok ? 'provisioned via uapi' : 'queued — uapi/exec unavailable or failed');
        return $ok;
    }

    private function deleteSubdomain(int $userId, string $host): bool
    {
        $label = strstr($host, '.', true) ?: $host;
        $ok = $this->uapi('SubDomain', 'delsubdomain', [
            'domain' => $host === $label ? $host : "{$label}.{$this->rootDomain}",
        ]);
        if ($ok) {
            $this->unlinkDocroot($this->hostDir($host));
        }
        $this->record($userId, 'subdomain', $host, 'delete', $ok ? 'done' : 'pending',
            $ok ? 'removed via uapi' : 'queued — uapi/exec unavailable or failed');
        return $ok;
    }

    private function deleteAddonDomain(int $userId, string $host): bool
    {
        $ok = $this->uapi('AddonDomain', 'deladdondomain', ['domain' => $host]);
        if ($ok) {
            $this->unlinkDocroot($this->hostDir($host));
        }
        $this->record($userId, 'domain', $host, 'delete', $ok ? 'done' : 'pending',
            $ok ? 'removed via uapi' : 'queued — uapi/exec unavailable or failed');
        return $ok;
    }

    // ------------------------------------------------------------ helpers --

    /** /home/{user}/{host} — mirrors the {host}/ dir layout of new.kfdigitals.com. */
    private function hostDir(string $host): string
    {
        return $this->homeDir . '/' . $host;
    }

    /**
     * Point {host}/public at the shared app's public — the same symlink
     * layout the staging deploy uses for new.kfdigitals.com.
     */
    private function linkDocroot(string $dir): bool
    {
        try {
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
                return false;
            }
            $link = $dir . '/public';
            if (is_link($link) || is_dir($link)) {
                @unlink($link) ?: @rmdir($link);
            }
            return @symlink($this->appPublic, $link);
        } catch (\Throwable) {
            return false;
        }
    }

    private function unlinkDocroot(string $dir): void
    {
        try {
            $link = $dir . '/public';
            if (is_link($link)) {
                @unlink($link);
            }
            if (is_dir($dir)) {
                @rmdir($dir);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Run `uapi --user=<acct> Module::func k=v …` and return success.
     * Returns false immediately when exec is disabled — caller queues.
     */
    private function uapi(string $module, string $func, array $args): bool
    {
        if (! $this->canExec()) {
            return false;
        }
        $cpUser = env('infra.cpanelUser') ?: basename($this->homeDir);
        $cmd = 'uapi --user=' . escapeshellarg($cpUser) . ' ' . escapeshellarg($module) . ' ' . escapeshellarg($func)
            . ' --output=json';
        foreach ($args as $k => $v) {
            $cmd .= ' ' . escapeshellarg($k . '=' . $v);
        }
        $out = [];
        $code = 1;
        @exec($cmd . ' 2>/dev/null', $out, $code);
        if ($code !== 0) {
            return false;
        }
        $res = json_decode(implode("\n", $out), true);
        // UAPI wraps results in result.data / result.status
        return (bool) ($res['result']['status'] ?? false);
    }

    private function canExec(): bool
    {
        if (! function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return ! in_array('exec', $disabled, true);
    }

    private function record(int $userId, string $kind, string $host, string $action, string $status, string $detail): void
    {
        $this->db->table('domain_requests')->insert([
            'user_id'      => $userId,
            'kind'         => $kind,
            'host'         => $host,
            'action'       => $action,
            'status'       => $status,
            'detail'       => $detail,
            'attempted_at' => date('Y-m-d H:i:s'),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    /** Used by `spark domains:process` to drain pending queue rows. */
    public function processQueue(int $limit = 20): array
    {
        $rows = $this->db->table('domain_requests')
            ->where('status', 'pending')->orderBy('id')->limit($limit)
            ->get()->getResultArray();
        $done = 0; $failed = 0;
        foreach ($rows as $r) {
            $ok = false;
            if ($r['action'] === 'create') {
                $ok = $r['kind'] === 'domain'
                    ? $this->uapiCreateDomainThenLink($r['host'])
                    : $this->uapiCreateSubdomainThenLink($r['host']);
            } else {
                $ok = $r['kind'] === 'domain'
                    ? $this->uapi('AddonDomain', 'deladdondomain', ['domain' => $r['host']])
                    : $this->uapi('SubDomain', 'delsubdomain', ['domain' => $r['host']]);
                if ($ok) {
                    $this->unlinkDocroot($this->hostDir($r['host']));
                }
            }
            $this->db->table('domain_requests')->where('id', $r['id'])->update([
                'status'       => $ok ? 'done' : 'failed',
                'attempted_at' => date('Y-m-d H:i:s'),
                'detail'       => $ok ? 'processed by domains:process' : 'uapi call failed — manual action needed',
            ]);
            $ok ? $done++ : $failed++;
        }
        return ['processed' => count($rows), 'done' => $done, 'failed' => $failed];
    }

    private function uapiCreateSubdomainThenLink(string $host): bool
    {
        $label = strstr($host, '.', true) ?: $host;
        $dir   = $this->hostDir($host);
        return $this->uapi('SubDomain', 'addsubdomain', [
                'domain' => $label, 'rootdomain' => $this->rootDomain, 'dir' => $dir, 'can_off' => 1,
            ]) && $this->linkDocroot($dir);
    }

    private function uapiCreateDomainThenLink(string $host): bool
    {
        $dir = $this->hostDir($host);
        $sub = preg_replace('/[^a-z0-9]+/', '', substr(strtok($host, '.'), 0, 16)) ?: 'site';
        return $this->uapi('AddonDomain', 'addaddondomain', [
                'newdomain' => $host, 'subdomain' => $sub, 'dir' => $dir,
            ]) && $this->linkDocroot($dir);
    }
}
