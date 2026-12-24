<?php

namespace Tests\Unit;

use App\Services\StripeCheckout;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * StripeCheckout embedded/hosted transform.
 *
 * STRIPE_EMBEDDED (env) is the rollback switch: true → ui_mode
 * 'embedded_page' + return_url (success/cancel stripped); false → params
 * pass through untouched for the hosted page.
 */
class StripeCheckoutTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        putenv('STRIPE_EMBEDDED');
        unset($_ENV['STRIPE_EMBEDDED'], $_SERVER['STRIPE_EMBEDDED']);
        parent::tearDown();
    }

    private function flag(string $value): void
    {
        putenv('STRIPE_EMBEDDED=' . $value);
        $_ENV['STRIPE_EMBEDDED']    = $value;
        $_SERVER['STRIPE_EMBEDDED'] = $value;
    }

    private function hostedParams(): array
    {
        return [
            'mode'        => 'payment',
            'line_items'  => [['price' => 'price_1', 'quantity' => 1]],
            'success_url' => 'https://x.test/ok?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => 'https://x.test/cancel',
            'metadata'    => ['kind' => 'fixture'],
        ];
    }

    public function testEmbeddedDefaultsToOn(): void
    {
        putenv('STRIPE_EMBEDDED');
        unset($_ENV['STRIPE_EMBEDDED'], $_SERVER['STRIPE_EMBEDDED']);
        $this->assertTrue(StripeCheckout::embedded());
    }

    public function testEmbeddedOffValues(): void
    {
        foreach (['0', 'false', 'no', 'off'] as $v) {
            $this->flag($v);
            $this->assertFalse(StripeCheckout::embedded(), "value {$v}");
        }
    }

    public function testParamsEmbeddedTransformsUrls(): void
    {
        $this->flag('true');
        $out = StripeCheckout::params($this->hostedParams(), 'https://x.test/return?session_id={CHECKOUT_SESSION_ID}');

        $this->assertSame('embedded_page', $out['ui_mode']);
        $this->assertSame('https://x.test/return?session_id={CHECKOUT_SESSION_ID}', $out['return_url']);
        $this->assertArrayNotHasKey('success_url', $out);
        $this->assertArrayNotHasKey('cancel_url', $out);
        // Everything else (line items, metadata) passes through.
        $this->assertSame('payment', $out['mode']);
        $this->assertSame(['kind' => 'fixture'], $out['metadata']);
        $this->assertNotEmpty($out['integration_identifier']);
    }

    public function testParamsHostedPassesThrough(): void
    {
        $this->flag('false');
        $in  = $this->hostedParams();
        $out = StripeCheckout::params($in, 'https://x.test/return');
        $this->assertSame($in, $out);
    }

    public function testResponseHostedReturnsUrl(): void
    {
        $this->flag('false');
        $s      = new \Stripe\Checkout\Session('cs_test_1');
        $s->url = 'https://checkout.stripe.com/c/pay/cs_test_1';
        $this->assertSame(
            ['checkout_url' => 'https://checkout.stripe.com/c/pay/cs_test_1'],
            StripeCheckout::response($s)
        );
    }

    public function testResponseEmbeddedReturnsClientSecret(): void
    {
        $this->flag('true');
        $s                = new \Stripe\Checkout\Session('cs_test_1');
        $s->client_secret = 'cs_test_1_secret_abc';
        $out              = StripeCheckout::response($s);
        $this->assertSame('cs_test_1_secret_abc', $out['client_secret']);
        $this->assertArrayHasKey('publishable_key', $out);
        $this->assertArrayNotHasKey('checkout_url', $out);
    }
}
