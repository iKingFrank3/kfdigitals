<?php

namespace App\Services\Growth\Adapters;

/**
 * Google Places (Text Search) provider-discovery adapter — supply evidence.
 *
 * Compliant, authenticated, server-side only — the raw key never leaves the
 * server (the legacy client-side adapter in app/Legacy is NOT reused).
 *
 * Records criterion 'supply':
 *  - 'active_supplier_count': deduplicated operational businesses. Places
 *    Text Search returns at most 20 results per page; when a next_page_token
 *    is present the count is a LOWER BOUND and facts.truncated=true makes
 *    that explicit — we do not silently treat 20 as the true total.
 *  - 'supplier_review_count_mean': mean review volume across found suppliers.
 *
 * Permanently closed businesses are excluded from counts but reported in
 * facts for transparency. Zero results from a successful call is
 * 'not_found' — never confused with an API failure.
 */
class PlacesSupplyAdapter extends AbstractApiAdapter
{
    /** Text Search is priced per request — conservative estimate ($0.032). */
    public const COST_PER_REQUEST_MICROS = 32000;

    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/place/textsearch/json';

    public function key(): string
    {
        return 'places_api';
    }

    public function sourceName(): string
    {
        return 'Google Places Text Search';
    }

    public function configured(): bool
    {
        return $this->env('GOOGLE_PLACES_API_KEY') !== '';
    }

    public function collect(array $market): array
    {
        if (! $this->configured()) {
            return $this->unconfigured('GOOGLE_PLACES_API_KEY');
        }

        $service = trim((string) ($market['service_name'] ?? ''));
        $geo     = trim((string) ($market['geo_name'] ?? ''));
        if ($service === '' || $geo === '') {
            return $this->error('market lacks service or geography — cannot query Places');
        }

        $query = $service . ' in ' . $geo;
        $res   = $this->http('GET', self::ENDPOINT . '?' . http_build_query([
            'query' => $query,
            'key'   => $this->env('GOOGLE_PLACES_API_KEY'),
        ]));

        if ($res['code'] === 0) {
            return $this->error('network failure reaching Google Places: ' . (string) ($res['error'] ?? 'unknown'));
        }
        if ($res['code'] !== 200) {
            return $this->error('Google Places HTTP ' . $res['code']);
        }

        $decoded = $this->json($res['body']);
        if ($decoded === null) {
            return $this->error('malformed Google Places response');
        }

        // Places API status semantics — ZERO_RESULTS is success-with-nothing.
        $apiStatus = (string) ($decoded['status'] ?? '');
        if (in_array($apiStatus, ['REQUEST_DENIED', 'INVALID_REQUEST', 'OVER_QUERY_LIMIT', 'UNKNOWN_ERROR'], true)) {
            return $this->error(
                'Google Places status ' . $apiStatus . ': ' . (string) ($decoded['error_message'] ?? ''),
                self::COST_PER_REQUEST_MICROS // OVER_QUERY_LIMIT still consumed the attempt
            );
        }

        $results   = (array) ($decoded['results'] ?? []);
        $truncated = isset($decoded['next_page_token']) && $decoded['next_page_token'] !== '';
        $cost      = self::COST_PER_REQUEST_MICROS * (1 + count((array) ($decoded['html_attributions'] ?? [])) * 0); // single page fetched

        if ($results === [] || $apiStatus === 'ZERO_RESULTS') {
            return [
                'rows'    => [[
                    'criterion'    => 'supply',
                    'metric_key'   => 'active_supplier_count',
                    'result_state' => 'not_found',
                    'notes'        => 'Places Text Search returned zero businesses for: ' . $query,
                    'source_ref'   => 'q:' . $query,
                    'facts'        => ['query' => $query, 'api_status' => $apiStatus],
                ]],
                'cost'    => $cost,
                'status'  => 'ok',
                'message' => 'zero suppliers found',
            ];
        }

        // Deduplicate by place_id — aliases/URLs collapse to one business.
        $seen       = [];
        $active     = 0;
        $closed     = 0;
        $reviewSum  = 0;
        $reviewN    = 0;
        foreach ($results as $biz) {
            $pid = (string) ($biz['place_id'] ?? '');
            if ($pid !== '' && isset($seen[$pid])) {
                continue;
            }
            if ($pid !== '') {
                $seen[$pid] = true;
            }
            $status = (string) ($biz['business_status'] ?? 'OPERATIONAL');
            if ($status !== 'OPERATIONAL') {
                $closed++;
                continue;
            }
            $active++;
            if (isset($biz['user_ratings_total']) && is_numeric($biz['user_ratings_total'])) {
                $reviewSum += (int) $biz['user_ratings_total'];
                $reviewN++;
            }
        }

        $facts = [
            'query'          => $query,
            'raw_results'    => count($results),
            'deduplicated'   => $active + $closed,
            'excluded_closed' => $closed,
            'truncated'      => $truncated,
            'place_ids'      => array_keys($seen),
        ];

        $rows = [[
            'criterion'    => 'supply',
            'metric_key'   => 'active_supplier_count',
            'metric_value' => (float) $active,
            'unit'         => 'businesses',
            'result_state' => 'observed',
            'confidence'   => $truncated ? 0.5 : 0.7,
            'source_ref'   => 'q:' . $query,
            'facts'        => $facts,
            'notes'        => $truncated
                ? 'Lower bound — results truncated at first page (20 max); true supplier count is at least this'
                : 'Deduplicated operational businesses within search coverage',
        ]];

        if ($reviewN > 0) {
            $rows[] = [
                'criterion'    => 'supply',
                'metric_key'   => 'supplier_review_count_mean',
                'metric_value' => round($reviewSum / $reviewN, 1),
                'unit'         => 'reviews',
                'result_state' => 'observed',
                'confidence'   => 0.6,
                'source_ref'   => 'q:' . $query,
                'facts'        => $facts,
                'notes'        => 'Mean review volume across ' . $reviewN . ' rated suppliers — incumbent strength signal',
            ];
        }

        return [
            'rows'    => $rows,
            'cost'    => $cost,
            'status'  => 'ok',
            'message' => $active . ' active suppliers' . ($truncated ? ' (lower bound, truncated)' : ''),
        ];
    }
}
