<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Routing\RouteGroup;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RouteRegistrarTest extends TestCase
{
    public function testItRegistersHttpMethods(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->get('/projects', $handler);
        $router->post('/projects', $handler);
        $router->put('/projects', $handler);
        $router->patch('/projects', $handler);
        $router->delete('/projects', $handler);
        $router->head('/projects', $handler);
        $router->options('/projects', $handler);

        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'] as $method) {
            $route = $router->match(new Request($method, '/projects'));

            self::assertNotNull($route);
            self::assertSame($method, $route->method());
            self::assertSame($handler, $route->handler());
        }
    }

    public function testItRegistersCustomHttpMethods(): void
    {
        $router = new Router();

        $router->register(
            'PROPFIND',
            '/resources',
            static fn (Request $request): Response =>
            Response::text('OK')
        );

        $route = $router->match(new Request('PROPFIND', '/resources'));

        self::assertNotNull($route);
        self::assertSame('PROPFIND', $route->method());
    }

    public function testItRegistersTypedHttpMethods(): void
    {
        $router = new Router();

        $router->register(
            HttpMethod::POST,
            '/projects',
            static fn (Request $request): Response =>
                Response::text('Created')
        );

        $route = $router->match(new Request('POST', '/projects'));

        self::assertNotNull($route);
        self::assertSame(HttpMethod::POST, $route->httpMethod());
    }

    public function testItPreservesRouteConfiguration(): void
    {
        $router = new Router();
        $middleware = $this->createStub(MiddlewareInterface::class);

        $router->get(
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('Project'),
            middlewares: [$middleware],
            constraints: ['id' => '[0-9]+'],
            name: 'projects.show'
        );

        $route = $router->match(new Request('GET', '/projects/42'));

        self::assertNotNull($route);
        self::assertSame('projects.show', $route->name());
        self::assertSame([$middleware], $route->middlewares());
        self::assertSame(['id' => '[0-9]+'], $route->constraints());
        self::assertNull($router->match(new Request('GET', '/projects/abc')));
        self::assertSame('/projects/42', $router->url('projects.show', ['id' => 42]));
    }

    public function testItRegistersRoutesInsideGroups(): void
    {
        $router = new Router();

        $parentMiddleware = $this->createStub(MiddlewareInterface::class);
        $routeMiddleware = $this->createStub(MiddlewareInterface::class);

        $router->group(
            '/api',
            static function (RouteGroup $group) use ($routeMiddleware): void {
                $group->get(
                    '/projects/{id}',
                    static fn (Request $request): Response =>
                        Response::text('Project'),
                    middlewares: [$routeMiddleware],
                    constraints: ['id' => '[0-9]+'],
                    name: 'projects.show'
                );
            },
            middlewares: [$parentMiddleware],
            namePrefix: 'api'
        );

        $route = $router->match(new Request('GET', '/api/projects/42'));

        self::assertNotNull($route);
        self::assertSame('api.projects.show', $route->name());
        self::assertSame([$parentMiddleware, $routeMiddleware], $route->middlewares());
        self::assertSame(
            '/api/projects/42',
            $router->url(
                'api.projects.show',
                ['id' => 42]
            )
        );
    }
}
