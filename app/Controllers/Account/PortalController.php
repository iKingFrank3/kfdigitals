<?php

namespace App\Controllers\Account;

use App\Services\PricingService;
use App\Services\SiteFeatures;

/**
 * /account — overview page and account settings (profile + password).
 */
class PortalController extends AccountBase
{
    /** GET /account — overview: site status, checklist, plan, leads count. */
    public function index()
    {
        $checklist = [];
        if (empty($this->user['password_hash_set']) && ! empty($this->user['set_password_hash'])) {
            $checklist[] = ['done' => false, 'label' => 'Set your password', 'hint' => 'Use the link in your welcome email.', 'cta' => null];
        }

        $published = ($this->site['status'] ?? '') === 'published';
        if ($this->site) {
            $checklist[] = ['done' => $published, 'label' => 'Publish your site', 'hint' => $published ? null : 'Edit your site and hit Publish.', 'cta' => '/account/site'];
            $newLeads  = $this->leadCount();
            $checklist[] = ['done' => $newLeads > 0, 'label' => 'Check your lead inbox', 'hint' => 'Form submissions land here.', 'cta' => '/account/leads'];
            if (($this->features['plan'] ?? 'starter') === 'pro' && empty($this->site['domain'])) {
                $checklist[] = ['done' => false, 'label' => 'Connect your domain', 'hint' => 'Point your DNS to get your custom address live.', 'cta' => '/account/plan'];
            }
        }

        $plan   = (new SiteFeatures($this->db))->plan($this->features['plan'] ?? 'starter');
        $pricing = new PricingService($this->db);
        $cycle  = (string) ($this->site['billing_cycle'] ?? 'monthly');

        return $this->response->setBody($this->accountView('home', [
            'checklist'         => $checklist,
            'plan'              => $plan,
            'cycle'             => $cycle,
            'planLabel'         => $plan ? $pricing->planLabel($plan['slug'], $cycle) : 'Free',
            'services'          => $this->serviceNames(),
            'leadCount'         => $this->leadCount(),
            'nextInvoice'       => $this->nextInvoice(),
        ], 'overview', 'Overview | KF Digitals'));
    }

    /** GET /account/settings — profile + password forms. */
    public function settings()
    {
        return $this->response->setBody($this->accountView('settings', [
            'stripeConnect' => [
                'connected'       => ! empty($this->user['stripe_account_id']),
                'charges_enabled' => (bool) ($this->user['stripe_charges_enabled'] ?? false),
                'payouts_enabled' => (bool) ($this->user['stripe_payouts_enabled'] ?? false),
            ],
        ], 'settings', 'Settings | KF Digitals'));
    }

    /** POST /account/settings/profile — first/last name + phone. */
    public function saveProfile()
    {
        $name  = mb_substr(trim((string) $this->request->getPost('first_name')), 0, 100);
        $last  = mb_substr(trim((string) $this->request->getPost('last_name')), 0, 100);
        $phone = mb_substr(trim((string) $this->request->getPost('phone')), 0, 25);

        $this->db->table('users')->where('id', (int) $this->user['id'])->update([
            'first_name' => $name !== '' ? $name : null,
            'last_name'  => $last !== '' ? $last : null,
            'phone'      => $phone !== '' ? $phone : null,
        ]);
        $_SESSION['user']['first_name'] = $name;
        $_SESSION['user']['last_name']  = $last;

        return $this->ok(['message' => 'Profile updated']);
    }

    /** POST /account/settings/password — verify current, set new. */
    public function savePassword()
    {
        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');
        $confirm = (string) $this->request->getPost('confirm_password');

        if (! password_verify($current, (string) ($this->user['password_hash'] ?? ''))) {
            return $this->bad('Current password is incorrect', 422);
        }
        if (strlen($new) < 8) {
            return $this->bad('New password must be at least 8 characters', 422);
        }
        if ($new !== $confirm) {
            return $this->bad('Passwords do not match', 422);
        }

        $this->db->table('users')->where('id', (int) $this->user['id'])->update([
            'password_hash' => password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]),
        ]);
        return $this->ok(['message' => 'Password updated']);
    }

    // ------------------------------------------------------------ helpers --

    /** Unread lead count for the inbox badge. */
    private function leadCount(): int
    {
        if (empty($this->user['username'])) {
            return 0;
        }
        try {
            return (int) $this->db->table('booking_requests')
                ->where('user_id', (int) $this->user['id'])
                ->countAllResults();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Names of purchased one-time services for the overview card. */
    private function serviceNames(): array
    {
        if ($this->purchasedServices === []) {
            return [];
        }
        $slugs = array_column($this->purchasedServices, 'slug');
        if ($slugs === []) {
            return [];
        }
        $rows = $this->db->table('addons')->select('slug, name')->whereIn('slug', $slugs)->get()->getResultArray();
        return array_column($rows, 'name', 'slug');
    }

    /** Next invoice estimate (plan price at current cycle). */
    private function nextInvoice(): int
    {
        $plan = $this->features['plan'] ?? 'starter';
        $cycle = (string) ($this->site['billing_cycle'] ?? 'monthly');
        return (new PricingService($this->db))->planPrice($plan, $cycle);
    }
}
