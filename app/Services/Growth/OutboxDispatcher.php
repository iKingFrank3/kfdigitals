<?php

namespace App\Services\Growth;

/**
 * Outbox dispatch run loop. Handlers are registered per event_type:
 *   fn(array $payload, array $event): void — throw when delivery failed.
 *
 * Handlers implement the actual delivery (notification, projection, metric
 * emission). Delivery must be idempotent — retries are expected by design,
 * and event_key dedupe in the outbox table prevents duplicate emission.
 */
class OutboxDispatcher
{
    private Outbox $outbox;

    /** @var array<string,callable> */
    private array $handlers = [];

    public function __construct(?Outbox $outbox = null)
    {
        $this->outbox = $outbox ?? new Outbox();
    }

    public function register(string $eventType, callable $handler): void
    {
        $this->handlers[$eventType] = $handler;
    }

    /**
     * Claim and dispatch up to $limit due events.
     *
     * @return array{claimed:int,sent:int,failed:int,nohandler:int}
     */
    public function dispatchOnce(int $limit = 10): array
    {
        $result = ['claimed' => 0, 'sent' => 0, 'failed' => 0, 'nohandler' => 0];

        foreach ($this->outbox->claim($limit) as $item) {
            $result['claimed']++;
            $event   = $item['event'];
            $token   = $item['token'];
            $eventId = (int) $event['id'];
            $type    = (string) $event['event_type'];

            if (! isset($this->handlers[$type])) {
                $this->outbox->failed($eventId, $token, 'no_handler_registered');
                $result['nohandler']++;
                continue;
            }

            try {
                ($this->handlers[$type])($event['payload'], $event);
                if ($this->outbox->sent($eventId, $token)) {
                    $result['sent']++;
                }
            } catch (\Throwable $e) {
                log_message('error', "outbox event {$eventId} ({$type}) dispatch failed: " . $e->getMessage());
                $this->outbox->failed($eventId, $token, 'handler_exception');
                $result['failed']++;
            }
        }

        return $result;
    }
}
