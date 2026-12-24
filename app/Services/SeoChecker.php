<?php

namespace App\Services;

/**
 * Honest SEO-basics checklist.
 *
 * Rules of the road:
 *  - Binary pass/fail checks against what the site WILL render or emit —
 *    never a fabricated score, never a ranking prediction.
 *  - Every failing check carries a concrete next step a non-technical
 *    owner can act on.
 *  - Checks measure effective output: an automatic fallback that produces
 *    a real title counts as a pass, because Google sees the real thing.
 *
 * Pure function of the content document — trivially testable, reused by
 * the customer portal editor and the scoped staff editor.
 */
class SeoChecker
{
    /**
     * @return array{done:int,total:int,items:array<int,array{id:string,label:string,pass:bool,next:string}>}
     */
    public static function check(array $c): array
    {
        $brand    = (array) ($c['brand'] ?? []);
        $seo      = (array) ($c['seo'] ?? []);
        $hero     = (array) ($c['hero'] ?? []);
        $biz      = trim((string) ($brand['name'] ?? ''));
        $city     = trim((string) ($brand['city'] ?? ''));
        $tagline  = trim((string) ($brand['tagline'] ?? ''));
        $services = (array) ($c['services']['items'] ?? []);
        $svcNames = [];
        $priced   = 0;
        foreach ($services as $it) {
            if (! is_array($it)) {
                continue;
            }
            $t = trim((string) ($it['title'] ?? ''));
            if ($t !== '') {
                $svcNames[] = $t;
            }
            if (trim((string) ($it['price'] ?? '')) !== '') {
                $priced++;
            }
        }

        $items = [];

        // 1. Homepage title — effective chain mirrors TemplateRenderer::pageTitle.
        $effTitle = trim((string) ($seo['pages']['']['title'] ?? '')) ?: trim((string) ($seo['title'] ?? ''));
        if ($effTitle === '') {
            $first    = $svcNames[0] ?? '';
            $effTitle = ($first !== '' && $city !== '') ? "{$first} in {$city} — {$biz}" : $biz;
        }
        $tlen = mb_strlen($effTitle);
        $items[] = self::item(
            'title',
            'Homepage title',
            $effTitle !== '' && $tlen >= 25 && $tlen <= 65,
            $tlen > 65
                ? 'Your title is ' . $tlen . ' characters — Google truncates around 60. Shorten it in this panel.'
                : 'Write a homepage title like "Main service in City — Business name" in this panel.'
        );

        // 2. Meta description — effective chain mirrors pageDescription().
        $effDesc = trim((string) ($seo['pages']['']['description'] ?? ''))
            ?: trim((string) ($seo['description'] ?? ''))
            ?: $tagline;
        $dlen = mb_strlen($effDesc);
        $items[] = self::item(
            'description',
            'Meta description',
            $dlen >= 70 && $dlen <= 165,
            $dlen > 165
                ? 'Your description is ' . $dlen . ' characters — Google truncates around 160. Trim it in this panel.'
                : 'Write one honest sentence (120–160 characters) about what you do and where.'
        );

        // 3. Headline says what/where — hero headline mentions the city or a service.
        $headline = mb_strtolower(trim((string) ($hero['headline'] ?? '')));
        $cityCore = mb_strtolower(trim((string) preg_split('/,/', $city)[0]));
        $hit      = false;
        if ($headline !== '' && $cityCore !== '' && str_contains($headline, $cityCore)) {
            $hit = true;
        }
        if (! $hit && $headline !== '') {
            foreach ($svcNames as $t) {
                if (str_contains($headline, mb_strtolower($t))) {
                    $hit = true;
                    break;
                }
            }
        }
        $items[] = self::item(
            'headline',
            'Headline says what or where',
            $hit,
            'Work your main service or your city into the big headline — e.g. "Drain repair in Austin".'
        );

        // 4. NAP — name, phone and a location customers can verify.
        $hasLoc = trim((string) ($brand['address'] ?? '')) !== '' || $city !== '';
        $items[] = self::item(
            'nap',
            'Name, phone & location',
            $biz !== '' && trim((string) ($brand['phone'] ?? '')) !== '' && $hasLoc,
            'Fill in phone, address and city in Brand & look — and keep them identical to your Google Business Profile.'
        );

        // 5. Prices on services.
        $items[] = self::item(
            'prices',
            'Services show prices',
            $priced > 0,
            'Add a price or "from $X" to at least one service — pricing info wins clicks in local results.'
        );

        // 6. Alt text on every image that exists.
        $missing = [];
        if (trim((string) ($hero['image'] ?? '')) !== '' && trim((string) ($hero['image_alt'] ?? '')) === '') {
            $missing[] = 'hero photo';
        }
        $about = (array) ($c['about'] ?? []);
        if (trim((string) ($about['image'] ?? '')) !== '' && trim((string) ($about['image_alt'] ?? '')) === '') {
            $missing[] = 'about photo';
        }
        $galN = 0;
        foreach ((array) ($c['gallery']['items'] ?? []) as $gi) {
            if (is_array($gi) && trim((string) ($gi['image'] ?? '')) !== '' && trim((string) ($gi['alt'] ?? '')) === '') {
                $galN++;
            }
        }
        if ($galN > 0) {
            $missing[] = $galN . ' gallery ' . ($galN === 1 ? 'photo' : 'photos');
        }
        $items[] = self::item(
            'alt',
            'Photos have alt text',
            $missing === [],
            'Describe the photo in the alt text field for: ' . implode(', ', $missing) . '.'
        );

        // 7. Search Console verification.
        $items[] = self::item(
            'gsc',
            'Search Console verified',
            trim((string) ($seo['gsc_verification'] ?? '')) !== '',
            'Create a free Search Console property, copy the verification code and paste it under Google tools.'
        );

        // 8. Analytics.
        $items[] = self::item(
            'ga4',
            'Analytics installed',
            trim((string) ($seo['ga4_id'] ?? '')) !== '',
            'Create a free GA4 property and paste its G-XXXXXXX ID under Google tools.'
        );

        // 9. Social share image (og_image falls back to the hero image at render).
        $items[] = self::item(
            'og',
            'Social share image',
            trim((string) ($seo['og_image'] ?? '')) !== '' || trim((string) ($hero['image'] ?? '')) !== '',
            'Set a share image in this panel — or upload a hero photo, which is used automatically.'
        );

        // 10. Google Business Profile linked.
        $items[] = self::item(
            'gbp',
            'Google Business Profile linked',
            trim((string) ($brand['google_profile'] ?? '')) !== '',
            'Claim your free Business Profile at google.com/business and paste its link in Brand & look.'
        );

        $done = 0;
        foreach ($items as $it) {
            $done += $it['pass'] ? 1 : 0;
        }
        return ['done' => $done, 'total' => count($items), 'items' => $items];
    }

    /** @return array{id:string,label:string,pass:bool,next:string} */
    private static function item(string $id, string $label, bool $pass, string $next): array
    {
        return ['id' => $id, 'label' => $label, 'pass' => $pass, 'next' => $pass ? '' : $next];
    }
}
