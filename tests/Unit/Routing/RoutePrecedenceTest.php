<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Routing\RouteGroup;
use Everfrost\Silverweave\Routing\Router;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RoutePrecedenceTest extends TestCase
{
    public function testStaticRoutesTakePrecedence(): void
    {
        $router = new Router();
        $router->get('/projects/{id}', self::handler());
        $router->get('/projects/create', self::handler());

        $route = $router->match(new Request('GET', '/projects/create'));

        self::assertNotNull($route);
        self::assertSame('/projects/create', $route->path());
    }

    public function testConstrainedRoutesTakePrecedence(): void
    {
        $router = new Router();
        $router->get('/projects/{slug}', self::handler());
        $router->get('/projects/{id}', self::handler(), constraints: ['id' => '[0-9]+']);

        $route = $router->match(new Request('GET', '/projects/42'));

        self::assertNotNull($route);
        self::assertSame('/projects/{id}', $route->path());

        $fallback = $router->match(new Request('GET', '/projects/example'));

        self::assertNotNull($fallback);
        self::assertSame('/projects/{slug}', $fallback->path());
    }

    public function testShorterRoutesTakePrecedence(): void
    {
        $router = new Router();
        $router->get('/projects/{id?}', self::handler());
        $router->get('/projects', self::handler());

        $route = $router->match(new Request('GET', '/projects'));

        self::assertNotNull($route);
        self::assertSame('/projects', $route->path());
    }

    public function testEqualPrioritiesPreserveOrder(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{id}',
            self::handler(),
            constraints: ['id' => '[0-9]+'],
            name: 'projects.first'
        );
        $router->get(
            '/projects/{number}',
            self::handler(),
            constraints: ['number' => '[0-9]{1,5}'],
            name: 'projects.second'
        );

        $route = $router->match(new Request('GET', '/projects/42'));

        self::assertNotNull($route);
        self::assertSame('projects.first', $route->name());
    }

    public function testItRejectsDuplicateRoutes(): void
    {
        $router = new Router();
        $router->get('/projects', self::handler());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Duplicate route: GET /projects');

        $router->get('/projects', self::handler());
    }

    public function testItRejectsEquivalentRoutes(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{id}',
            self::handler(),
            constraints: ['id' => '[0-9]+']
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Duplicate route: GET /projects/{projectId}');

        $router->get(
            '/projects/{projectId}',
            self::handler(),
            constraints: ['projectId' => '[0-9]+']
        );
    }

    public function testItAllowsDifferentHttpMethods(): void
    {
        $router = new Router();
        $router->get('/projects', self::handler());
        $router->post('/projects', self::handler());

        $get = $router->match(new Request('GET', '/projects'));
        $post = $router->match(new Request('POST', '/projects'));

        self::assertNotNull($get);
        self::assertNotNull($post);
        self::assertSame('GET', $get->method());
        self::assertSame('POST', $post->method());
    }

    public function testItRejectsDuplicatesFromGroups(): void
    {
        $router = new Router();
        $router->get('/api/projects', self::handler());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Duplicate route: GET /api/projects');

        $router->group(
            '/api',
            static function (RouteGroup $group): void {
                $group->get('/projects', self::handler());
            }
        );
    }

    public function testRejectedRoutesAreNotRegistered(): void
    {
        $router = new Router();
        $router->get('/projects', self::handler(), name: 'projects.index');

        try {
            $router->get('/projects', self::handler(), name: 'projects.duplicate');

            self::fail('Expected duplicate route rejection.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Duplicate route: GET /projects', $exception->getMessage());
        }

        self::assertNull($router->named('projects.duplicate'));
        self::assertNotNull($router->named('projects.index'));
    }

    /**
     * @return Closure(Request): Response
     */
    private static function handler(): Closure
    {
        return static fn (Request $request): Response => Response::text('OK');
    }
}
