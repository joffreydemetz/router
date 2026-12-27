<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use JDZ\Router\NullRouter;
use JDZ\Router\Router;
use JDZ\Router\RouterException;
use Symfony\Component\HttpFoundation\Request;

class RouterTest extends TestCase
{
    private string $routesPath;

    protected function setUp(): void
    {
        $this->routesPath = __DIR__ . '/../examples/routes/';
    }

    public function testAddYmlLoadsRoutes(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $routes = $router->getRoutes();
        $this->assertNotEmpty($routes);
        $this->assertArrayHasKey('home', $routes);
        $this->assertEquals('/', $routes['home']);
    }

    public function testAddYmlNonExistentFile(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);

        // a missing file adds nothing and is not an error
        $this->assertSame($router, $router->addYml('non-existent.yml'));
        $this->assertSame([], $router->getRoutes());
    }

    public function testMatchHomeRoute(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $match = $router->match('/');

        $this->assertIsArray($match);
        $this->assertEquals('main', $match['component']);
        $this->assertEquals('home', $match['task']);
    }

    public function testMatchSearchRoute(): void
    {
        $request = Request::create('/search/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $match = $router->match('/search/');

        $this->assertIsArray($match);
        $this->assertEquals('search', $match['component']);
        $this->assertEquals('display', $match['task']);
    }

    public function testMatchReturnsNullForInvalidRoute(): void
    {
        $request = Request::create('/invalid-route/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $match = $router->match('/invalid-route/');

        $this->assertNull($match);
    }

    public function testUrlGenerationWithDefaultHome(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $url = $router->url();

        $this->assertEquals('/', $url);
    }

    public function testUrlGenerationWithNamedRoute(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $url = $router->url('search');

        $this->assertEquals('/search/', $url);
    }

    public function testUrlGenerationWithParameters(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $url = $router->url('apiPage', ['slug' => 'test-page']);

        $this->assertEquals('/api/page/test-page/', $url);
    }

    public function testUrlGenerationAbsolute(): void
    {
        $request = Request::create('https://example.com/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $url = $router->url('home', [], true);

        $this->assertStringContainsString('http', $url);
        $this->assertStringContainsString('example.com', $url);
    }

    public function testUrlGenerationThrowsExceptionForInvalidRoute(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $this->expectException(RouterException::class);
        $router->url('non-existent-route');
    }

    public function testAnOldPathResolvesToItsNewRouteAndFlagsTheRedirect(): void
    {
        $request = Request::create('/old-path/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $router->addRedirectPaths([
            'old-path' => '/search/',
            '/another-old/' => '/vault/',
        ]);

        $route = $router->getRoute();

        $this->assertNotNull($route);
        $this->assertSame('/search/', $route->getPath());
        $this->assertSame('/search/', $request->attributes->get('_redirect'));
    }

    public function testARedirectCycleEndsWithoutARoute(): void
    {
        $request = Request::create('/a/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $router->addRedirectPaths(['/a/' => '/b/', '/b/' => '/a/']);

        $this->assertNull($router->getRoute());
    }

    public function testAddRedirectPathsInvalidSamePath(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);

        $this->expectException(RouterException::class);
        $router->addRedirectPaths([
            '/same/' => '/same/',
        ]);
    }

    public function testAddRedirectPathsInvalidEmptyPaths(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);

        $this->expectException(RouterException::class);
        $router->addRedirectPaths([
            '' => '',
        ]);
    }

    public function testGetCurrentUrl(): void
    {
        $request = Request::create('https://example.com/search/');
        $router = new Router($this->routesPath, $request);

        $currentUrl = $router->getCurrentUrl();

        $this->assertEquals('https://example.com/search/', $currentUrl);
    }

    public function testGetCurrentPath(): void
    {
        $request = Request::create('/search/page/');
        $router = new Router($this->routesPath, $request);

        $currentPath = $router->getCurrentPath();

        $this->assertEquals('search/page/', $currentPath);
    }

    public function testGetCurrentPathRoot(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);

        $currentPath = $router->getCurrentPath();

        $this->assertEquals('', $currentPath);
    }

    public function testGetRoutes(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');
        $router->addYml('routes2.yml');

        $routes = $router->getRoutes();

        $this->assertIsArray($routes);
        $this->assertGreaterThan(0, count($routes));
    }

    public function testMultipleYmlFiles(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');
        $router->addYml('routes2.yml');
        $router->addYml('grouped.yml');

        $routes = $router->getRoutes();

        $this->assertIsArray($routes);
        $this->assertArrayHasKey('home', $routes);
    }

    public function testGetRouteMethod(): void
    {
        $request = Request::create('/search/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = $router->getRoute('/search/');

        $this->assertNotNull($route);
        $this->assertEquals('/search/', $route->getPath());
    }

    public function testGetRouteReturnsNullForInvalidPath(): void
    {
        $request = Request::create('/invalid/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = $router->getRoute('/invalid/');

        $this->assertNull($route);
    }

    // 2.1.0

    /** A router on a one-file temp folder holding $yml as routes.yml. */
    private function routerOn(string $yml, string $path = '/'): Router
    {
        $dir = \sys_get_temp_dir() . '/jdz-router-' . \bin2hex(\random_bytes(4)) . '/';
        \mkdir($dir);
        \file_put_contents($dir . 'routes.yml', $yml);
        $router = new Router($dir, Request::create($path));
        $router->addYml('routes.yml');
        \unlink($dir . 'routes.yml');
        \rmdir($dir);
        return $router;
    }

    public function testAMissingMandatoryParameterIsARouterException(): void
    {
        $router = new Router($this->routesPath, Request::create('/'));
        $router->addYml('routes.yml');

        $this->expectException(RouterException::class);
        $router->url('apiPage');
    }

    public function testAnInvalidParameterIsARouterException(): void
    {
        $router = $this->routerOn("item:\n    path: /item/{id}/\n    requirements: { id: '\d+' }\n");

        $this->assertSame('/item/12/', $router->url('item', ['id' => 12]));

        $this->expectException(RouterException::class);
        $router->url('item', ['id' => 'abc']);
    }

    public function testAMethodNotAllowedStillMatchesNothing(): void
    {
        $router = new Router($this->routesPath, Request::create('/message/submit/', 'GET'));
        $router->addYml('routes.yml');

        $this->assertNull($router->match('/message/submit/'));
    }

    public function testMatchLetsAnErrorThatIsNotARoutingOneThrough(): void
    {
        // a condition needs symfony/expression-language, which is not installed:
        // the matcher throws a LogicException, which was turned into "no route"
        $router = $this->routerOn("cond:\n    path: /cond/\n    condition: \"request.getMethod() == 'GET'\"\n", '/cond/');

        $this->expectException(\LogicException::class);
        $router->match('/cond/');
    }

    public function testANulByteInAYmlPathIsARouterException(): void
    {
        $router = new Router($this->routesPath, Request::create('/'));

        // PHP 8.6 throws a ValueError from file_exists(); 8.2-8.5 skipped the file
        $this->expectException(RouterException::class);
        $router->addYml("routes.yml\0.txt");
    }

    // 3.0.0

    /** a path of digits is an int array key */
    public function testANumericPathIsRedirected(): void
    {
        $request = Request::create('/2024/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml')->addRedirectPaths(['2024' => '/search/']);

        $this->assertSame('/search/', $router->getRoute()?->getPath());
        $this->assertSame('/search/', $request->attributes->get('_redirect'));
    }

    public function testTheHomeCanBeRedirected(): void
    {
        $router = $this->routerOn("search:\n    path: /search/\n");
        $router->addRedirectPaths(['/' => '/search/']);

        $this->assertSame('/search/', $router->getRoute()?->getPath());
    }

    /** '0' is a path (it lost its trailing slash) */
    public function testTheCurrentPathOfZero(): void
    {
        $this->assertSame('0/', (new Router($this->routesPath, Request::create('/0/')))->getCurrentPath());
    }

    public function testTheNullRouterMatchesNothing(): void
    {
        $router = new NullRouter();

        $this->assertNull($router->match('/'));
        $this->assertNull($router->getRoute('/'));
        $this->assertSame(['', '', '', []], [$router->url('home'), $router->getCurrentUrl(), $router->getCurrentPath(), $router->getRoutes()]);
    }
}
