<?php

namespace App\Services;

/**
 * Funnel measurement tags — a stable browser session id and the
 * builder variant, read from cookies. Minting the session cookie is
 * lazy: the first server-side event insert for a visitor sets it.
 */
class SessionTag
{
    /** Stable per-browser id (kf_sid cookie, minted on first event). */
    public static function id(): ?string
    {
        $sid = service('request')->getCookie('kf_sid');
        if (! is_string($sid) || $sid === '') {
            $sid = bin2hex(random_bytes(12));
            service('response')->setCookie('kf_sid', $sid, YEAR);
        }
        return $sid;
    }

    /** Builder variant the visitor is assigned to (legacy|express). */
    public static function variant(): ?string
    {
        $v = service('request')->getCookie('kf_variant');
        return is_string($v) && $v !== '' ? $v : null;
    }
}
