<?php

namespace App\Services\Growth;

/**
 * Bounded job-worker run loop over JobQueue.
 *
 * Handlers are callables registered per job_type:
 *   fn(array $payload, array $job): void  — throw on failure.
 *
 * A handler must perform its own durable domain commit; complete() is only
 * invoked after the handler returns without throwing. Unknown job types are
 * failed with an explicit error code rather than silently dropped.
 */
class JobWorker
{
    private JobQueue $queue;

    /** @var array<string,callable> */
    private array $handlers = [];

    public function __construct(?JobQueue $queue = null)
    {
        $this->queue = $queue ?? new JobQueue();
    }

    public function register(string $jobType, callable $handler): void
    {
        $this->handlers[$jobType] = $handler;
    }

    public function hasHandler(string $jobType): bool
    {
        return isset($this->handlers[$jobType]);
    }

    /**
     * Claim and execute up to $limit due jobs. Returns a result summary.
     *
     * @return array{worked:int,completed:int,failed:int,nohandler:int}
     */
    public function workOnce(string $workerId, int $limit = 5, array $types = []): array
    {
        $result = ['worked' => 0, 'completed' => 0, 'failed' => 0, 'nohandler' => 0];

        $claimed = $this->queue->claim($workerId, $limit, $types);

        foreach ($claimed as $item) {
            $result['worked']++;
            $job    = $item['job'];
            $token  = $item['token'];
            $jobId  = (int) $job['id'];
            $type   = (string) $job['job_type'];

            if (! isset($this->handlers[$type])) {
                $this->queue->fail($jobId, $token, 'no_handler_registered');
                $result['nohandler']++;
                continue;
            }

            try {
                ($this->handlers[$type])($job['payload'], $job);
                if ($this->queue->complete($jobId, $token)) {
                    $result['completed']++;
                }
            } catch (\Throwable $e) {
                log_message('error', "growth job {$jobId} ({$type}) failed: " . $e->getMessage());
                $this->queue->fail($jobId, $token, 'handler_exception');
                $result['failed']++;
            }
        }

        return $result;
    }
}
