<?php

namespace App\Controllers\Account;

use App\Services\PricingService;
use App\Templates\Schema;

/**
 * /account/sites — multi-site: switch the active site and add a new one.
 *
 * New sites: template pick → checkout for the site's plan (subscription).
 * Webhook kind='new_site' inserts the user_templates row + adds the
 * one-time template price as a subscription InvoiceItem. Starter is free
 * and provisions inline.
 */
class SitesController extends BillingController
{
    /** POST /account/sites/switch — {site_id} */
    public function switch()
    {
        $id   = (int) $this->request->getPost('site_id');
        $owns = false;
        foreach ($this->sites as $s) {
            if ((int) $s['id'] === $id) {
                $owns = true;
                break;
            }
        }
        if (! $owns) {
            return $this->bad('Site not found', 404);
        }
        $_SESSION['active_site_id'] = $id;
        return $this->ok(['message' => 'Switched site']);
    }

    /** POST /account/sites/checkout — {template_id, plan, billing_cycle} */
    public function checkout()
    {
        $tpl   = $this->db->table('templates')
            ->where('id', (int) $this->request->getPost('template_id'))
            ->where('is_active', 1)->get()->getRowArray();
        if (! $tpl) {
            return $this->bad('Template not found', 404);
        }
        $planSlug = strtolower((string) $this->request->getPost('plan'));
        $cycle    = $this->request->getPost('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
        $pricing  = new PricingService($this->db);
        $planRow  = $pricing->plan($planSlug);
        if (! $planRow) {
            return $this->bad('Unknown plan', 422);
        }

        // Free starter site — no checkout needed.
        if ($pricing->planPrice($planSlug, $cycle) <= 0) {
            $this->createSiteRow((int) $tpl['id'], 'starter', $cycle, null);
            return $this->ok(['message' => 'Site created — customize it in the Site Builder', 'free' => true]);
        }

        $this->stripe();
        try {
            $priceId = $this->priceFor($planRow, $cycle);
            $session = \Stripe\Checkout\Session::create(
                \App\Services\StripeCheckout::params([
                'mode'        => 'subscription',
                'line_items'  => [['price' => $priceId, 'quantity' => 1]],
                'success_url' => site_url('account?site_added=1'),
                'cancel_url'  => site_url('account/templates?new=1'),
                'customer'    => $this->user['stripe_customer_id'] ?: null,
                'customer_email' => $this->user['stripe_customer_id'] ? null : ($this->user['email'] ?? null),
                'metadata'    => [
                    'account_user_id' => (int) $this->user['id'],
                    'kind'            => 'new_site',
                    'template_id'     => (int) $tpl['id'],
                    'plan'            => $planSlug,
                    'billing_cycle'   => $cycle,
                ],
            ], site_url('account?site_added=1')));
            // 'url' kept for the templates.php handler (hosted fallback).
            return $this->ok(\App\Services\StripeCheckout::response($session) + ['url' => $session->url]);
        } catch (\Throwable $e) {
            log_message('error', 'new-site checkout: ' . $e->getMessage());
            return $this->bad('Checkout failed — try again', 500);
        }
    }

    /**
     * Insert a site row for a user — shared by the free path here and the
     * webhook's new_site handler. Slug is unique per user (idx_user_slug).
     */
    public static function createSiteRowStatic($db, int $userId, int $tplId, string $plan, string $cycle, ?string $subId): void
    {
        $user = $db->table('users')->where('id', $userId)->get()->getRowArray();
        $tpl  = $db->table('templates')->where('id', $tplId)->get()->getRowArray();
        if (! $user || ! $tpl) {
            return;
        }
        $slug = self::uniqueSlug($db, $userId, (string) $user['username'], (string) $tpl['slug']);

        $presetFile = APPPATH . "Templates/Themes/{$tpl['slug']}/preset.php";
        $preset     = is_file($presetFile) ? include $presetFile : [];
        [$content]  = is_array($preset) && $preset !== [] ? Schema::sanitize($preset) : [['version' => 2]];

        $db->table('user_templates')->insert([
            'user_id'                => $userId,
            'template_id'            => $tplId,
            'slug'                   => $slug,
            'content'                => json_encode($content, JSON_UNESCAPED_UNICODE),
            'status'                 => 'draft',
            'plan'                   => $plan,
            'billing_cycle'          => $cycle,
            'stripe_subscription_id' => $subId,
            'created_at'             => date('Y-m-d H:i:s'),
        ]);
    }

    /** Unique site slug: {username}-{tplBase} with numeric suffixes. */
    private static function uniqueSlug($db, int $userId, string $username, string $tplSlug): string
    {
        $base = preg_replace('/[^a-z0-9-]/', '', strtolower(preg_replace('/-full$/', '', $tplSlug)));
        $base = substr("{$username}-{$base}", 0, 90);
        $slug = $base;
        $i    = 2;
        while ($db->table('user_templates')->where('user_id', $userId)->where('slug', $slug)->countAllResults() > 0) {
            $slug = substr($base, 0, 90) . '-' . $i++;
        }
        return $slug;
    }

    /** Free-path instance wrapper. */
    private function createSiteRow(int $tplId, string $plan, string $cycle, ?string $subId): void
    {
        self::createSiteRowStatic($this->db, (int) $this->user['id'], $tplId, $plan, $cycle, $subId);
    }
}
