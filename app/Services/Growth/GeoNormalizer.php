<?php

namespace App\Services\Growth;

/**
 * Canonical geo identity normalization per contract §3: every market carries
 * a normalized geo_key so the same city/county/ZIP/metro/radius converges to
 * one durable record regardless of input casing or formatting drift.
 *
 * Canonical forms (all lowercase, trimmed):
 *   city:   "{city},{st}"           — e.g. "austin,tx"
 *   county: "{county} county,{st}"  — county suffix normalized in
 *   zip:    "{5-digit zip}"         — zero-padded, plus-4 stripped
 *   metro:  "cbsa:{code}"           — CBSA code when known, else slugged name
 *   radius: "r:{lat},{lng},{mi}"    — lat/lng rounded to 3dp (~110m), miles 1dp
 *
 * Accuracy rule per contract: the geo_key is the identity, the source-geo
 * accuracy lives on evidence rows (source_geo_key), never merged silently.
 */
class GeoNormalizer
{
    /**
     * Normalize a geo identity. Returns ['type','key','name','city','postal',
     * 'lat','lng','radius'] or null when the input cannot form a valid identity.
     */
    public static function normalize(string $type, array $input): ?array
    {
        return match ($type) {
            'city'   => self::city($input),
            'county' => self::county($input),
            'zip'    => self::zip($input),
            'metro'  => self::metro($input),
            'radius' => self::radius($input),
            default  => null,
        };
    }

    private static function city(array $in): ?array
    {
        $city  = self::slugWords((string) ($in['city'] ?? ''));
        $state = self::state((string) ($in['state'] ?? ''));
        if ($city === '' || $state === null) {
            return null;
        }
        return [
            'type'   => 'city',
            'key'    => $city . ',' . $state,
            'name'   => self::display((string) ($in['city'] ?? '')) . ', ' . strtoupper($state),
            'city'   => self::display((string) ($in['city'] ?? '')),
            'postal' => null,
            'lat'    => self::coord($in['lat'] ?? null, -90, 90),
            'lng'    => self::coord($in['lng'] ?? null, -180, 180),
            'radius' => null,
        ];
    }

    private static function county(array $in): ?array
    {
        $raw   = trim((string) ($in['county'] ?? ''));
        $state = self::state((string) ($in['state'] ?? ''));
        if ($raw === '' || $state === null) {
            return null;
        }
        $base  = preg_replace('/\s+county$/i', '', $raw) ?? $raw;
        $slug  = self::slugWords($base);
        if ($slug === '') {
            return null;
        }
        return [
            'type'   => 'county',
            'key'    => $slug . ' county,' . $state,
            'name'   => self::display($base) . ' County, ' . strtoupper($state),
            'city'   => null,
            'postal' => null,
            'lat'    => self::coord($in['lat'] ?? null, -90, 90),
            'lng'    => self::coord($in['lng'] ?? null, -180, 180),
            'radius' => null,
        ];
    }

    private static function zip(array $in): ?array
    {
        $zip = preg_replace('/[^0-9]/', '', (string) ($in['zip'] ?? '')) ?? '';
        if (strlen($zip) < 5) {
            return null;
        }
        $zip   = substr($zip, 0, 5);
        $state = self::state((string) ($in['state'] ?? ''));
        return [
            'type'   => 'zip',
            'key'    => $zip,
            'name'   => 'ZIP ' . $zip . ($state !== null ? ', ' . strtoupper($state) : ''),
            'city'   => isset($in['city']) ? self::display((string) $in['city']) : null,
            'postal' => $zip,
            'lat'    => self::coord($in['lat'] ?? null, -90, 90),
            'lng'    => self::coord($in['lng'] ?? null, -180, 180),
            'radius' => null,
        ];
    }

    private static function metro(array $in): ?array
    {
        $cbsa = preg_replace('/[^0-9]/', '', (string) ($in['cbsa'] ?? '')) ?? '';
        if ($cbsa !== '') {
            return [
                'type'   => 'metro',
                'key'    => 'cbsa:' . $cbsa,
                'name'   => trim((string) ($in['name'] ?? 'CBSA ' . $cbsa)),
                'city'   => null, 'postal' => null,
                'lat'    => self::coord($in['lat'] ?? null, -90, 90),
                'lng'    => self::coord($in['lng'] ?? null, -180, 180),
                'radius' => null,
            ];
        }
        $name  = trim((string) ($in['name'] ?? ''));
        $state = self::state((string) ($in['state'] ?? ''));
        if ($name === '' || $state === null) {
            return null;
        }
        return [
            'type'   => 'metro',
            'key'    => 'metro:' . self::slugWords($name) . ',' . $state,
            'name'   => self::display($name) . ', ' . strtoupper($state),
            'city'   => null, 'postal' => null,
            'lat'    => self::coord($in['lat'] ?? null, -90, 90),
            'lng'    => self::coord($in['lng'] ?? null, -180, 180),
            'radius' => null,
        ];
    }

    private static function radius(array $in): ?array
    {
        $lat = self::coord($in['lat'] ?? null, -90, 90);
        $lng = self::coord($in['lng'] ?? null, -180, 180);
        $mi  = $in['miles'] ?? null;
        if ($lat === null || $lng === null || ! is_numeric($mi) || (float) $mi <= 0) {
            return null;
        }
        $mi = round((float) $mi, 1);
        // 3dp ≈ 110m — fine enough for market identity without float noise.
        $key = sprintf('r:%.3f,%.3f,%.1f', $lat, $lng, $mi);
        return [
            'type'   => 'radius',
            'key'    => $key,
            'name'   => sprintf('%s mi around %.3f,%.3f', rtrim(rtrim(number_format($mi, 1), '0'), '.'), $lat, $lng),
            'city'   => isset($in['city']) ? self::display((string) $in['city']) : null,
            'postal' => null,
            'lat'    => $lat,
            'lng'    => $lng,
            'radius' => $mi,
        ];
    }

    private static function slugWords(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9\s-]/', '', $s) ?? '';
        $s = preg_replace('/[\s-]+/', '-', $s) ?? '';
        return trim($s, '-');
    }

    private static function display(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', $s) ?? '');
    }

    private static function state(string $s): ?string
    {
        $s = strtolower(trim($s));
        return preg_match('/^[a-z]{2}$/', $s) ? $s : null;
    }

    private static function coord($v, float $min, float $max): ?float
    {
        if (! is_numeric($v)) {
            return null;
        }
        $f = round((float) $v, 6);
        return ($f >= $min && $f <= $max) ? $f : null;
    }
}
