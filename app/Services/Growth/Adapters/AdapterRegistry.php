<?php

namespace App\Services\Growth\Adapters;

/**
 * Maps evidence source keys to their adapters. Unknown sources resolve to
 * null — the runner reports them honestly rather than silently skipping.
 *
 * Transports are injectable per adapter key for tests; production wiring
 * passes nothing and adapters use live curl.
 */
class AdapterRegistry
{
    /** @var array<string,callable|null> */
    private array $transports;

    /** @param array<string,callable|null> $transports fake transports keyed by source key (tests) */
    public function __construct(array $transports = [])
    {
        $this->transports = $transports;
    }

    /** Adapter for a source key, or null when no adapter exists for it. */
    public function for(string $sourceKey): ?AbstractApiAdapter
    {
        $transport = $this->transports[$sourceKey] ?? null;
        return match ($sourceKey) {
            'keyword_api' => new KeywordVolumeAdapter($transport),
            'places_api'  => new PlacesSupplyAdapter($transport),
            'serp_api'    => new SerpCompetitionAdapter($transport),
            default       => null,
        };
    }

    /** Source keys that have live adapter implementations. */
    public static function implemented(): array
    {
        return ['keyword_api', 'places_api', 'serp_api'];
    }
}
