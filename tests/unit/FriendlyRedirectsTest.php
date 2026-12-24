<?php

use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Router\Router;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;

/**
 * /pricing, /features, /dashboard must redirect, not 404.
 *
 * Regression: addRedirect() registers under the '*' verb, and CI4 checks
 * verb routes before '*', so on a real GET the (:any) customer-site
 * catch-all beat the redirect and SiteController returned 404. (A HEAD
 * request has no verb routes, which is why `curl -I` looked fine.)
 *
 * @internal
 */
final class FriendlyRedirectsTest extends CIUnitTestCase
{
    private function handlerFor(string $uri): string
    {
        $routes  = Services::routes(true);
        $config  = new \Config\App();
        $request = new IncomingRequest($config, new URI('https://kfdigitals.com/' . $uri), 'php://input', new UserAgent());
        $request->setMethod('GET');

        $router  = new Router($routes, $request);
        $handled = $router->handle($uri);

        // Closure handlers return the Closure itself; names become strings.
        $name = is_string($handled) ? $handled : $router->controllerName();
        return is_string($name) ? $name : (is_object($handled) ? get_class($handled) : (string) $name);
    }

    public static function friendlyPaths(): array
    {
        return [
            'pricing'       => ['pricing'],
            'pricing.php'   => ['pricing.php'],
            'features'      => ['features'],
            'features.php'  => ['features.php'],
            'dashboard'     => ['dashboard'],
        ];
    }

    /** @dataProvider friendlyPaths */
    public function testPathDoesNotFallThroughToCustomerSite(string $path): void
    {
        $handler = $this->handlerFor($path);

        $this->assertStringNotContainsString(
            'SiteController',
            $handler,
            "GET /{$path} fell through to the customer-site catch-all — it will 404"
        );
    }
}
