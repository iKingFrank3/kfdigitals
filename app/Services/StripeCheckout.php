<?php

namespace App\Services;

/**
 * Hosted vs embedded Stripe Checkout.
 *
 * STRIPE_EMBEDDED=false (env) switches every converted flow back to the
 * hosted redirect page without a deploy. The flag only changes ui_mode
 * and URLs — line items, metadata, and webhooks are identical either way.
 *
 * API 2026-09-30.endive: embedded mode is ui_mode='embedded_page'; the
 * session returns client_secret and the browser mounts it via
 * stripe.createEmbeddedCheckoutPage (see public/assets/js/embedded-checkout.js).
 */
class StripeCheckout
{
    /** On-site embedded checkout enabled? Default yes. */
    public static function embedded(): bool
    {
        // env() coerces 'true'/'false' to booleans — honor both shapes.
        $v = env('STRIPE_EMBEDDED', true);
        if (is_bool($v)) {
            return $v;
        }
        return ! in_array(strtolower((string) $v), ['0', 'false', 'no', 'off'], true);
    }

    /**
     * Convert a hosted-page Session::create param set for embedded mode:
     * success_url/cancel_url are forbidden there; Stripe redirects the
     * buyer to return_url ({CHECKOUT_SESSION_ID} is substituted) after
     * completion or a redirect-based payment-method auth.
     *
     * @param array  $params    Params as written for hosted mode.
     * @param string $returnUrl Absolute URL Stripe returns the buyer to.
     */
    public static function params(array $params, string $returnUrl): array
    {
        if (! self::embedded()) {
            return $params;
        }
        unset($params['success_url'], $params['cancel_url']);
        return $params + [
            'ui_mode'                => 'embedded_page',
            'return_url'             => $returnUrl,
            'integration_identifier' => 'kfd_checkout_0001',
        ];
    }

    /**
     * JSON payload handed to the browser.
     * Embedded → client_secret + publishable_key (mount in place).
     * Hosted   → checkout_url (redirect fallback / flag off).
     */
    public static function response(\Stripe\Checkout\Session $session): array
    {
        if (! self::embedded()) {
            return ['checkout_url' => $session->url];
        }
        return [
            'client_secret'   => $session->client_secret,
            'publishable_key' => (string) (env('STRIPE_PUBLISHABLE_KEY') ?: ''),
        ];
    }
}
