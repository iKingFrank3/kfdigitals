<?php
/**
 * Sales Portal - Public Shop API
 * Serves a site owner's store products and processes Stripe Checkout orders
 * into the owner's Stripe Connect account (platform fee applied).
 * Called internally by index.php for /api/shop/* requests.
 *
 * Endpoints:
 *   GET  /api/shop/products?user_id=
 *   POST /api/shop/checkout           {items:[{product_id,quantity}], customer_*, shipping_address}
 *   GET  /api/shop/order?session_id=  (order lookup after Stripe redirect)
 *   POST /api/shop/webhook            (Stripe webhook for completed orders)
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../assets/php/config.php';

header('Content-Type: application/json');

function shop_db() {
    $c = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($c->connect_error) { return null; }
    $c->set_charset(DB_CHARSET);
    return $c;
}

function shop_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function shop_stripe_key() {
    return $_ENV['STRIPE_SECRET_KEY'] ?? getenv('STRIPE_SECRET_KEY') ?: '';
}

$uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$resource = preg_replace('#^api/shop/?#', '', $uri);
$resource = trim($resource, '/');

$conn = shop_db();
if (!$conn) {
    shop_json(['success' => false, 'message' => 'Service unavailable'], 503);
}

// ---------------------------------------------------------------- products --
if ($resource === 'products') {
    $userId = (int) ($_GET['user_id'] ?? 0);
    if ($userId <= 0) {
        // SHOP_DATA is embedded by the template; fall back to referer-less denial.
        shop_json(['success' => false, 'message' => 'user_id required'], 400);
    }
    // Only serve when the ecommerce add-on is active.
    $q = $conn->prepare("SELECT COUNT(*) FROM user_addons ua JOIN addons a ON ua.addon_id = a.id WHERE ua.user_id = ? AND a.slug = 'ecommerce' AND ua.status = 'active'");
    $q->bind_param('i', $userId);
    $q->execute();
    $q->bind_result($hasShop);
    $q->fetch();
    $q->close();
    if (!$hasShop) {
        shop_json(['success' => false, 'message' => 'Shop not enabled'], 403);
    }

    $q = $conn->prepare("SELECT id, name, description, price, sale_price, product_type, images, sku,
                                stock_quantity, track_inventory, weight
                         FROM store_products WHERE user_id = ? AND is_active = 1 ORDER BY created_at DESC");
    $q->bind_param('i', $userId);
    $q->execute();
    $meta = $q->result_metadata();
    $row = [];
    $fields = [];
    while ($f = $meta->fetch_field()) { $row[$f->name] = null; $fields[] = &$row[$f->name]; }
    $q->store_result();
    call_user_func_array([$q, 'bind_result'], $fields);
    $products = [];
    while ($q->fetch()) {
        $r = [];
        foreach ($row as $k => $v) { $r[$k] = $v; }
        $r['images'] = json_decode($r['images'] ?? '[]', true) ?: [];
        $products[] = $r;
    }
    $q->close();

    $s = $conn->prepare("SELECT store_name, currency, shipping_flat_rate, free_shipping_threshold FROM store_settings WHERE user_id = ? LIMIT 1");
    $s->bind_param('i', $userId);
    $s->execute();
    $meta = $s->result_metadata();
    $sr = [];
    $sf = [];
    while ($f = $meta->fetch_field()) { $sr[$f->name] = null; $sf[] = &$sr[$f->name]; }
    $s->store_result();
    call_user_func_array([$s, 'bind_result'], $sf);
    $settings = $s->fetch() ? $sr : null;
    $s->close();

    shop_json(['success' => true, 'products' => $products, 'settings' => $settings]);
}

// ---------------------------------------------------------------- checkout --
if ($resource === 'checkout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        shop_json(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input) || empty($input['items']) || !is_array($input['items'])) {
        shop_json(['success' => false, 'message' => 'Cart is empty'], 400);
    }

    $userId = (int) ($input['user_id'] ?? 0);
    // Template embeds user_id in SHOP_DATA and includes it in cart payload meta;
    // if absent, derive from the site host's published user (sales portal pages are /<username>).
    if ($userId <= 0) {
        $userId = (int) ($input['items'][0]['user_id'] ?? 0);
    }
    if ($userId <= 0) {
        shop_json(['success' => false, 'message' => 'Store owner not identified'], 400);
    }

    // Fetch owner's connect account
    $q = $conn->prepare("SELECT stripe_account_id, stripe_charges_enabled FROM users WHERE id = ? AND is_active = 1 LIMIT 1");
    $q->bind_param('i', $userId);
    $q->execute();
    $q->bind_result($acct, $chargesOn);
    $hasOwner = $q->fetch();
    $q->close();
    if (!$hasOwner || !$acct || !$chargesOn) {
        shop_json(['success' => false, 'message' => 'This store is not accepting payments yet.'], 400);
    }

    // Validate items against real prices server-side.
    $lineItems = [];
    $orderItems = [];
    $totalCents = 0;
    foreach ($input['items'] as $item) {
        $pid  = (int) ($item['product_id'] ?? $item['id'] ?? 0);
        $qty  = max(1, min(99, (int) ($item['quantity'] ?? 1)));
        if ($pid <= 0) { continue; }
        $p = $conn->prepare("SELECT id, name, price, sale_price, product_type, stock_quantity, track_inventory, is_active FROM store_products WHERE id = ? AND user_id = ? LIMIT 1");
        $p->bind_param('ii', $pid, $userId);
        $p->execute();
        $p->bind_result($pId, $pName, $pPrice, $pSale, $pType, $pStock, $pTrack, $pActive);
        $found = $p->fetch();
        $p->close();
        if (!$found || !$pActive) { continue; }
        if ($pTrack && $pStock < $qty) {
            shop_json(['success' => false, 'message' => "Only {$pStock} of {$pName} left in stock"], 400);
        }
        $unit  = $pSale !== null ? (float) $pSale : (float) $pPrice;
        $totalCents += (int) round($unit * 100) * $qty;
        $orderItems[] = ['product_id' => $pId, 'name' => $pName, 'quantity' => $qty, 'unit_price' => $unit, 'total_price' => $unit * $qty];
        $lineItems[] = [
            'price_data' => [
                'currency'     => 'usd',
                'product_data' => ['name' => $pName],
                'unit_amount'  => (int) round($unit * 100),
            ],
            'quantity' => $qty,
        ];
    }
    if (empty($lineItems)) {
        shop_json(['success' => false, 'message' => 'No valid items in cart'], 400);
    }

    // Shipping
    $s = $conn->prepare("SELECT shipping_flat_rate, free_shipping_threshold FROM store_settings WHERE user_id = ? LIMIT 1");
    $s->bind_param('i', $userId);
    $s->execute();
    $s->bind_result($flat, $freeAbove);
    $s->fetch();
    $s->close();
    $flat      = (float) ($flat ?? 0);
    $freeAbove = $freeAbove !== null ? (float) $freeAbove : null;
    $shipCents = ($freeAbove !== null && $totalCents >= $freeAbove * 100) ? 0 : (int) round($flat * 100);
    if ($shipCents > 0) {
        $lineItems[] = [
            'price_data' => [
                'currency'     => 'usd',
                'product_data' => ['name' => 'Shipping'],
                'unit_amount'  => $shipCents,
            ],
            'quantity' => 1,
        ];
        $totalCents += $shipCents;
    }

    // Create pending order
    $orderNumber = 'KF-' . strtoupper(bin2hex(random_bytes(5)));
    $custName   = trim((string) ($input['customer_name'] ?? ''));
    $custEmail  = trim((string) ($input['customer_email'] ?? ''));
    $custPhone  = trim((string) ($input['customer_phone'] ?? ''));
    $shipJson   = isset($input['shipping_address']) ? json_encode($input['shipping_address']) : null;
    $totalDec   = $totalCents / 100;

    $ins = $conn->prepare("INSERT INTO store_orders (user_id, order_number, customer_name, customer_email, customer_phone, status, total, shipping_address) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)");
    $ins->bind_param('issssss', $userId, $orderNumber, $custName, $custEmail, $custPhone, $totalDec, $shipJson);
    $ins->execute();
    $orderId = $conn->insert_id;
    $ins->close();

    $oi = $conn->prepare("INSERT INTO store_order_items (order_id, product_id, product_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($orderItems as $oiRow) {
        $oi->bind_param('iisidd', $orderId, $oiRow['product_id'], $oiRow['name'], $oiRow['quantity'], $oiRow['unit_price'], $oiRow['total_price']);
        $oi->execute();
    }
    $oi->close();

    // Stripe session paid out to the connected account (platform fee optional).
    \Stripe\Stripe::setApiKey(shop_stripe_key());
    $feePct = (float) (getenv('PLATFORM_FEE_PERCENTAGE') ?: 0);
    $appFee = $feePct > 0 ? (int) round($totalCents * $feePct / 100) : 0;

    $params = [
        'mode'          => 'payment',
        'line_items'    => $lineItems,
        'success_url'   => SALES_URL . strtok('?', '') . '?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url'    => SALES_URL . strtok('?', ''),
        'customer_email' => $custEmail ?: null,
        'metadata'      => ['order_id' => $orderId, 'order_number' => $orderNumber, 'user_id' => $userId],
        'payment_intent_data' => [
            'metadata' => ['order_id' => $orderId, 'order_number' => $orderNumber],
        ],
    ];
    if ($appFee > 0) {
        $params['payment_intent_data']['application_fee_amount'] = $appFee;
    }

    try {
        $session = \Stripe\Checkout\Session::create($params, ['stripe_account' => $acct]);
    } catch (Exception $e) {
        error_log('shop checkout error: ' . $e->getMessage());
        shop_json(['success' => false, 'message' => 'Payment error. Please try again.'], 500);
    }

    // Store session id for lookup
    $u = $conn->prepare("UPDATE store_orders SET stripe_payment_intent = ? WHERE id = ?");
    $u->bind_param('si', $session->id, $orderId);
    $u->execute();
    $u->close();

    shop_json(['success' => true, 'checkout_url' => $session->url, 'order_number' => $orderNumber]);
}

// ---------------------------------------------------------------- order ----
if ($resource === 'order') {
    $sessionId = trim((string) ($_GET['session_id'] ?? ''));
    if ($sessionId === '' || !preg_match('/^cs_(test|live)_[A-Za-z0-9]+$/', $sessionId)) {
        shop_json(['success' => false, 'message' => 'Invalid session'], 400);
    }
    $q = $conn->prepare("SELECT order_number, customer_email, total, status FROM store_orders WHERE stripe_payment_intent = ? LIMIT 1");
    $q->bind_param('s', $sessionId);
    $q->execute();
    $q->bind_result($on, $ce, $tot, $st);
    if (!$q->fetch()) {
        $q->close();
        shop_json(['success' => false, 'message' => 'Order not found'], 404);
    }
    $q->close();
    shop_json(['success' => true, 'order' => ['order_number' => $on, 'customer_email' => $ce, 'total' => $tot, 'status' => $st]]);
}

// ---------------------------------------------------------------- webhook --
if ($resource === 'webhook') {
    $payload = file_get_contents('php://input');
    $sig     = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
    $secret  = $_ENV['STRIPE_WEBHOOK_SECRET'] ?? getenv('STRIPE_WEBHOOK_SECRET') ?: '';
    try {
        $event = \Stripe\Webhook::constructEvent($payload, $sig, $secret);
    } catch (Exception $e) {
        http_response_code(400);
        exit;
    }
    if ($event->type === 'checkout.session.completed' || $event->type === 'payment_intent.succeeded') {
        $obj = $event->data->object;
        $orderId = (int) ($obj->metadata->order_id ?? 0);
        $pi      = $obj->payment_intent ?? $obj->id;
        if ($orderId) {
            $u = $conn->prepare("UPDATE store_orders SET status = 'processing', stripe_payment_intent = ? WHERE id = ?");
            $u->bind_param('si', $pi, $orderId);
            $u->execute();
            $u->close();
            // Decrement tracked inventory
            $it = $conn->prepare("SELECT product_id, quantity FROM store_order_items WHERE order_id = ?");
            $it->bind_param('i', $orderId);
            $it->execute();
            $it->bind_result($pid, $qty);
            $items = [];
            while ($it->fetch()) { $items[] = [$pid, $qty]; }
            $it->close();
            $dec = $conn->prepare("UPDATE store_products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ? AND track_inventory = 1");
            foreach ($items as [$pid, $qty]) {
                $dec->bind_param('ii', $qty, $pid);
                $dec->execute();
            }
            $dec->close();
        }
    }
    echo json_encode(['received' => true]);
    exit;
}

shop_json(['success' => false, 'message' => 'Unknown shop endpoint'], 404);
