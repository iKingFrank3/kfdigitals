<?php
/**
 * Stripe Webhook Handler
 * Handles checkout.session.completed and payment_intent.succeeded events
 * Creates deferred subscriptions for care plans
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/stripe_config.php';
require_once __DIR__ . '/../assets/php/config.php';

// Set Stripe API key
\Stripe\Stripe::setApiKey(getStripeSecretKey());

// Webhook secret must come from the environment — no fallback. Running
// without it would silently skip signature verification.
$webhookSecret = $_ENV['STRIPE_WEBHOOK_SECRET'] ?? getenv('STRIPE_WEBHOOK_SECRET') ?: null;
if (! $webhookSecret) {
    http_response_code(500);
    error_log('Webhook Error: STRIPE_WEBHOOK_SECRET not configured — refusing to process');
    exit;
}

$payload = @file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $webhookSecret);
} catch (\UnexpectedValueException $e) {
    http_response_code(400);
    error_log('Webhook Error: Invalid payload');
    exit;
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    error_log('Webhook Error: Invalid signature');
    exit;
}

// Handle the event
switch ($event->type) {
    case 'checkout.session.completed':
        handleCheckoutCompleted($event->data->object);
        break;
        
    case 'payment_intent.succeeded':
        handlePaymentSucceeded($event->data->object);
        break;
        
    case 'customer.subscription.created':
        handleSubscriptionCreated($event->data->object);
        break;
        
    case 'customer.subscription.updated':
        handleSubscriptionUpdated($event->data->object);
        break;
        
    case 'customer.subscription.deleted':
        handleSubscriptionDeleted($event->data->object);
        break;
        
    default:
        error_log('Unhandled event type: ' . $event->type);
}

http_response_code(200);
echo json_encode(['received' => true]);

/**
 * Handle successful checkout session
 */
function handleCheckoutCompleted($session) {
    $metadata = $session->metadata;
    
    $templateId = $metadata->template_id ?? null;
    $carePlanId = $metadata->care_plan_id ?? null;
    $carePlanPriceId = $metadata->care_plan_price_id ?? null;
    $subscriptionStartDate = $metadata->subscription_start_date ?? null;
    $prospectId = $metadata->prospect_id ?? null;
    $customerId = $session->customer;
    
    if (!$templateId || !$carePlanId) {
        error_log('Webhook: Missing template or care plan ID');
        return;
    }
    
    // Record the template purchase
    recordTemplatePurchase($session, $templateId, $carePlanId, $prospectId);
    
    // Create deferred subscription for care plan
    if ($carePlanPriceId && $subscriptionStartDate && $customerId) {
        createDeferredSubscription($customerId, $carePlanPriceId, $subscriptionStartDate, $session->id);
    }
}

/**
 * Handle successful payment intent
 */
function handlePaymentSucceeded($paymentIntent) {
    $metadata = $paymentIntent->metadata;
    
    // Log successful payment
    error_log('Payment succeeded: ' . $paymentIntent->id);
    
    // Update purchase status if needed
    if (isset($metadata->prospect_id)) {
        updatePurchaseStatus($paymentIntent->id, 'completed');
    }
}

/**
 * Record template purchase in database
 */
function recordTemplatePurchase($session, $templateId, $carePlanId, $prospectId) {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($connection->connect_error) {
            error_log('DB connection error: ' . $connection->connect_error);
            return;
        }
        $connection->set_charset(DB_CHARSET);
        
        // Get template database ID from slug
        $templateDbId = getTemplateDbId($connection, $templateId);
        
        $stmt = $connection->prepare("
            INSERT INTO template_purchases 
            (prospect_id, template_id, care_plan_type, stripe_session_id, stripe_customer_id, 
             amount_paid, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'completed', NOW())
        ");
        
        if ($stmt) {
            $amountPaid = $session->amount_total / 100; // Convert from cents
            $customerId = $session->customer;
            $sessionId = $session->id;
            
            $stmt->bind_param("iisssd", 
                $prospectId, 
                $templateDbId, 
                $carePlanId, 
                $sessionId, 
                $customerId, 
                $amountPaid
            );
            $stmt->execute();
            $stmt->close();
        }
        
        // Update lead payment status (prospectId is now prospects.id, need to resolve leads.id)
        $stmt = $connection->prepare("
            UPDATE leads l
            JOIN prospects pr ON l.id = pr.leads_id
            SET l.stripe_customer_id = ?, l.payment_status = 'paid', l.paid_at = NOW(),
                l.template_purchased = ?, l.care_plan = ?, l.lead_status = 'won'
            WHERE pr.id = ?
        ");
        if ($stmt) {
            $stmt->bind_param("sssi", $session->customer, $templateId, $carePlanId, $prospectId);
            $stmt->execute();
            $stmt->close();
        }
        
        // Create signup token for post-payment account creation
        createSignupToken($connection, $session, $prospectId, $templateId, $carePlanId);
        
        $connection->close();
        
    } catch (Exception $e) {
        error_log('Error recording purchase: ' . $e->getMessage());
    }
}

/**
 * Create signup token and send email to customer
 */
function createSignupToken($connection, $session, $prospectId, $templateId, $carePlanId) {
    try {
        // Get lead info (prospectId is now prospects.id)
        $stmt = $connection->prepare("
            SELECT l.email, l.business_name 
            FROM leads l 
            JOIN prospects pr ON l.id = pr.leads_id 
            WHERE pr.id = ?
        ");
        $stmt->bind_param("i", $prospectId);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($email, $businessName);
        $stmt->fetch();
        $stmt->close();
        
        if (!$email) {
            error_log('No email found for prospect: ' . $prospectId);
            return;
        }
        
        // Generate unique token
        $token = bin2hex(random_bytes(32));
        $amountPaid = $session->amount_total / 100;
        $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        // Insert signup token
        $stmt = $connection->prepare("
            INSERT INTO paid_signups 
            (lead_id, signup_token, email, business_name, template_type, care_plan, 
             amount_paid, stripe_session_id, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isssssdss", 
            $prospectId, $token, $email, $businessName, $templateId, 
            $carePlanId, $amountPaid, $session->id, $expiresAt
        );
        $stmt->execute();
        $stmt->close();
        
        // Send signup email
        sendSignupEmail($email, $businessName, $token, $templateId, $carePlanId);
        
        error_log('Created signup token for: ' . $email);
        
    } catch (Exception $e) {
        error_log('Error creating signup token: ' . $e->getMessage());
    }
}

/**
 * Send signup email to customer
 */
function sendSignupEmail($email, $businessName, $token, $templateType, $carePlan) {
    $signupUrl = "https://sales.kfdigitals.com/signup?token=" . $token;
    
    $subject = "Complete Your KF Digitals Account Setup";
    $headers = "From: KF Digitals <noreply@kfdigitals.com>\r\n";
    $headers .= "Reply-To: support@kfdigitals.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h1 style='color: #6366f1;'>Welcome to KF Digitals!</h1>
            <p>Hi {$businessName},</p>
            <p>Thank you for your purchase! Your payment has been confirmed.</p>
            <p><strong>Your Order:</strong></p>
            <ul>
                <li>Template: " . ucfirst(str_replace('-', ' ', $templateType)) . "</li>
                <li>Care Plan: " . ucfirst($carePlan) . "</li>
            </ul>
            <p>To access your website dashboard, please complete your account setup:</p>
            <p style='text-align: center; margin: 30px 0;'>
                <a href='{$signupUrl}' style='background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold;'>
                    Complete Account Setup
                </a>
            </p>
            <p style='color: #666; font-size: 14px;'>This link expires in 7 days. If you have any questions, reply to this email.</p>
            <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
            <p style='color: #999; font-size: 12px;'>KF Digitals - Professional Website Solutions</p>
        </div>
    </body>
    </html>";
    
    mail($email, $subject, $body, $headers);
}

/**
 * Get template database ID from slug
 */
function getTemplateDbId($connection, $templateSlug) {
    $templateMap = [
        'landing-page' => 1,
        'full-website' => 2,
        'full-website-marie' => 2
    ];
    
    return $templateMap[$templateSlug] ?? 1;
}

/**
 * Create deferred subscription for care plan
 */
function createDeferredSubscription($customerId, $priceId, $startDate, $sessionId) {
    try {
        $subscription = \Stripe\Subscription::create([
            'customer' => $customerId,
            'items' => [
                ['price' => $priceId]
            ],
            'billing_cycle_anchor' => $startDate,
            'proration_behavior' => 'none',
            'metadata' => [
                'checkout_session_id' => $sessionId,
                'type' => 'care_plan'
            ]
        ]);
        
        error_log('Created deferred subscription: ' . $subscription->id);
        
        // Record subscription in database
        recordSubscription($subscription, $sessionId);
        
    } catch (\Stripe\Exception\ApiErrorException $e) {
        error_log('Error creating subscription: ' . $e->getMessage());
    }
}

/**
 * Record subscription in database
 */
function recordSubscription($subscription, $sessionId) {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($connection->connect_error) {
            return;
        }
        $connection->set_charset(DB_CHARSET);
        
        // Update template_purchases with subscription info
        $stmt = $connection->prepare("
            UPDATE template_purchases 
            SET care_plan_stripe_subscription_id = ?,
                care_plan_status = 'scheduled'
            WHERE stripe_session_id = ?
        ");
        
        if ($stmt) {
            $subscriptionId = $subscription->id;
            $stmt->bind_param("ss", $subscriptionId, $sessionId);
            $stmt->execute();
            $stmt->close();
        }
        
        $connection->close();
        
    } catch (Exception $e) {
        error_log('Error recording subscription: ' . $e->getMessage());
    }
}

/**
 * Handle subscription created event
 */
function handleSubscriptionCreated($subscription) {
    error_log('Subscription created: ' . $subscription->id);
}

/**
 * Handle subscription updated event
 */
function handleSubscriptionUpdated($subscription) {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($connection->connect_error) {
            return;
        }
        $connection->set_charset(DB_CHARSET);
        
        $status = $subscription->status;
        $subscriptionId = $subscription->id;
        
        $stmt = $connection->prepare("
            UPDATE template_purchases 
            SET care_plan_status = ?
            WHERE care_plan_stripe_subscription_id = ?
        ");
        
        if ($stmt) {
            $stmt->bind_param("ss", $status, $subscriptionId);
            $stmt->execute();
            $stmt->close();
        }
        
        $connection->close();
        
    } catch (Exception $e) {
        error_log('Error updating subscription status: ' . $e->getMessage());
    }
}

/**
 * Handle subscription deleted event
 */
function handleSubscriptionDeleted($subscription) {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($connection->connect_error) {
            return;
        }
        $connection->set_charset(DB_CHARSET);
        
        $subscriptionId = $subscription->id;
        
        $stmt = $connection->prepare("
            UPDATE template_purchases 
            SET care_plan_status = 'cancelled'
            WHERE care_plan_stripe_subscription_id = ?
        ");
        
        if ($stmt) {
            $stmt->bind_param("s", $subscriptionId);
            $stmt->execute();
            $stmt->close();
        }
        
        $connection->close();
        
    } catch (Exception $e) {
        error_log('Error handling subscription deletion: ' . $e->getMessage());
    }
}

/**
 * Update purchase status
 */
function updatePurchaseStatus($paymentIntentId, $status) {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($connection->connect_error) {
            return;
        }
        $connection->set_charset(DB_CHARSET);
        
        $stmt = $connection->prepare("
            UPDATE template_purchases 
            SET status = ?
            WHERE stripe_payment_intent_id = ?
        ");
        
        if ($stmt) {
            $stmt->bind_param("ss", $status, $paymentIntentId);
            $stmt->execute();
            $stmt->close();
        }
        
        $connection->close();
        
    } catch (Exception $e) {
        error_log('Error updating purchase status: ' . $e->getMessage());
    }
}
