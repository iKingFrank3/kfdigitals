<?php

namespace App\Services\Growth\Adapters;

/**
 * DataForSEO geo-targeted organic SERP adapter — organic_competition evidence.
 *
 * Queries the market's primary service keyword with geo/device targeting and
 * records, per keyword:
 *  - 'organic_results_independent': count of independent (non-aggregator)
 *    domains in the top organic results — direct ranking difficulty signal.
 *  - 'aggregator_share': share of top results belonging to known aggregators
 *    (Yelp, Angi, Thumbtack…) — high aggregator saturation means a new
 *    entrant's organic path is harder.
 *  - Zero organic results from a successful call is 'not_found'; API
 *    failure is 'error'. The two are never conflated.
 *
 * One SERP fetch per keyword, conservative cap per market per run.
 */
class SerpCompetitionAdapter extends AbstractApiAdapter
{
    /** Conservative fallback cost per SERP when response lacks cost ($0.002). */
    public const COST_PER_SERP_MICROS = 2000;

    /** Domains treated as aggregators/directories rather than independent competitors. */
    public const AGGREGATORS = [
        'yelp.com', 'angi.com', 'angieslist.com', 'thumbtack.com', 'homeadvisor.com',
        'bbb.org', 'yellowpages.com', 'nextdoor.com', 'houzz.com', 'porch.com',
        'google.com', 'facebook.com', 'bing.com', 'apple.com', 'duckduckgo.com',
    ];

    private const ENDPOINT = 'https://api.dataforseo.com/v3/serp/google/organic/live/advanced';

    /** Max keywords queried per market per run — cost control. */
    private const MAX_KEYWORDS = 3;

    public function key(): string
    {
        return 'serp_api';
    }

    public function sourceName(): string
    {
        return 'DataForSEO organic SERP';
    }

    public function configured(): bool
    {
        return $this->env('DATAFORSEO_LOGIN') !== '' && $this->env('DATAFORSEO_PASSWORD') !== '';
    }

    public function collect(array $market): array
    {
        if (! $this->configured()) {
            return $this->unconfigured('DATAFORSEO_LOGIN/DATAFORSEO_PASSWORD');
        }

        $keywords = array_values(array_filter(array_map(
            static fn ($k) => trim((string) $k),
            (array) ($market['keywords'] ?? [])
        )));
        if ($keywords === []) {
            $service = trim((string) ($market['service_name'] ?? ''));
            $geo     = trim((string) ($market['geo_name'] ?? ''));
            if ($service === '') {
                return ['rows' => [], 'cost' => 0, 'status' => 'ok', 'message' => 'no keywords or service to query'];
            }
            $keywords = [$service . ' ' . $geo];
        }
        $keywords = array_slice($keywords, 0, self::MAX_KEYWORDS);

        $totalCost = 0;
        $rows      = [];
        $errors    = 0;

        foreach ($keywords as $kw) {
            $payload = [[
                'keyword'       => mb_convert_encoding($kw, 'UTF-8'),
                'language_code' => 'en',
                'device'        => 'desktop',
                'os'            => 'windows',
                'depth'         => 10,
            ] + $this->locationSpec($market)];

            $res = $this->http('POST', self::ENDPOINT, [
                'headers' => ['Content-Type: application/json'],
                'body'    => json_encode($payload),
                'userpwd' => $this->env('DATAFORSEO_LOGIN') . ':' . $this->env('DATAFORSEO_PASSWORD'),
            ]);

            if ($res['code'] !== 200) {
                $errors++;
                $rows[] = [
                    'criterion'    => 'organic_competition',
                    'metric_key'   => 'serp_fetch',
                    'result_state' => 'error',
                    'notes'        => 'SERP fetch failed for "' . $kw . '": ' . ($res['code'] === 0 ? 'network error' : 'HTTP ' . $res['code']),
                    'source_ref'   => 'kw:' . $kw,
                    'facts'        => ['keyword' => $kw],
                ];
                continue;
            }

            $decoded = $this->json($res['body']);
            if ($decoded === null) {
                $errors++;
                $rows[] = [
                    'criterion'    => 'organic_competition',
                    'metric_key'   => 'serp_fetch',
                    'result_state' => 'error',
                    'notes'        => 'Malformed SERP response for "' . $kw . '"',
                    'source_ref'   => 'kw:' . $kw,
                    'facts'        => ['keyword' => $kw],
                ];
                continue;
            }

            $totalCost += isset($decoded['cost']) && is_numeric($decoded['cost'])
                ? (int) round(((float) $decoded['cost']) * 1_000_000)
                : self::COST_PER_SERP_MICROS;

            $items = (array) ($decoded['tasks'][0]['result'][0]['items'] ?? []);
            $organic = array_values(array_filter($items, static fn ($it) => ($it['type'] ?? '') === 'organic'));

            if ($organic === []) {
                $rows[] = [
                    'criterion'    => 'organic_competition',
                    'metric_key'   => 'organic_results_independent',
                    'result_state' => 'not_found',
                    'notes'        => 'SERP returned no organic results for "' . $kw . '"',
                    'source_ref'   => 'kw:' . $kw,
                    'facts'        => ['keyword' => $kw],
                ];
                continue;
            }

            $independent = 0;
            $aggregators = 0;
            $domains     = [];
            foreach ($organic as $it) {
                $domain = strtolower((string) ($it['domain'] ?? ''));
                if ($domain === '') {
                    continue;
                }
                $domains[] = $domain;
                $isAgg = false;
                foreach (self::AGGREGATORS as $agg) {
                    if ($domain === $agg || str_ends_with($domain, '.' . $agg)) {
                        $isAgg = true;
                        break;
                    }
                }
                $isAgg ? $aggregators++ : $independent++;
            }
            $total = $independent + $aggregators;

            $facts = [
                'keyword'      => $kw,
                'depth'        => 10,
                'domains'      => $domains,
                'device'       => 'desktop',
                'observed_on'  => gmdate('Y-m-d'),
            ];

            $rows[] = [
                'criterion'    => 'organic_competition',
                'metric_key'   => 'organic_results_independent',
                'metric_value' => (float) $independent,
                'unit'         => 'domains',
                'result_state' => 'observed',
                'confidence'   => 0.65,
                'source_ref'   => 'kw:' . $kw,
                'facts'        => $facts,
                'notes'        => 'Independent domains in top-10 organic — direct competition depth',
            ];
            if ($total > 0) {
                $rows[] = [
                    'criterion'    => 'organic_competition',
                    'metric_key'   => 'aggregator_share',
                    'metric_value' => round($aggregators / $total, 3),
                    'unit'         => 'ratio',
                    'result_state' => 'observed',
                    'confidence'   => 0.65,
                    'source_ref'   => 'kw:' . $kw,
                    'facts'        => $facts,
                    'notes'        => 'Share of top results held by aggregators — saturation makes organic entry harder',
                ];
            }
        }

        $status = 'ok';
        if ($errors > 0) {
            $status = $errors === count($keywords) ? 'error' : 'partial';
        }

        return [
            'rows'    => $rows,
            'cost'    => $totalCost,
            'status'  => $status,
            'message' => count($keywords) . ' keywords queried' . ($errors > 0 ? ", {$errors} errored" : ''),
        ];
    }

    /** DataForSEO organic SERP wants a location_name for geo targeting. */
    private function locationSpec(array $market): array
    {
        $city  = trim((string) ($market['city'] ?? ''));
        $state = trim((string) ($market['state_code'] ?? ''));
        if ($city !== '' && $state !== '') {
            return ['location_name' => $city . ',' . $state . ',United States'];
        }
        if ($state !== '') {
            return ['location_name' => $state . ',United States'];
        }
        return ['location_code' => 2840];
    }
}
