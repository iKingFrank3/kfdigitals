<?php
/**
 * KF Digitals — Stripe Connect Configuration
 * Used for e-commerce vendor payouts via Stripe Connect (Standard accounts).
 */

require_once __DIR__ . '/stripe_config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

// Stripe Connect OAuth
define('STRIPE_CONNECT_CLIENT_ID', $_ENV['STRIPE_CONNECT_CLIENT_ID'] ?? getenv('STRIPE_CONNECT_CLIENT_ID') ?: '');
define('STRIPE_OAUTH_REDIRECT_URI', $_ENV['STRIPE_OAUTH_REDIRECT_URI'] ?? getenv('STRIPE_OAUTH_REDIRECT_URI') ?: 'https://kfdigitals.com/assets/php/stripe_oauth_callback.php');

// Platform fee percentage (applied on connected-account transactions)
define('PLATFORM_FEE_PERCENTAGE', (float) ($_ENV['PLATFORM_FEE_PERCENTAGE'] ?? getenv('PLATFORM_FEE_PERCENTAGE') ?: 3.0));

\Stripe\Stripe::setApiKey(getStripeSecretKey());
