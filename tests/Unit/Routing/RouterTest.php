<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use Everfrost\Silverweave\Routing\Route;
use Everfrost\Silverweave\Routing\Router;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testItFindsAMatchingRoute(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        $router = new Router();

        $router->add($route);

        $request = new Request('GET', '/status');
        self::assertSame($route, $router->match($request));
    }

    public function testItReturnsNullWhenNoRouteMatches(): void
    {
        $router = new Router();

        $router->add(new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',])));
        $request = new Request('GET', '/projects');

        self::assertNull($router->match($request));
    }

    public function testItDistinguishesHttpMethods(): void
    {
        $getRoute = new Route('GET', '/projects', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        $postRoute = new Route('POST', '/projects', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        $router = new Router();

        $router->add($getRoute);
        $router->add($postRoute);

        $request = new Request('POST', '/projects');
        self::assertSame($postRoute, $router->match($request));
    }

    public function testItFindsDynamicRoutes(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $router->add($route);

        $request = new Request('GET', '/projects/42');

        self::assertSame($route, $router->match($request));
    }

    public function testItResolvesStaticRoutes(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/status',
            static fn (Request $request): Response => Response::text('OK')
        );

        $router->add($route);

        $match = $router->resolve(new Request('GET', '/status'));

        self::assertNotNull($match);
        self::assertSame($route, $match->route());
        self::assertSame([], $match->parameters());
    }

    public function testItResolvesDynamicRoutesWithParameters(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/clients/{clientId}/projects/{projectId}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $router->add($route);

        $match = $router->resolve(
            new Request('GET', '/clients/15/projects/42')
        );

        self::assertNotNull($match);
        self::assertSame($route, $match->route());
        self::assertSame(
            [
                'clientId' => '15',
                'projectId' => '42',
            ],
            $match->parameters()
        );
    }

    public function testItResolvesOptionalParameters(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/projects/{id?}',
                static fn (Request $request): Response => Response::text('OK')
            )
        );

        $match = $router->resolve(new Request('GET', '/projects'));

        self::assertNotNull($match);
        self::assertSame([], $match->parameters());

        $match = $router->resolve(new Request('GET', '/projects/42'));

        self::assertNotNull($match);
        self::assertSame('42', $match->parameter('id'));
    }

    public function testItReturnsNullWhenResolutionFails(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/projects/{id}',
                static fn (Request $request): Response => Response::text('OK'),
                constraints: [
                    'id' => '[0-9]+',
                ]
            )
        );

        self::assertNull($router->resolve(new Request('GET', '/projects/abc')));
        self::assertNull($router->resolve(new Request('POST', '/projects/42')));
        self::assertNull($router->resolve(new Request('GET', '/clients/42')));
    }

    public function testItPreservesRegistrationOrderForEqualPriorities(): void
    {
        $router = new Router();

        $first = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('First'),
            constraints: ['id' => '[0-9]+']
        );
        $second = new Route(
            'GET',
            '/projects/{number}',
            static fn (Request $request): Response => Response::text('Second'),
            constraints: ['number' => '[0-9]{1,5}']
        );

        $router->add($first);
        $router->add($second);

        self::assertSame($first, $router->match(new Request('GET', '/projects/42')));
    }

    public function testItResolvesOrFailsSuccessfully(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $router->add($route);

        $match = $router->resolveOrFail(new Request('GET', '/projects/42'));

        self::assertSame($route, $match->route());
        self::assertSame('42', $match->parameter('id'));
    }

    public function testItThrowsWhenNoRouteExists(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/projects',
                static fn (Request $request): Response => Response::text('OK')
            )
        );

        $this->expectException(RouteNotFoundException::class);
        $this->expectExceptionMessageIs('Route not found.');

        $router->resolveOrFail(new Request('GET', '/unknown'));
    }

    public function testItThrowsWhenMethodIsNotAllowed(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/projects',
                static fn (Request $request): Response => Response::text('OK')
            )
        );
        $router->add(
            new Route(
                'POST',
                '/projects',
                static fn (Request $request): Response => Response::text('OK')
            )
        );

        $request = new Request('PUT', '/projects');

        self::assertNull($router->resolve($request));
        self::assertNull($router->match($request));

        try {
            $router->resolveOrFail($request);

            self::fail('Expected MethodNotAllowedException.');
        } catch (MethodNotAllowedException $exception) {
            self::assertSame('Method not allowed.', $exception->getMessage());
            self::assertSame(['GET', 'HEAD', 'OPTIONS', 'POST'], $exception->allowedMethods());
            self::assertSame('GET, HEAD, OPTIONS, POST', $exception->allowHeader());
        }
    }

    public function testItReturnsUniqueAllowedMethods(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');
        $router->add(new Route('POST', '/projects/new', $handler));
        $router->add(new Route('GET', '/projects/{id}', $handler));
        $router->add(new Route('GET', '/projects/new', $handler));

        self::assertSame(['GET', 'HEAD', 'OPTIONS', 'POST'], $router->allowedMethods('/projects/new'));
        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $router->allowedMethods('/projects/42'));
        self::assertSame([], $router->allowedMethods('/unknown'));
    }

    public function testItRespectsConstraintsWhenResolvingErrors(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/projects/{id}',
                static fn (Request $request): Response => Response::text('OK'),
                constraints: [
                    'id' => '[0-9]+',
                ]
            )
        );

        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $router->allowedMethods('/projects/42'));
        self::assertSame([], $router->allowedMethods('/projects/abc'));

        $this->expectException(RouteNotFoundException::class);

        $router->resolveOrFail(new Request('POST', '/projects/abc'));
    }

    public function testItFindsAllowedMethodsForOptionalPaths(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/archive/{year?}',
                static fn (Request $request): Response => Response::text('OK'),
                constraints: [
                    'year' => '[0-9]{4}',
                ]
            )
        );

        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $router->allowedMethods('/archive'));
        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $router->allowedMethods('/archive/2026'));
        self::assertSame([], $router->allowedMethods('/archive/invalid'));
    }

    public function testItFallsBackToGetForHeadRequests(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $router->add($route);

        $request = new Request('HEAD', '/projects/42');
        $match = $router->resolveOrFail($request);

        self::assertSame($route, $match->route());
        self::assertSame('42', $match->parameter('id'));
        self::assertSame('HEAD', $request->method());

        $response = ($match->route()->handler())($match->applyTo($request));

        self::assertFalse($response->allowsBody($request->method()));
    }

    public function testItPrefersExplicitHeadRoutes(): void
    {
        $router = new Router();

        $get = new Route(
            'GET',
            '/projects',
            static fn (Request $request): Response => Response::text('GET')
        );
        $head = new Route(
            'HEAD',
            '/projects',
            static fn (Request $request): Response => Response::text('HEAD')
        );

        $router->add($get);
        $router->add($head);

        $match = $router->resolveOrFail(new Request('HEAD', '/projects'));

        self::assertSame($head, $match->route());
    }

    public function testItDoesNotFallbackToPostForHeadRequests(): void
    {
        $router = new Router();

        $router->add(
            new Route(
                'POST',
                '/projects',
                static fn (Request $request): Response => Response::text('OK')
            )
        );

        $request = new Request('HEAD', '/projects');

        self::assertNull($router->resolve($request));
        self::assertSame(['OPTIONS', 'POST'], $router->allowedMethods('/projects'));

        $this->expectException(MethodNotAllowedException::class);

        $router->resolveOrFail($request);
    }

    public function testItResolvesAutomaticOptions(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->add(new Route('GET', '/projects', $handler));
        $router->add(new Route('POST', '/projects', $handler));

        $request = new Request('OPTIONS', '/projects');

        $match = $router->resolveOrFail($request);

        self::assertSame('OPTIONS', $match->route()->method());

        $response = ($match->route()->handler())($match->applyTo($request));

        self::assertSame(204, $response->status());
        self::assertSame('', $response->body());

        self::assertSame('GET, HEAD, OPTIONS, POST', $response->header('Allow'));
    }

    public function testItPrefersExplicitOptionsRoutes(): void
    {
        $router = new Router();
        $router->add(
            new Route(
                'GET',
                '/projects',
                static fn (Request $request): Response => Response::text('OK')
            )
        );

        $options = new Route(
            'OPTIONS',
            '/projects',
            static fn (Request $request): Response => Response::text('Custom')
        );

        $router->add($options);

        $match = $router->resolveOrFail(new Request('OPTIONS', '/projects'));

        self::assertSame($options, $match->route());
    }

    public function testItRejectsOptionsForUnknownPaths(): void
    {
        $router = new Router();

        $router->add(
            new Route(
                'GET',
                '/projects',
                static fn (Request $request): Response => Response::text('OK')
            )
        );

        $request = new Request('OPTIONS', '/unknown');

        self::assertNull($router->resolve($request));

        $this->expectException(
            RouteNotFoundException::class
        );

        $router->resolveOrFail($request);
    }

    public function testItRespectsConstraintsForAutomaticMethods(): void
    {
        $router = new Router();

        $router->add(
            new Route(
                'GET',
                '/projects/{id}',
                static fn (Request $request): Response => Response::text('OK'),
                constraints: [
                    'id' => '[0-9]+',
                ]
            )
        );

        $match = $router->resolveOrFail(new Request('OPTIONS', '/projects/42'));

        self::assertSame('42', $match->parameter('id'));
        self::assertNull($router->resolve(new Request('HEAD', '/projects/abc')));
        self::assertNull($router->resolve(new Request('OPTIONS', '/projects/abc')));
    }

    public function testItDoesNotDuplicateAutomaticMethods(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->add(new Route('GET', '/projects', $handler));
        $router->add(new Route('HEAD', '/projects', $handler));
        $router->add(new Route('OPTIONS', '/projects', $handler));

        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $router->allowedMethods('/projects'));
    }

    public function testItFindsNamedRoutes(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/projects',
            static fn (Request $request): Response => Response::text('OK'),
            name: 'projects.index'
        );

        $router->add($route);

        self::assertSame($route, $router->named('projects.index'));
        self::assertNull($router->named('unknown'));
    }

    public function testItGeneratesUrlsFromNamedRoutes(): void
    {
        $router = new Router();

        $router->add(
            new Route(
                'GET',
                '/projects/{id}',
                static fn (Request $request): Response => Response::text('OK'),
                constraints: ['id' => '[0-9]+'],
                name: 'projects.show'
            )
        );

        $path = $router->url('projects.show', ['id' => 42]);

        self::assertSame('/projects/42', $path);

        $match = $router->resolveOrFail(new Request('GET', $path));

        self::assertSame('42', $match->parameter('id'));
        self::assertSame('projects.show', $match->route()->name());
    }

    public function testItRejectsUnknownRouteNames(): void
    {
        $router = new Router();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unknown route name: projects.show');

        $router->url('projects.show');
    }

    public function testItRejectsDuplicateRouteNames(): void
    {
        $router = new Router();

        $handler = static fn (Request $request): Response => Response::text('OK');

        $router->add(
            new Route(
                'GET',
                '/projects',
                $handler,
                name: 'projects.index'
            )
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Duplicate route name: projects.index');

        $router->add(
            new Route(
                'POST',
                '/projects',
                $handler,
                name: 'projects.index'
            )
        );
    }
}
