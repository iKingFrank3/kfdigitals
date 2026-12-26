<?php

namespace App\Commands;

use App\Services\Growth\OutboxDispatcher;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Bounded outbox dispatch pass: claims and delivers due growth_outbox
 * events, then exits. Cron every 5 minutes per contract cadence.
 *
 *   php spark growth:dispatch              # up to 10 events
 *   php spark growth:dispatch --limit=50
 */
class GrowthDispatch extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:dispatch';
    protected $description = 'Run one bounded dispatch pass over growth_outbox.';

    public function run(array $params)
    {
        $limit = 10;
        foreach ($params as $p) {
            if (str_starts_with((string) $p, '--limit=')) {
                $limit = max(1, min(200, (int) substr((string) $p, 8)));
            }
        }

        $dispatcher = new OutboxDispatcher();

        // Phase-1 scope: delivery handlers register here as phases land.
        $result = $dispatcher->dispatchOnce($limit);

        CLI::write(sprintf(
            'claimed=%d sent=%d failed=%d nohandler=%d',
            $result['claimed'],
            $result['sent'],
            $result['failed'],
            $result['nohandler']
        ), 'green');
    }
}
