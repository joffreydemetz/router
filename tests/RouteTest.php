<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use JDZ\Router\NullRouter;
use JDZ\Router\Route;
use JDZ\Router\Router;
use JDZ\Router\RouterException;
use Symfony\Component\HttpFoundation\Request;

class RouteTest extends TestCase
{
    private string $routesPath;

    protected function setUp(): void
    {
        $this->routesPath = __DIR__ . '/../examples/routes/';
    }

    public function testRouteConstruction(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $route = new Route($router, $request);

        $this->assertInstanceOf(Route::class, $route);
        $this->assertFalse($route->isJson());
    }

    public function testLoadValidRoute(): void
    {
        $request = Request::create('/search/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);
        $route->load();

        $this->assertEquals('search', $request->query->get('component'));
        $this->assertEquals('display', $request->query->get('task'));
    }

    public function testLoadInvalidRouteThrowsException(): void
    {
        $request = Request::create('/invalid-path/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);

        $this->expectException(RouterException::class);
        $route->load();
    }

    public function testLoadSetsRequestAttributes(): void
    {
        $request = Request::create('/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);
        $route->load();

        $this->assertEquals('main', $request->query->get('component'));
        $this->assertEquals('home', $request->query->get('task'));
    }

    public function testLoadWithQueryString(): void
    {
        $request = Request::create('/search/?q=test&filter=active');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);
        $route->load();

        $this->assertEquals('test', $request->query->get('q'));
        $this->assertEquals('active', $request->query->get('filter'));
        $this->assertEquals('search', $request->query->get('component'));
    }

    public function testLoadKeepsTheDecodedQueryValues(): void
    {
        $request = Request::create('/search/?q=caf%C3%A9+au+lait&mail=a%2Bb%40c.fr&a[]=1&a[]=2&flag');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);
        $route->load();

        $this->assertSame('café au lait', $request->query->get('q'));
        $this->assertSame('a+b@c.fr', $request->query->get('mail'));
        $this->assertSame(['1', '2'], $request->query->all('a'));
        $this->assertSame('', $request->query->get('flag'));
        $this->assertSame(['q', 'mail', 'a', 'flag', 'component', 'task'], array_keys($request->query->all()), 'no encoded junk key');
    }

    public function testARouteVariableWinsOverTheQueryString(): void
    {
        $request = Request::create('/search/?component=other&q=x');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);
        $route->load();

        $this->assertSame('search', $request->query->get('component'));
        $this->assertSame('x', $request->query->get('q'));
    }

    public function testExceptionContainsRequestInfo(): void
    {
        $request = Request::create('/invalid-route/');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        $route = new Route($router, $request);

        try {
            $route->load();
            $this->fail('Expected RouterException to be thrown');
        } catch (RouterException $e) {
            $this->assertNotEmpty($e->getRequestUri());
            $this->assertNotEmpty($e->getRequestPath());
        }
    }

    // 3.0.0

    /** a parameter named by digits is an int array key, which InputBag::set() refuses under strict types */
    public function testANumericQueryParameterDoesNotBreakTheRoute(): void
    {
        $request = Request::create('/search/?123=x&0=y&q=z');
        $router = new Router($this->routesPath, $request);
        $router->addYml('routes.yml');

        (new Route($router, $request))->load();

        $this->assertSame('x', $request->query->get('123'));
        $this->assertSame('y', $request->query->get('0'));
        $this->assertSame('z', $request->query->get('q'));
        $this->assertSame('search', $request->query->get('component'));
    }

    public function testARouteTakesAnyRouter(): void
    {
        $this->expectException(RouterException::class);
        $this->expectExceptionMessage('Route not found');

        (new Route(new NullRouter(), Request::create('/')))->load();
    }

    public function testAJsonRouteIsJson(): void
    {
        $request = Request::create('/data/');
        $router = new class extends NullRouter {
            public function match(?string $pathinfo = null): array
            {
                return ['_route' => 'data', '_format' => 'json', 'component' => 'api'];
            }
        };

        $route = new Route($router, $request);
        $route->load();

        $this->assertTrue($route->isJson());
        $this->assertSame('data', $request->attributes->get('_route'));
        $this->assertSame(['component' => 'api'], $request->query->all());
    }
}
