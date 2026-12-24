<?php

namespace Tests\Unit;

use App\Services\PricingService;
use App\Services\StripeCheckout;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * /custom design requests — pricing constants + the embedded-checkout
 * session params the controller builds (metadata.kind='custom_template'
 * is what the webhook branches on).
 */
class CustomTemplateRequestTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        putenv('STRIPE_EMBEDDED');
        unset($_ENV['STRIPE_EMBEDDED'], $_SERVER['STRIPE_EMBEDDED']);
        parent::tearDown();
    }

    public function testCustomPrices(): void
    {
        $this->assertSame(74900, PricingService::customPrice('landing'));
        $this->assertSame(124900, PricingService::customPrice('full'));
    }

    public function testCustomDeposits(): void
    {
        $this->assertSame(19900, PricingService::customDeposit('landing'));
        $this->assertSame(39900, PricingService::customDeposit('full'));
    }

    public function testUnknownScopeFallsBackToLanding(): void
    {
        $this->assertSame(74900, PricingService::customPrice('bogus'));
        $this->assertSame(19900, PricingService::customDeposit('bogus'));
    }

    public function testDepositIsSmallerThanPrice(): void
    {
        foreach (['landing', 'full'] as $scope) {
            $this->assertLessThan(
                PricingService::customPrice($scope),
                PricingService::customDeposit($scope)
            );
        }
    }

    public function testSessionParamsCarryCustomTemplateKind(): void
    {
        putenv('STRIPE_EMBEDDED=true');
        $_ENV['STRIPE_EMBEDDED'] = $_SERVER['STRIPE_EMBEDDED'] = 'true';

        $out = StripeCheckout::params([
            'mode'        => 'payment',
            'success_url' => 'https://x.test/custom/thanks?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => 'https://x.test/custom',
            'metadata'    => [
                'kind'       => 'custom_template',
                'request_id' => '7',
                'scope'      => 'landing',
                'payment'    => 'deposit',
            ],
        ], 'https://x.test/custom/thanks?session_id={CHECKOUT_SESSION_ID}');

        $this->assertSame('embedded_page', $out['ui_mode']);
        $this->assertSame('custom_template', $out['metadata']['kind']);
        $this->assertSame('7', $out['metadata']['request_id']);
        $this->assertArrayNotHasKey('success_url', $out);
    }
}
