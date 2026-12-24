<?php

namespace Tests\Unit;

use CodeIgniter\Config\Services;
use CodeIgniter\Router\RouteCollection;
use CodeIgniter\Router\Router;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Regression guard: customer-site catch-all routes (`(:any)` → SiteController)
 * must pass the whole multi-segment path as ONE parameter. With the framework
 * default (multipleSegmentsOneParam=false) the substituted handler string is
 * re-exploded on '/', so `/democustomer/shop` arrived as site('democustomer')
 * and every inner page, sitemap.xml and robots.txt silently rendered the
 * homepage. The fix flips the Routing flag; the subdomain route's old
 * `subdomainSite//$1` double-slash hack was removed with it.
 */
class CatchAllRoutingTest extends CIUnitTestCase
{
    public function testRoutingConfigPassesMultipleSegmentsAsOneParam(): void
    {
        $this->assertTrue(
            config('Routing')->multipleSegmentsOneParam,
            'multipleSegmentsOneParam must stay true or customer-site inner pages break'
        );
    }

    public function testCatchAllPassesWholePathAsSingleParam(): void
    {
        $collection = new RouteCollection(
            Services::locator(),
            config('Modules'),
            config('Routing')
        );
        $collection->setHTTPVerb('get');
        $collection->get('(:any)', 'SiteController::site/$1');

        $router = new Router($collection, Services::request(null, false));
        $router->handle('democustomer/shop');

        $this->assertSame(['democustomer/shop'], $router->params());
    }

    public function testCatchAllPassesSeoFileNamesAsSingleParam(): void
    {
        $collection = new RouteCollection(
            Services::locator(),
            config('Modules'),
            config('Routing')
        );
        $collection->setHTTPVerb('get');
        $collection->get('(:any)', 'SiteController::site/$1');

        foreach (['democustomer/sitemap.xml', 'democustomer/robots.txt', 'democustomer/services/drain-repair'] as $uri) {
            $router = new Router($collection, Services::request(null, false));
            $router->handle($uri);
            $this->assertSame([$uri], $router->params(), "path $uri must arrive intact");
        }
    }

    public function testSingleSlashStyleHandlersAreUsedInRoutesFile(): void
    {
        $src = file_get_contents(ROOTPATH . 'app/Config/Routes.php');
        $this->assertStringNotContainsString(
            'subdomainSite//$1',
            $src,
            'the pre-fix double-slash hack must not return — it passes an empty first param'
        );
    }
}
