<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Contact split section — address/city join.
 *
 * Regression: empty street address + a city used to render ", Phoenix, AZ"
 * (stripos('', $city) returns false, so the code fell through to
 * trim(', ' . $city)).
 *
 * @internal
 */
final class ContactAddressFormatTest extends CIUnitTestCase
{
    private function renderContact(array $brand): string
    {
        $S = [
            'data'     => ['heading' => 'Contact'],
            'c'        => ['brand' => $brand],
            'features' => [],
        ];

        ob_start();
        include APPPATH . 'Templates/Sections/contact/split.php';
        return (string) ob_get_clean();
    }

    /** @return string|null the rendered 📍 address value, null when absent */
    private function addressValue(string $html): ?string
    {
        return preg_match('/<span class="t-ci">📍<\/span>\s*<span class="t-contact-v"[^>]*>([^<]*)<\/span>/', $html, $m)
            ? html_entity_decode($m[1])
            : null;
    }

    public function testEmptyAddressShowsCityWithoutLeadingComma(): void
    {
        $html = $this->renderContact(['address' => '', 'city' => 'Phoenix, AZ']);
        $this->assertSame('Phoenix, AZ', $this->addressValue($html));
    }

    public function testAddressAndCityJoinOnce(): void
    {
        $html = $this->renderContact(['address' => '123 Main St', 'city' => 'Phoenix, AZ']);
        $this->assertSame('123 Main St, Phoenix, AZ', $this->addressValue($html));
    }

    public function testCityAlreadyInAddressIsNotDuplicated(): void
    {
        $html = $this->renderContact(['address' => '123 Main St, Phoenix, AZ', 'city' => 'Phoenix, AZ']);
        $this->assertSame('123 Main St, Phoenix, AZ', $this->addressValue($html));
    }

    public function testAddressOnly(): void
    {
        $html = $this->renderContact(['address' => '123 Main St', 'city' => '']);
        $this->assertSame('123 Main St', $this->addressValue($html));
    }

    public function testBothEmptyShowsNoPin(): void
    {
        $html = $this->renderContact(['address' => '', 'city' => '']);
        $this->assertNull($this->addressValue($html));
    }
}
