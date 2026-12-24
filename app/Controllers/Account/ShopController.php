<?php

namespace App\Controllers\Account;

/**
 * /account/shop — products CRUD, orders list, Stripe Connect.
 * Gated by the manifest's shop feature. Products/orders live in
 * store_products / store_orders; checkout runs through the site's
 * /api/shop endpoint against the owner's connected Stripe account.
 */
class ShopController extends AccountBase
{
    /** GET /account/shop */
    public function index()
    {
        if (($err = $this->requireFeature('shop')) !== null) {
            return $err;
        }
        return $this->response->setBody($this->accountView('shop', [
            'products' => $this->products(),
            'orders'   => $this->orders(),
            'stripe'   => [
                'connected'       => ! empty($this->user['stripe_account_id']),
                'charges_enabled' => (bool) ($this->user['stripe_charges_enabled'] ?? false),
                'payouts_enabled' => (bool) ($this->user['stripe_payouts_enabled'] ?? false),
            ],
            'editId' => (int) $this->request->getGet('edit'),
        ], 'shop', 'Shop | KF Digitals'));
    }

    /** POST /account/shop/save — product create/update. */
    public function save()
    {
        if (($err = $this->requireFeature('shop')) !== null) {
            return $err;
        }
        $id    = (int) $this->request->getPost('id');
        $name  = mb_substr(trim((string) $this->request->getPost('name')), 0, 255);
        $desc  = (string) $this->request->getPost('description');
        $price = (float) $this->request->getPost('price');
        $sale  = $this->request->getPost('sale_price');
        $sku   = mb_substr(trim((string) $this->request->getPost('sku')), 0, 100);
        $stock = (int) $this->request->getPost('stock_quantity');
        $type  = $this->request->getPost('product_type') === 'digital' ? 'digital' : 'physical';
        $imgs  = array_values(array_filter(array_map(
            static fn ($u) => mb_substr(trim((string) $u), 0, 500),
            (array) $this->request->getPost('images')
        ), static fn ($u) => $u !== ''));

        if ($name === '') {
            return $this->bad('Name required', 422);
        }
        if ($price < 0) {
            return $this->bad('Invalid price', 422);
        }
        $saleF = ($sale === null || $sale === '') ? null : (float) $sale;
        if ($saleF !== null && ($saleF < 0 || $saleF >= $price)) {
            return $this->bad('Sale price must be below the regular price', 422);
        }

        $row = [
            'name'            => $name,
            'description'     => mb_substr($desc, 0, 20000) ?: null,
            'price'           => $price,
            'sale_price'      => $saleF,
            'product_type'    => $type,
            'images'          => $imgs !== [] ? json_encode(array_slice($imgs, 0, 6)) : null,
            'sku'             => $sku !== '' ? $sku : null,
            'stock_quantity'  => max(0, $stock),
            'track_inventory' => $this->request->getPost('track_inventory') ? 1 : 0,
            'is_active'       => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($id > 0) {
            if (! $this->ownProduct($id)) {
                return $this->bad('Not found', 404);
            }
            $this->db->table('store_products')->where('id', $id)->update($row);
        } else {
            $row['user_id'] = (int) $this->user['id'];
            $this->db->table('store_products')->insert($row);
            $id = (int) $this->db->insertID();
        }
        return $this->ok(['id' => $id]);
    }

    /** POST /account/shop/delete — {id} (soft-off if it has orders). */
    public function delete()
    {
        if (($err = $this->requireFeature('shop')) !== null) {
            return $err;
        }
        $id = (int) $this->request->getPost('id');
        if (! $this->ownProduct($id)) {
            return $this->bad('Not found', 404);
        }
        $hasOrders = $this->db->table('store_order_items')->where('product_id', $id)->countAllResults() > 0;
        if ($hasOrders) {
            $this->db->table('store_products')->where('id', $id)->update(['is_active' => 0]);
        } else {
            $this->db->table('store_products')->where('id', $id)->delete();
        }
        return $this->ok();
    }

    /** POST /account/shop/connect — Stripe OAuth authorize URL. */
    public function connect()
    {
        if (($err = $this->requireFeature('shop')) !== null) {
            return $err;
        }
        $clientId = env('STRIPE_CONNECT_CLIENT_ID') ?: '';
        if ($clientId === '') {
            return $this->bad('Stripe Connect is not configured yet', 503);
        }
        $state = bin2hex(random_bytes(16));
        \App\Filters\AccountAuth::bootSession();
        $_SESSION['stripe_oauth_state']   = $state;
        $_SESSION['stripe_oauth_user_id'] = (int) $this->user['id'];

        $base = rtrim((string) env('app.baseURL'), '/');
        $url  = 'https://connect.stripe.com/oauth/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id'     => $clientId,
            'state'         => $state,
            'scope'         => 'read_write',
            'redirect_uri'  => $base . '/account/shop/callback',
            'stripe_user'   => ['email' => $this->user['email'] ?? ''],
        ]);
        return $this->ok(['url' => $url]);
    }

    /** GET /account/shop/callback — Stripe OAuth return. */
    public function callback()
    {
        if (($err = $this->requireFeature('shop')) !== null) {
            return $err;
        }
        \App\Filters\AccountAuth::bootSession();
        $code  = (string) $this->request->getGet('code');
        $state = (string) $this->request->getGet('state');
        $sErr  = (string) $this->request->getGet('error');

        if ($sErr !== '' || $state === '' || $state !== ($_SESSION['stripe_oauth_state'] ?? '')) {
            return redirect()->to('/account/shop?stripe_error=' . urlencode($sErr !== '' ? $sErr : 'invalid_state'));
        }
        try {
            require_once ROOTPATH . 'vendor/autoload.php';
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');
            $resp = \Stripe\OAuth::token(['grant_type' => 'authorization_code', 'code' => $code]);
            $acctId = $resp->stripe_user_id ?? '';
            if ($acctId === '') {
                throw new \RuntimeException('no account id');
            }
            $acct = \Stripe\Account::retrieve($acctId);
            $this->db->table('users')->where('id', (int) $this->user['id'])->update([
                'stripe_account_id'      => $acctId,
                'stripe_connected_at'    => date('Y-m-d H:i:s'),
                'stripe_charges_enabled' => $acct->charges_enabled ? 1 : 0,
                'stripe_payouts_enabled' => $acct->payouts_enabled ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Shop Stripe connect failed :: ' . $e->getMessage());
            return redirect()->to('/account/shop?stripe_error=connection_failed');
        }
        unset($_SESSION['stripe_oauth_state'], $_SESSION['stripe_oauth_user_id']);
        return redirect()->to('/account/shop?stripe_connected=1');
    }

    /** POST /account/shop/upload — product image. */
    public function upload()
    {
        if (($err = $this->requireFeature('shop')) !== null) {
            return $err;
        }
        try {
            $url = (new \App\Services\UploadService())->storeDraftImage(
                $this->request->getFile('image'),
                'a' . (int) $this->user['id']
            );
        } catch (\Throwable $e) {
            return $this->bad($e->getMessage(), 422);
        }
        $this->recordUploadRights();
        return $this->ok(['url' => $url]);
    }

    // ------------------------------------------------------------ helpers --

    private function products(): array
    {
        try {
            return $this->db->table('store_products')
                ->where('user_id', (int) $this->user['id'])
                ->orderBy('id', 'DESC')->get(200)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    private function orders(): array
    {
        try {
            return $this->db->table('store_orders')
                ->where('user_id', (int) $this->user['id'])
                ->orderBy('id', 'DESC')->get(50)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    private function ownProduct(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->table('store_products')->where('id', $id)->get()->getRowArray();
        return $row && (int) $row['user_id'] === (int) $this->user['id'] ? $row : null;
    }
}
