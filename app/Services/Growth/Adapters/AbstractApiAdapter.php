<?php

namespace App\Services\Growth\Adapters;

/**
 * Base for evidence source adapters (P2.2b).
 *
 * Contract rules enforced here:
 *  - Credentials are OPTIONAL: unconfigured() when env keys are missing —
 *    missing data is UNKNOWN, never zero, and never an exception.
 *  - Adapters never throw on API failure: errors return result rows with
 *    state 'error'; empty successful responses are 'not_found' — the two
 *    are always distinct.
 *  - Transport is injectable: tests pass a fake callable and never touch
 *    the network. Default transport is curl with a hard timeout.
 *  - Every collect() reports its cost in micros so the runner can settle
 *    budget reservations with actuals.
 *
 * Result shape from collect():
 *   [
 *     'rows'    => list of evidence-record() compatible arrays (criterion,
 *                  metric_key, result_state, metric_value, unit, notes,
 *                  facts, confidence, source_ref),
 *     'cost'    => int micros actually consumed (0 when unconfigured/error
 *                  before any paid call),
 *     'status'  => 'ok' | 'unconfigured' | 'error' | 'partial',
 *     'message' => short human explanation for the run summary,
 *   ]
 */
abstract class AbstractApiAdapter
{
    /** @var callable|null fn(string $method, string $url, array $opts): array{code:int, body:string} */
    private $transport;

    /**
     * @param callable|null $transport test injection; null = live curl
     */
    public function __construct(?callable $transport = null)
    {
        $this->transport = $transport;
    }

    /** Source key matching EvidenceService::SOURCES, e.g. 'keyword_api'. */
    abstract public function key(): string;

    /** Display name recorded as evidence source_name. */
    abstract public function sourceName(): string;

    /** True when all required credentials are present in the environment. */
    abstract public function configured(): bool;

    /**
     * Collect evidence rows for one market. Never throws for API failure.
     *
     * @param array $market market row (service_name, geo fields, keywords in $market['keywords'] when the adapter needs them)
     * @return array{rows: array, cost: int, status: string, message: string}
     */
    abstract public function collect(array $market): array;

    /** Uniform unconfigured result — no cost, no rows, honest status. */
    protected function unconfigured(string $missing): array
    {
        return [
            'rows'    => [],
            'cost'    => 0,
            'status'  => 'unconfigured',
            'message' => 'missing credentials: ' . $missing,
        ];
    }

    /** Uniform error result — zero-cost unless a paid call already happened. */
    protected function error(string $message, int $costMicros = 0): array
    {
        return [
            'rows'    => [],
            'cost'    => $costMicros,
            'status'  => 'error',
            'message' => mb_substr($message, 0, 200),
        ];
    }

    protected function env(string $name): string
    {
        $val = getenv($name);
        return $val === false ? '' : trim((string) $val);
    }

    /**
     * HTTP transport. Returns ['code' => int, 'body' => string].
     * Network failures surface as code 0 — callers treat as 'error', never throw.
     */
    protected function http(string $method, string $url, array $opts = []): array
    {
        if ($this->transport !== null) {
            return ($this->transport)($method, $url, $opts);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => (array) ($opts['headers'] ?? []),
        ]);
        if (isset($opts['body'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, (string) $opts['body']);
        }
        if (isset($opts['userpwd'])) {
            curl_setopt($ch, CURLOPT_USERPWD, (string) $opts['userpwd']);
        }

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return ['code' => 0, 'body' => '', 'error' => $err];
        }
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['code' => $code, 'body' => (string) $body];
    }

    /** Decode a JSON body — null when malformed (callers treat as error). */
    protected function json(string $body): ?array
    {
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }
}
