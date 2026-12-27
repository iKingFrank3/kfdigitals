<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * SEO Opportunity Score — algorithm v1.0. Independent evidence-backed
 * assessment of how winnable organic search is for a market, rolled up to
 * market level. One of the three composite components (owner spec §1).
 *
 * Inputs and weights (max 100):
 *   keyword_opportunity 40 — mean opportunity_score across scored keywords
 *     in the market inventory (each already weighted intent/volume/
 *     difficulty/lead-value/provider-fit per KeywordIntelligence)
 *   organic_difficulty   25 — inverse mean organic_difficulty across the
 *     inventory: easier SERPs score higher. Skipped keywords don't count.
 *   serp_weakness        20 — aggregator_share observed in geo-targeted
 *     organic SERPs: high directory/aggregator presence means weak
 *     independent incumbents — the opening a focused local site exploits.
 *   geo_accuracy         10 — fraction of keyword/serp evidence measured in
 *     the market's own geo (source_geo_key match). Nationally-measured or
 *     unverified-geo data cannot fully support a local SEO thesis.
 *   seasonality           5 — explicit non-seasonal demand evidence scores
 *     full marks; a seasonality disqualifier observation scores zero;
 *     no evidence either way stays UNKNOWN.
 *
 * Every input is nullable: missing data stays UNKNOWN — the component is
 * excluded from the point total and lowers coverage instead of fabricating
 * a zero. Returns score 0-100 (lower-bound style: only observed inputs
 * contribute), plus coverage, confidence and the input breakdown for the
 * composite's inputs_json audit trail.
 */
class SeoOpportunityScoring
{
    public const VERSION = '1.0';

    public const MAX = [
        'keyword_opportunity' => 40.0,
        'organic_difficulty'  => 25.0,
        'serp_weakness'       => 20.0,
        'geo_accuracy'        => 10.0,
        'seasonality'         => 5.0,
    ];

    public function __construct(
        private readonly BaseConnection $db,
        private readonly EvidenceService $evidence,
    ) {
    }

    /**
     * Evaluate the SEO opportunity for a market. Returns the detail array
     * or null when the market doesn't exist. Does NOT persist — persistence
     * happens inside market_composite_scores via CompositeScoring, keeping
     * one append-only audit surface for all three components.
     */
    public function evaluate(int $marketId): ?array
    {
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return null;
        }

        $inputs      = [];
        $evidenceIds = [];

        $inputs['keyword_opportunity'] = $this->keywordRollup($marketId, $evidenceIds);
        $inputs['organic_difficulty']  = $this->difficultyInverse($marketId);
        $inputs['serp_weakness']       = $this->serpWeakness($marketId, $evidenceIds);
        $inputs['geo_accuracy']        = $this->geoAccuracy($marketId, (string) ($market['geo_key'] ?? ''), $evidenceIds);
        $inputs['seasonality']         = $this->seasonality($marketId, $evidenceIds);

        return $this->summarize($inputs, $evidenceIds);
    }

    // ------------------------------------------------------------ components --

    /** Mean opportunity_score across scored keywords → scaled to weight. */
    private function keywordRollup(int $marketId, array &$evidenceIds): ?array
    {
        $rows = $this->db->table('market_keywords')
            ->select('opportunity_score')
            ->where('market_id', $marketId)
            ->where('opportunity_score IS NOT NULL', null, false)
            ->get()->getResultArray();
        if ($rows === []) {
            return null;
        }
        $mean = array_sum(array_column($rows, 'opportunity_score')) / count($rows);
        return [
            'points' => round(((float) $mean / 100.0) * self::MAX['keyword_opportunity'], 2),
            'max'    => self::MAX['keyword_opportunity'],
            'input'  => round((float) $mean, 2),
            'note'   => count($rows) . ' scored keywords, mean opportunity ' . round((float) $mean, 1),
        ];
    }

    /**
     * Inverse mean organic difficulty — easier inventory scores higher.
     * Difficulty lives on keyword_observations, not market_keywords; the
     * latest observed row per keyword is the canonical input.
     */
    private function difficultyInverse(int $marketId): ?array
    {
        $rows = $this->db->table('keyword_observations ko')
            ->select('ko.keyword_id, ko.organic_difficulty')
            ->join('market_keywords mk', 'mk.id = ko.keyword_id')
            ->where('mk.market_id', $marketId)
            ->where('ko.result_state', 'observed')
            ->where('ko.organic_difficulty IS NOT NULL', null, false)
            ->orderBy('ko.observed_at', 'desc')
            ->get()->getResultArray();
        if ($rows === []) {
            return null;
        }
        $perKeyword = [];
        foreach ($rows as $row) {
            $kid = (int) $row['keyword_id'];
            if (! isset($perKeyword[$kid])) {
                $perKeyword[$kid] = (float) $row['organic_difficulty'];
            }
        }
        $mean = array_sum($perKeyword) / count($perKeyword);
        return [
            'points' => round((1 - ($mean / 100.0)) * self::MAX['organic_difficulty'], 2),
            'max'    => self::MAX['organic_difficulty'],
            'input'  => round($mean, 2),
            'note'   => 'mean difficulty ' . round($mean, 1) . ' across ' . count($perKeyword) . ' keywords',
        ];
    }

    /** Aggregator share of the geo-targeted organic SERP — incumbent weakness. */
    private function serpWeakness(int $marketId, array &$evidenceIds): ?array
    {
        $latest = $this->evidence->latestObserved($marketId);
        $row    = $latest['organic_competition|aggregator_share'] ?? null;
        if (! $row || $row['metric_value'] === null) {
            return null;
        }
        $evidenceIds[] = (int) $row['id'];
        $share = (float) $row['metric_value'];
        return [
            'points' => round($share * self::MAX['serp_weakness'], 2),
            'max'    => self::MAX['serp_weakness'],
            'input'  => $share,
            'note'   => round($share * 100, 1) . '% of organic results are aggregators/directories',
        ];
    }

    /** Fraction of keyword/serp evidence measured in the market's own geo. */
    private function geoAccuracy(int $marketId, string $geoKey, array &$evidenceIds): ?array
    {
        $rows = $this->db->table('research_evidence')
            ->where('market_id', $marketId)
            ->where('result_state', 'observed')
            ->whereIn('source_type', ['keyword_api', 'serp_api'])
            ->get()->getResultArray();
        if ($rows === [] || $geoKey === '') {
            return null;
        }
        $matched = 0;
        $tagged  = 0;
        foreach ($rows as $row) {
            $src = (string) ($row['source_geo_key'] ?? '');
            if ($src === '') {
                continue; // unverified geo — neither match nor mismatch
            }
            $tagged++;
            if ($src === $geoKey) {
                $matched++;
                $evidenceIds[] = (int) $row['id'];
            }
        }
        if ($tagged === 0) {
            return null; // no geo-tagged evidence at all — unknown, not zero
        }
        $fraction = $matched / $tagged;
        return [
            'points' => round($fraction * self::MAX['geo_accuracy'], 2),
            'max'    => self::MAX['geo_accuracy'],
            'input'  => round($fraction, 4),
            'note'   => $matched . ' of ' . $tagged . ' geo-tagged observations measured in the market geo',
        ];
    }

    /** Seasonality: explicit evidence either way; disqualifier flags cap at 0. */
    private function seasonality(int $marketId, array &$evidenceIds): ?array
    {
        foreach ($this->evidence->forMarket($marketId) as $row) {
            if ($row['result_state'] !== 'observed' || empty($row['facts'])) {
                continue;
            }
            $facts = json_decode((string) $row['facts'], true);
            if (! is_array($facts)) {
                continue;
            }
            if (! empty($facts['disqualifier']) && ($facts['type'] ?? '') === 'seasonality') {
                $evidenceIds[] = (int) $row['id'];
                return [
                    'points' => 0.0,
                    'max'    => self::MAX['seasonality'],
                    'input'  => 0.0,
                    'note'   => 'seasonality disqualifier observed — demand is seasonal',
                ];
            }
            if (($facts['seasonality'] ?? null) === 'year_round') {
                $evidenceIds[] = (int) $row['id'];
                return [
                    'points' => self::MAX['seasonality'],
                    'max'    => self::MAX['seasonality'],
                    'input'  => 1.0,
                    'note'   => 'year-round demand evidenced',
                ];
            }
        }
        return null;
    }

    // ------------------------------------------------------------- summary --

    private function summarize(array $inputs, array $evidenceIds): array
    {
        $score   = 0.0;
        $covered = 0.0;
        foreach ($inputs as $name => $input) {
            if ($input === null) {
                continue;
            }
            $score   += (float) $input['points'];
            $covered += self::MAX[$name];
        }
        $coverage = round($covered / 100.0, 4);

        return [
            'algorithm_version' => self::VERSION,
            'score'             => round($score, 2),
            'coverage'          => $coverage,
            'confidence'        => $coverage, // coverage-bounded honesty: unknown inputs cap confidence
            'inputs'            => $inputs,
            'evidence_ids'      => array_values(array_unique($evidenceIds)),
            'evaluated_at'      => gmdate('c'),
        ];
    }
}
