<?php

namespace App\Services\Growth\Adapters;

/**
 * DataForSEO Google Ads search-volume adapter — keyword demand evidence.
 *
 * Writes, per keyword:
 *  - criterion 'demand',    metric 'search_volume' (monthly searches)
 *  - criterion 'economics', metric 'cpc'           (USD per click)
 *
 * CPC is proxy economics — scoring rules cap how far proxy data alone can
 * carry an approval; the adapter only records what the API reported.
 * DataForSEO responses carry a top-level USD cost; when present it is used
 * as the budget actual, otherwise a conservative per-keyword estimate.
 */
class KeywordVolumeAdapter extends AbstractApiAdapter
{
    /** Conservative fallback when the response lacks a cost field ($0.075/keyword). */
    public const COST_PER_KEYWORD_MICROS = 75000;

    private const ENDPOINT = 'https://api.dataforseo.com/v3/keywords_data/google_ads/search_volume/live';

    public function key(): string
    {
        return 'keyword_api';
    }

    public function sourceName(): string
    {
        return 'DataForSEO Google Ads keyword volume';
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
            return ['rows' => [], 'cost' => 0, 'status' => 'ok', 'message' => 'no keywords to measure'];
        }
        // API hard limit is 1000 keywords/task; we cap far lower per run for budget safety.
        $keywords = array_slice($keywords, 0, 50);

        $location = $this->locationName($market);
        $payload  = [[
            'keywords'      => $keywords,
            'language_code' => 'en',
        ] + ($location !== null ? ['location_name' => $location] : ['location_code' => 2840])];

        $res = $this->http('POST', self::ENDPOINT, [
            'headers' => ['Content-Type: application/json'],
            'body'    => json_encode($payload),
            'userpwd' => $this->env('DATAFORSEO_LOGIN') . ':' . $this->env('DATAFORSEO_PASSWORD'),
        ]);

        if ($res['code'] === 0) {
            return $this->error('network failure reaching DataForSEO: ' . (string) ($res['error'] ?? 'unknown'));
        }
        if ($res['code'] === 401 || $res['code'] === 403) {
            return $this->error('DataForSEO authentication rejected (HTTP ' . $res['code'] . ')');
        }
        if ($res['code'] !== 200) {
            return $this->error('DataForSEO HTTP ' . $res['code']);
        }

        $decoded = $this->json($res['body']);
        if ($decoded === null) {
            return $this->error('malformed DataForSEO response');
        }

        $cost = isset($decoded['cost']) && is_numeric($decoded['cost'])
            ? (int) round(((float) $decoded['cost']) * 1_000_000)
            : count($keywords) * self::COST_PER_KEYWORD_MICROS;

        $results = (array) ($decoded['tasks'][0]['result'] ?? []);
        if ($results === []) {
            // Successful call, zero data back — distinct from failure.
            return [
                'rows'    => [[
                    'criterion'    => 'demand',
                    'metric_key'   => 'search_volume',
                    'result_state' => 'not_found',
                    'notes'        => 'DataForSEO returned no volume data for any tracked keyword in this geography',
                    'source_ref'   => 'batch:' . count($keywords),
                    'facts'        => ['keywords_submitted' => $keywords, 'location' => $location],
                ]],
                'cost'    => $cost,
                'status'  => 'ok',
                'message' => 'no keyword data returned',
            ];
        }

        $today = gmdate('Y-m-d');
        $rows  = [];
        foreach ($results as $item) {
            $kw = trim((string) ($item['keyword'] ?? ''));
            if ($kw === '') {
                continue;
            }
            $volume = $item['search_volume'] ?? null;
            $cpc    = $item['cpc'] ?? null;
            $facts  = [
                'keyword'     => $kw,
                'competition' => $item['competition'] ?? null,
                'location'    => $location,
                'observed_on' => $today,
            ];

            if ($volume !== null && is_numeric($volume)) {
                $rows[] = [
                    'criterion'    => 'demand',
                    'metric_key'   => 'search_volume',
                    'metric_value' => (float) $volume,
                    'unit'         => 'searches/month',
                    'result_state' => 'observed',
                    'confidence'   => 0.6, // provider-estimated demand — never treated as certain
                    'source_ref'   => 'kw:' . $kw,
                    'facts'        => $facts,
                ];
            }
            if ($cpc !== null && is_numeric($cpc)) {
                $rows[] = [
                    'criterion'    => 'economics',
                    'metric_key'   => 'cpc',
                    'metric_value' => (float) $cpc,
                    'unit'         => 'usd',
                    'result_state' => 'observed',
                    'confidence'   => 0.5, // proxy economics — capped by the scoring gate
                    'source_ref'   => 'kw:' . $kw,
                    'facts'        => $facts,
                    'notes'        => 'Proxy economics (CPC) — cannot carry approval alone per scoring rules',
                ];
            }
        }

        return [
            'rows'    => $rows,
            'cost'    => $cost,
            'status'  => $rows === [] ? 'partial' : 'ok',
            'message' => $rows === [] ? 'results returned but none usable' : count($rows) . ' keyword metrics captured',
        ];
    }

    /** "Austin,Texas,United States" style geo target, or null for country default. */
    private function locationName(array $market): ?string
    {
        $city  = trim((string) ($market['city'] ?? ''));
        $state = trim((string) ($market['state_code'] ?? ''));
        if ($city !== '' && $state !== '') {
            return $city . ',' . $state . ',United States';
        }
        if ($state !== '') {
            return $state . ',United States';
        }
        return null;
    }
}
