<?php
/**
 * KF Digitals - Stripe Configuration (public_html)
 * Mirrors the sales portal stripe_config but adds hosting plan and add-on price IDs
 * used for in-dashboard upgrades / add-on purchases.
 *
 * IMPORTANT: Never expose the secret key to the browser.
 * All checkout session creation must happen server-side only.
 */

// ─── Template / One-Time Purchase Price IDs ─────────────────────────────────
const STRIPE_TEMPLATE_PRICES = [
    'landing-page'  => 'price_1Sm03oGhSQCacuRelLqKHMfm', // Landing Page ($297)
    'full-website'  => 'price_1Sm02jGhSQCacuRex0E5C5I6', // Full Website ($547)
];

// ─── Hosting & Maintenance Plan Price IDs (recurring monthly) ────────────────
// ⚠ LEGACY MODEL — superseded by hosting_plans starter/business/pro
// ($0/$29/$59) in the current funnel. Essential/Growth/Pro $47/$147/$297 and
// the add-on IDs below are NOT the live catalog. Kept for legacy endpoints only.
const STRIPE_CARE_PLAN_PRICES = [
    'essential' => 'price_1SeeaBGhSQCacuRe4fDGDWk3', // Essential  $47/mo
    'growth'    => 'price_1SeebKGhSQCacuRe4riRKHql', // Growth    $147/mo
    'pro'       => 'price_1Seec9GhSQCacuReQHZRp2EZ', // Pro       $297/mo
];

// ─── Add-On Price IDs ────────────────────────────────────────────────────────
// ⚠️  Replace any placeholder values with real Stripe price IDs before going live.
const STRIPE_ADDON_PRICES = [
    'chatbot'          => 'price_1TGQfZGhSQCacuRei1XkXqcW',   // Website Chatbot      $67/mo  ⚠️ placeholder
    'ecommerce'        => 'price_1TGQfuGhSQCacuRezaqHxV26', // E-Commerce Section   $27/mo  ⚠️ placeholder
    'web-consultation' => 'price_1TGQgWGhSQCacuRezT6aUOSH',       // Web Consultation     $97 one-time ⚠️ placeholder
    'web-setup-fee'    => 'price_1TGQiHGhSQCacuReV2aqavLs',         // Web Setup Fee        $37 one-time ⚠️ placeholder
];

// ─── Success / Cancel URLs for in-dashboard checkouts ────────────────────────
const CHECKOUT_SUCCESS_URL = 'https://kfdigitals.com/account?checkout=success&session_id={CHECKOUT_SESSION_ID}';
const CHECKOUT_CANCEL_URL  = 'https://kfdigitals.com/account?checkout=cancel';

// ─── Key helpers ──────────────────────────────────────────────────────────────
function getStripePublishableKey(): string {
    return $_ENV['STRIPE_PUBLISHABLE_KEY']
        ?? getenv('STRIPE_PUBLISHABLE_KEY')
        ?: '';
}

function getStripeSecretKey(): string {
    $key = $_ENV['STRIPE_SECRET_KEY'] ?? getenv('STRIPE_SECRET_KEY');
    if (!$key) {
        // Fallback — prefer setting STRIPE_SECRET_KEY in server environment
        $key = '';
    }
    return $key;
}

function getCarePlanPriceId(string $planSlug): ?string {
    return STRIPE_CARE_PLAN_PRICES[$planSlug] ?? null;
}

function getAddonPriceId(string $addonSlug): ?string {
    return STRIPE_ADDON_PRICES[$addonSlug] ?? null;
}

function isValidCarePlanSlug(string $slug): bool {
    return isset(STRIPE_CARE_PLAN_PRICES[$slug]);
}

function isValidAddonSlug(string $slug): bool {
    return isset(STRIPE_ADDON_PRICES[$slug]);
}

/**
 * Returns human-readable plan details used in the subscription modal.
 */
function getCarePlanDetails(): array {
    return [
        'essential' => [
            'name'     => 'Essential',
            'price'    => 47,
            'features' => ['Professional hosting', 'SSL certificate', 'Monthly backups', 'Basic support'],
        ],
        'growth' => [
            'name'     => 'Growth',
            'price'    => 147,
            'features' => ['Everything in Essential', 'AI Chatbot/Assistant', 'Priority Support (24hr)', 'Analytics Dashboard'],
        ],
        'pro' => [
            'name'     => 'Pro',
            'price'    => 297,
            'features' => ['Everything in Growth', 'Unlimited Template Access', 'Change Layout Anytime', '24/7 Priority Support'],
        ],
    ];
}
