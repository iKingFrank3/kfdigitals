<?php

namespace App\Commands;

use App\Services\DomainProvisioner;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark domains:process — drain pending domain_requests.
 *
 * Web requests can't always run uapi (exec disabled on some hosts), so
 * provision/downgrade calls queue work here. Run on a cron:
 *   * * * * * cd /home/kfdigita/new.kfdigitals.com && php spark domains:process
 */
class DomainsProcess extends BaseCommand
{
    protected $group       = 'Infra';
    protected $name        = 'domains:process';
    protected $description = 'Process queued cPanel subdomain/addon-domain operations';
    protected $usage       = 'domains:process [limit]';

    public function run(array $params)
    {
        $limit = (int) ($params[0] ?? 20);
        $res = (new DomainProvisioner())->processQueue(max(1, $limit));
        CLI::write("processed={$res['processed']} done={$res['done']} failed={$res['failed']}",
            $res['failed'] ? 'yellow' : 'green');
    }
}
