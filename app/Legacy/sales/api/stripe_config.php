<?php
/**
 * Stripe Configuration
 * Replace the placeholder price IDs below with your actual Stripe price IDs from your product catalog
 */

// Template Price IDs (One-time payments)
const STRIPE_TEMPLATE_PRICES = [
    'landing-page' => 'price_1Sm03oGhSQCacuRelLqKHMfm', // Landing Page ($297)
    'full-website' => 'price_1Sm02jGhSQCacuRex0E5C5I6', // Full Website ($547)
    'full-website-marie' => 'price_1Sm02jGhSQCacuRex0E5C5I6' // Special pricing for Marie Allen ($427)
];

// AI Chatbot Add-on Price ID (Recurring monthly subscription - $67/month)
const STRIPE_CHATBOT_PRICE = 'price_chatbot_monthly_67'; // Replace with your actual Stripe chatbot price ID

// Care Plan Price IDs (Recurring monthly subscriptions)
const STRIPE_CARE_PLAN_PRICES = [
    'essential' => 'price_1SeeaBGhSQCacuRe4fDGDWk3', // Replace with your Essential plan price ID ($47/month)
    'growth' => 'price_1SeebKGhSQCacuRe4riRKHql',    // Replace with your Growth plan price ID ($147/month)
    'pro' => 'price_1Seec9GhSQCacuReQHZRp2EZ'        // Replace with your Pro plan price ID ($297/month)
];

// Success and Cancel URLs (update with your actual domain)
const CHECKOUT_SUCCESS_URL = 'https://sales.kfdigitals.com/success?session_id={CHECKOUT_SESSION_ID}';
const CHECKOUT_CANCEL_URL = 'https://sales.kfdigitals.com/cancel';

/**
 * Get Stripe API keys from environment variables
 */
function getStripePublishableKey() {
    return $_ENV['STRIPE_PUBLISHABLE_KEY'] ?? '';
}

function getStripeSecretKey() {
    return $_ENV['STRIPE_SECRET_KEY'] ?? '';
}

/**
 * Get template price ID by template ID
 */
function getTemplatePriceId($templateId) {
    return STRIPE_TEMPLATE_PRICES[$templateId] ?? null;
}

/**
 * Get chatbot add-on price ID
 */
function getChatbotPriceId() {
    return STRIPE_CHATBOT_PRICE;
}

/**
 * Get care plan price ID by care plan ID
 */
function getCarePlanPriceId($carePlanId) {
    return STRIPE_CARE_PLAN_PRICES[$carePlanId] ?? null;
}

/**
 * Validate if template ID exists
 */
function isValidTemplateId($templateId) {
    return array_key_exists($templateId, STRIPE_TEMPLATE_PRICES);
}

/**
 * Get chatbot subscription details
 */
function getChatbotDetails() {
    return [
        'name' => 'AI Chatbot Add-on',
        'price' => 67,
        'description' => 'AI-powered chatbot for your website - monthly subscription'
    ];
}

/**
 * Validate if care plan ID exists
 */
function isValidCarePlanId($carePlanId) {
    return array_key_exists($carePlanId, STRIPE_CARE_PLAN_PRICES);
}

/**
 * Calculate subscription start date (1 month from purchase)
 */
function getCarePlanStartDate() {
    return strtotime('+1 month');
}

/**
 * Get care plan details including deferred start messaging
 */
function getCarePlanDetails($carePlanId) {
    $carePlanData = [
        'essential' => [
            'name' => 'Essential Care Plan', 
            'price' => 47,
            'description' => 'Monthly maintenance starting 1 month after purchase'
        ],
        'growth' => [
            'name' => 'Growth Care Plan', 
            'price' => 147,
            'description' => 'Enhanced monthly support starting 1 month after purchase'
        ],
        'pro' => [
            'name' => 'Pro Care Plan', 
            'price' => 297,
            'description' => 'Premium monthly maintenance starting 1 month after purchase'
        ]
    ];
    
    return $carePlanData[$carePlanId] ?? null;
}
?>
