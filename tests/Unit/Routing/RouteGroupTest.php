<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Routing\Route;
use Everfrost\Silverweave\Routing\RouteGroup;
use Everfrost\Silverweave\Routing\Router;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RouteGroupTest extends TestCase
{
    public function testItAppliesGroupPrefixes(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK'),
            constraints: ['id' => '[0-9]+'],
            name: 'projects.show'
        );

        $router->group(
            '/api/v1',
            static function (RouteGroup $group) use ($route): void {
                $group->add($route);
            },
            namePrefix: 'api.v1'
        );

        $match = $router->resolveOrFail(new Request('GET', '/api/v1/projects/42'));

        self::assertSame('/api/v1/projects/{id}', $match->route()->path());
        self::assertSame('api.v1.projects.show', $match->route()->name());
        self::assertSame('42', $match->parameter('id'));
        self::assertSame(
            '/api/v1/projects/42',
            $router->url(
                'api.v1.projects.show',
                ['id' => 42]
            )
        );
        self::assertNull($router->resolve(new Request('GET', '/api/v1/projects/abc')));
        self::assertSame('/projects/{id}', $route->path());
        self::assertSame('projects.show', $route->name());
        self::assertNotSame($route, $match->route());
    }

    public function testItHandlesRootPaths(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->group(
            '/api/',
            static function (RouteGroup $group) use ($handler): void {
                $group->add(new Route('GET', '/', $handler, name: 'api.index'));
            }
        );
        $router->group(
            '/',
            static function (RouteGroup $group) use ($handler): void {
                $group->add(new Route('GET', '/status', $handler, name: 'status'));
            }
        );

        self::assertSame('/api', $router->url('api.index'));
        self::assertSame('/status', $router->url('status'));
        self::assertNotNull($router->resolve(new Request('GET', '/api')));
    }

    public function testItSupportsNestedGroups(): void
    {
        $router = new Router();

        $logging = $this->createStub(MiddlewareInterface::class);
        $authentication = $this->createStub(MiddlewareInterface::class);
        $authorization = $this->createStub(MiddlewareInterface::class);

        $router->group(
            '/api',
            static function (RouteGroup $group) use ($authentication, $authorization): void {
                $group->group(
                    '/admin',
                    static function (RouteGroup $admin) use ($authorization): void {
                        $admin->add(
                            new Route(
                                'GET',
                                '/users/{id}',
                                static fn (Request $request): Response => Response::text('OK'),
                                [$authorization],
                                name: 'users.show'
                            )
                        );
                    },
                    [$authentication],
                    'admin'
                );
            },
            [$logging],
            'api'
        );

        $match = $router->resolveOrFail(new Request('GET', '/api/admin/users/42'));

        self::assertSame('/api/admin/users/{id}', $match->route()->path());
        self::assertSame('api.admin.users.show', $match->route()->name());
        self::assertSame(
            [
                $logging,
                $authentication,
                $authorization,
            ],
            $match->route()->middlewares()
        );
        self::assertSame('42', $match->parameter('id'));
        self::assertSame('/api/admin/users/42', $router->url('api.admin.users.show', ['id' => 42]));
    }

    public function testItKeepsGroupsIsolated(): void
    {
        $router = new Router();

        $middleware = $this->createStub(MiddlewareInterface::class);

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->group(
            '/api',
            static function (RouteGroup $group) use ($handler): void {
                $group->add(new Route('GET', '/projects', $handler));
            },
            [$middleware],
            'api'
        );
        $router->add(new Route('GET', '/status', $handler));

        $grouped = $router->resolveOrFail(new Request('GET', '/api/projects'));
        $outside = $router->resolveOrFail(new Request('GET', '/status'));

        self::assertNull($grouped->route()->name());
        self::assertSame([$middleware], $grouped->route()->middlewares());
        self::assertSame([], $outside->route()->middlewares());
        self::assertNull($router->resolve(new Request('GET', '/projects')));
    }

    public function testItRejectsDuplicateGroupedRouteNames(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->group(
            '/api',
            static function (RouteGroup $group) use ($handler): void {
                $group->add(new Route('GET', '/projects', $handler, name: 'projects.index'));
            },
            namePrefix: 'api'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Duplicate route name: api.projects.index');

        $router->add(new Route('GET', '/other', $handler, name: 'api.projects.index'));
    }

    public function testItRejectsDynamicGroupPrefixes(): void
    {
        $router = new Router();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route group prefix.');

        new RouteGroup($router, '/clients/{id}');
    }

    public function testItRejectsInvalidNamePrefixes(): void
    {
        $router = new Router();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route group name prefix.');

        new RouteGroup($router, '/api', namePrefix: 'invalid prefix');
    }

    public function testItRejectsInvalidNestedPrefixes(): void
    {
        $router = new Router();

        $group = new RouteGroup($router, '/api');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route path.');

        $group->group(
            'admin',
            static function (RouteGroup $admin): void {
            }
        );
    }
}
