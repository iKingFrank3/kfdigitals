<?php

namespace App\Templates;

/**
 * View helpers for section partials (app/Templates/Sections/**).
 * Partials receive $S — the renderer context:
 *   $S['c'] content · $S['data'] this section's array · $S['manifest']
 *   $S['palette'] · $S['features'] · $S['preview'] · $S['page']
 *   $S['url'](slug) · $S['params'] · $S['index']
 */
class Section
{
    /** @var callable(string):string|null renderer-supplied URL rewriter */
    private static $linkResolver = null;

    /** @var bool|null booking feature on for this render (null = off) */
    private static $bookingOn = null;

    /** Per-render flag — book-labelled CTAs open the modal when on,
     *  fall back to #contact when off. Reset each context build. */
    public static function setBooking(bool $on): void
    {
        self::$bookingOn = $on;
    }

    /**
     * TemplateRenderer installs a per-render URL resolver so user-entered
     * links (/{page-slug}, #cross-page-anchor) work in preview AND live
     * mode. Static because partials call Section::link() directly; the
     * resolver is reset at the start of every context build so a preview
     * render can never leak its ?page= form into a later live render.
     */
    public static function setLinkResolver(?callable $resolve): void
    {
        self::$linkResolver = $resolve;
    }

    private static function resolveUrl(string $url): string
    {
        if (self::$linkResolver === null || $url === '') {
            return $url;
        }
        $r = call_user_func(self::$linkResolver, $url);
        return is_string($r) && $r !== '' ? $r : $url;
    }

    /** Escape for HTML. */
    public static function h(mixed $v): string
    {
        return esc((string) ($v ?? ''), 'html');
    }

    /** Escaped value of data.key (or nested 'a.b' path). */
    public static function v(array $data, string $path, string $default = ''): string
    {
        return self::h(Schema::get($data, $path, $default));
    }

    /** Raw value of data.key. */
    public static function raw(array $data, string $path, mixed $default = null): mixed
    {
        return Schema::get($data, $path, $default);
    }

    /** data-bind attribute — marks where a schema path renders (drift guard + preview patching). */
    public static function bind(string $path): string
    {
        return ' data-bind="' . esc($path, 'attr') . '"';
    }

    /** A schema-driven link: label + href (safe). Renders nothing without a label. */
    public static function link(?array $cta, string $path, string $class, string $fallbackUrl = ''): string
    {
        $label = trim((string) ($cta['label'] ?? ''));
        if ($label === '') {
            return '';
        }
        $raw = Schema::safeUrl((string) ($cta['url'] ?? '')) ?: $fallbackUrl;
        $url = self::resolveUrl($raw);
        // Book-ish CTAs: booking feature on → open the slot-picker modal
        // (the entered URL — e.g. an external StyleSeat link — is ignored).
        // Off → scroll to contact instead of a dead modal trigger.
        $book = $raw === '#book' || preg_match('/\b(book|appointment|schedule|reserv)/i', $label) === 1;
        if ($book && self::$bookingOn) {
            $url = '#book';
        } elseif ($book && self::$bookingOn === false) {
            $url  = '#contact';
            $book = false;
        }
        return '<a class="' . esc($class, 'attr') . '" href="' . esc($url, 'attr') . '"'
            . ($book ? ' data-t-book' : '')
            . self::bind($path . '.label') . '>'
            . self::h($label) . '</a>';
    }

    /** tel: link for a phone number (renders the formatted number). */
    public static function tel(?string $phone, string $class, string $bind = 'brand.phone'): string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return '';
        }
        $dial = preg_replace('/[^0-9+]/', '', $phone);
        return '<a class="' . esc($class, 'attr') . '" href="tel:' . esc($dial, 'attr') . '"' . self::bind($bind) . '>'
            . self::h($phone) . '</a>';
    }

    /** mailto: link. */
    public static function mailto(?string $email, string $class, string $bind = 'brand.email'): string
    {
        $email = trim((string) $email);
        if ($email === '') {
            return '';
        }
        return '<a class="' . esc($class, 'attr') . '" href="mailto:' . esc($email, 'attr') . '"' . self::bind($bind) . '>'
            . self::h($email) . '</a>';
    }

    /** Icon glyph for a schema icon key. */
    public static function icon(?string $key): string
    {
        return Schema::ICONS[$key] ?? Schema::ICONS['check'];
    }

    /** ★ rating glyphs (1–5). */
    public static function stars(mixed $rating): string
    {
        $n = max(0, min(5, (int) $rating));
        return '<span class="t-stars" aria-label="' . $n . ' out of 5 stars">'
            . str_repeat('★', $n) . '<span class="t-stars-off">' . str_repeat('★', 5 - $n) . '</span></span>';
    }

    /** <img> with lazy loading + alt, or ''. */
    public static function img(?string $src, string $alt, string $class = '', string $bind = ''): string
    {
        $src = trim((string) $src);
        if ($src === '') {
            return '';
        }
        $cls = $class !== '' ? ' class="' . esc($class, 'attr') . '"' : '';
        $b   = $bind !== '' ? self::bind($bind) : '';
        return '<img src="' . esc($src, 'attr') . '" alt="' . self::h($alt) . '" loading="lazy"' . $cls . $b . '>';
    }

    /** Multi-line text → paragraphs. */
    public static function paras(?string $text): string
    {
        $out = '';
        foreach (preg_split('/\n{2,}/', trim((string) $text)) ?: [] as $p) {
            $p = trim($p);
            if ($p !== '') {
                $out .= '<p>' . nl2br(self::h($p)) . '</p>';
            }
        }
        return $out;
    }

    /** Slugify a service title for /services/{slug} links. */
    public static function slugify(string $title): string
    {
        $s = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($title)));
        return trim($s, '-') ?: 'service';
    }
}
