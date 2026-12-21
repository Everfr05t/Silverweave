<?php


declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Routing;

use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use Everfrost\Silverweave\Routing\RouteGroup;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RoutingIntegrationTest extends TestCase
{
    public function testItHandlesARequestThroughNestedGroups(): void
    {
        $router = new Router();

        $apiMiddleware = $this->createStub(MiddlewareInterface::class);
        $versionMiddleware = $this->createStub(MiddlewareInterface::class);
        $routeMiddleware = $this->createStub(MiddlewareInterface::class);

        $router->group(
            '/api',
            static function (RouteGroup $api) use ($versionMiddleware, $routeMiddleware): void {
                $api->group(
                    '/v1',
                    static function (RouteGroup $version) use ($routeMiddleware): void {
                        $version->get(
                            '/projects/{id}',
                            static function (Request $request): Response {
                                return Response::json(['parameters' => $request->attribute('route.parameters'),
                                    'filter' => $request->query('filter'),
                                    'trace' => $request->attribute('trace'),
                                ]);
                            },
                            middlewares: [$routeMiddleware],
                            constraints: ['id' => '[0-9]+'],
                            name: 'projects.show'
                        );
                    },
                    middlewares: [$versionMiddleware],
                    namePrefix: 'v1'
                );
            },
            middlewares: [$apiMiddleware],
            namePrefix: 'api'
        );


        $url = $router->url('api.v1.projects.show', ['id' => 42]);

        self::assertSame('/api/v1/projects/42', $url);

        $request = (new RequestFactory())->fromArrays(
            server: [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => $url . '?filter=active',
                'HTTP_ACCEPT' => 'application/json',
            ],
            query: ['filter' => 'active']
        )->withAttribute('trace', 'integration-001');

        $match = $router->resolveOrFail($request);

        self::assertSame('api.v1.projects.show', $match->route()->name());
        self::assertSame(
            [
                $apiMiddleware,
                $versionMiddleware,
                $routeMiddleware,
            ],
            $match->route()->middlewares()
        );
        self::assertSame(['id' => '42'], $match->parameters());

        $routedRequest = $match->applyTo($request);

        self::assertNull($request->attribute('route.parameters'));
        self::assertSame('application/json', $routedRequest->header('Accept'));

        $response = ($match->route()->handler())($routedRequest);

        self::assertSame(200, $response->status());
        self::assertSame('application/json; charset=utf-8', $response->header('Content-Type'));
        self::assertSame('{"parameters":{"id":"42"},"filter":"active","trace":"integration-001"}', $response->body());
    }


    public function testItHandlesOptionalParameters(): void
    {
        $router = new Router();
        $router->get(
            '/archive/{year?}/{month?}',
            static fn (Request $request): Response => Response::text('Archive'),
            constraints: [
                'year' => '[0-9]{4}',
                'month' => '[0-9]{2}',
            ],
            name: 'archive.index'
        );

        $url = $router->url('archive.index');

        self::assertSame('/archive', $url);

        $match = $router->resolveOrFail(new Request('GET', $url));

        self::assertSame([], $match->parameters());

        $url = $router->url('archive.index', ['year' => 2026]);

        self::assertSame('/archive/2026', $url);

        $match = $router->resolveOrFail(new Request('GET', $url));

        self::assertSame(['year' => '2026'], $match->parameters());

        $url = $router->url(
            'archive.index',
            [
                'year' => 2026,
                'month' => '12',
            ]
        );

        self::assertSame('/archive/2026/12', $url);

        $match = $router->resolveOrFail(new Request('GET', $url));

        self::assertSame(
            [
                'year' => '2026',
                'month' => '12',
            ],
            $match->parameters()
        );
    }


    public function testItPreservesEncodedRouteParameters(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{name}',
            static fn (Request $request): Response => Response::text('Project'),
            name: 'projects.show'
        );

        $url = $router->url('projects.show', ['name' => 'café #1']);

        self::assertSame('/projects/caf%C3%A9%20%231', $url);

        $request = (new RequestFactory())->fromArrays(
            server: [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => $url,
            ]
        );

        $match = $router->resolveOrFail($request);

        self::assertSame(['name' => 'caf%C3%A9%20%231'], $match->parameters());
    }


    public function testItReportsMethodNotAllowed(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('Project'),
            constraints: ['id' => '[0-9]+']
        );

        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $router->allowedMethods('/projects/42'));

        $this->expectException(MethodNotAllowedException::class);

        $router->resolveOrFail(new Request('POST', '/projects/42'));
    }


    public function testItReportsNotFoundWhenConstraintsFail(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('Project'),
            constraints: ['id' => '[0-9]+']
        );

        $this->expectException(RouteNotFoundException::class);

        $router->resolveOrFail(new Request('GET', '/projects/unknown'));
    }


    public function testItHandlesHeadRequests(): void
    {
        $router = new Router();
        $router->get('/projects', static fn (Request $request): Response => Response::text('Projects'));
        $request = new Request('HEAD', '/projects');

        $match = $router->resolveOrFail($request);

        self::assertSame('GET', $match->route()->method());

        $response = ($match->route()->handler())($match->applyTo($request));

        self::assertSame(200, $response->status());
        self::assertSame('Projects', $response->body());
        self::assertFalse($response->allowsBody($request->method()));
    }


    public function testItHandlesAutomaticOptions(): void
    {
        $router = new Router();

        $middleware = $this->createStub(MiddlewareInterface::class);

        $router->get(
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('Project'),
            middlewares: [$middleware]
        );
        $router->delete('/projects/{id}', static fn (Request $request): Response => Response::noContent());

        $request = new Request('OPTIONS', '/projects/42');

        $match = $router->resolveOrFail($request);

        self::assertSame('OPTIONS', $match->route()->method());
        self::assertSame([], $match->route()->middlewares());

        $response = ($match->route()->handler())($match->applyTo($request));

        self::assertSame(204, $response->status());
        self::assertSame('DELETE, GET, HEAD, OPTIONS', $response->header('Allow'));
        self::assertSame('', $response->body());
    }


    public function testExplicitOptionsOverridesAutomaticOptions(): void
    {
        $router = new Router();
        $router->get('/projects', static fn (Request $request): Response => Response::text('Projects'));
        $router->options(
            '/projects',
            static fn (Request $request): Response =>
            Response::noContent()->withHeader('X-Options', 'explicit')
        );

        $request = new Request('OPTIONS', '/projects');

        $match = $router->resolveOrFail($request);

        $response = ($match->route()->handler())($match->applyTo($request));

        self::assertSame(204, $response->status());
        self::assertSame('explicit', $response->header('X-Options'));
    }
}
