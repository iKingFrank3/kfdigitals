<?php

namespace App\Services;

/**
 * Signed one-click unsubscribe links for funnel/marketing email.
 *
 *   $t = new UnsubscribeToken();
 *   $link = $t->link('lead@example.com');          // absolute URL
 *   $t->verify('lead@example.com', $sig);          // bool
 *
 * The signature is an HMAC of the normalized email — no database token to
 * store or expire, and the email cannot be tampered with.
 */
class UnsubscribeToken
{
    /** Absolute unsubscribe URL for an email address. */
    public function link(string $email): string
    {
        $email = $this->normalize($email);
        return rtrim((string) env('app.baseURL'), '/')
            . '/unsubscribe?e=' . rawurlencode($email)
            . '&s=' . $this->signature($email);
    }

    /** Whether $sig is a valid signature for $email. */
    public function verify(string $email, string $sig): bool
    {
        $sig = trim($sig);
        if ($email === '' || $sig === '') {
            return false;
        }
        return hash_equals($this->signature($this->normalize($email)), $sig);
    }

    private function signature(string $email): string
    {
        return substr(hash_hmac('sha256', $email, $this->key()), 0, 32);
    }

    private function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    private function key(): string
    {
        return (string) (env('encryption.key')
            ?: (config('Encryption')->key ?? '')
            ?: ('kfd-unsub-' . env('app.baseURL')));
    }
}
