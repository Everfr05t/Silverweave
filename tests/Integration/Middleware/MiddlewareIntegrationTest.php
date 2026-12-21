<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Middleware;

use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\RouteGroup;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MiddlewareIntegrationTest extends TestCase
{
    public function testItExecutesInheritedMiddlewaresInOrder(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::traceMiddleware('global'));

        $router->group(
            '/api',
            static function (RouteGroup $api): void {
                $api->group(
                    '/v1',
                    static function (RouteGroup $version): void {
                        $version->get(
                            '/projects/{id}',
                            static fn (Request $request): Response =>
                                Response::json([
                                    'trace' => $request->attribute('middleware.trace'),
                                    'parameters' => $request->attribute('route.parameters')
                                ]),
                            middlewares: [self::traceMiddleware('route')],
                            name: 'projects.show'
                        );
                    },
                    middlewares: [self::traceMiddleware('version')],
                    namePrefix: 'v1'
                );
            },
            middlewares: [self::traceMiddleware('api')],
            namePrefix: 'api'
        );

        $request = new Request('GET', $router->url('api.v1.projects.show', ['id' => 42]));

        $response = self::dispatch($router, $pipeline, $request);

        self::assertSame(200, $response->status());
        self::assertSame('{"trace":"global>api>version>route>","parameters":{"id":"42"}}', $response->body());
        self::assertSame(['route', 'version', 'api', 'global'], $response->headerValues('X-Middleware'));
        self::assertNull($request->attribute('middleware.trace'));
    }

    public function testItProtectsHeadFallback(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();

        $guard = $this->createMock(MiddlewareInterface::class);
        $guard->expects(self::once())->method('process')
            ->willReturn(Response::text('Unauthorized', 401));

        $router->get(
            '/private',
            static function (Request $request): Response {
                throw new RuntimeException('Handler must not be executed.');
            },
            middlewares: [$guard]
        );

        $request = new Request('HEAD', '/private');

        $response = self::dispatch($router, $pipeline, $request);

        self::assertSame(401, $response->status());
        self::assertFalse($response->allowsBody($request->method()));
    }

    public function testAutomaticOptionsRunsGlobalMiddlewares(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::traceMiddleware('global'));

        $guard = $this->createMock(MiddlewareInterface::class);
        $guard->expects(self::never())->method('process');

        $router->get(
            '/projects',
            static function (Request $request): Response {
                throw new RuntimeException('GET handler must not be executed.');
            },
            middlewares: [$guard]
        );

        $response = self::dispatch($router, $pipeline, new Request('OPTIONS', '/projects'));

        self::assertSame(204, $response->status());
        self::assertSame('GET, HEAD, OPTIONS', $response->header('Allow'));
        self::assertSame(['global'], $response->headerValues('X-Middleware'));
    }

    public function testExplicitOptionsRunsRouteMiddlewares(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::traceMiddleware('global'));

        $router->get('/projects', static fn (Request $request): Response => Response::text('Projects'));
        $router->options(
            '/projects',
            static fn (Request $request): Response => Response::noContent(),
            middlewares: [self::traceMiddleware('options')]
        );

        $response = self::dispatch($router, $pipeline, new Request('OPTIONS', '/projects'));

        self::assertSame(204, $response->status());
        self::assertSame(['options', 'global'], $response->headerValues('X-Middleware'));
    }

    public function testRouteMiddlewaresDoNotLeakBetweenRequests(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::traceMiddleware('global'));

        $router->get(
            '/private',
            static fn (Request $request): Response => Response::text('Private'),
            middlewares: [self::traceMiddleware('private')]
        );
        $router->get('/public', static fn (Request $request): Response => Response::text('Public'));

        $privateResponse = self::dispatch($router, $pipeline, new Request('GET', '/private'));

        $publicResponse = self::dispatch($router, $pipeline, new Request('GET', '/public'));

        self::assertSame(['private', 'global'], $privateResponse->headerValues('X-Middleware'));
        self::assertSame(
            ['global'],
            $publicResponse->headerValues('X-Middleware')
        );
    }

    private static function dispatch(Router $router, MiddlewarePipeline $pipeline, Request $request): Response
    {
        $match = $router->resolveOrFail($request);
        $route = $match->route();

        return $pipeline->handle($match->applyTo($request), $route->handler(), $route->middlewares());
    }

    private static function traceMiddleware(string $name): MiddlewareInterface
    {
        return new class ($name) implements MiddlewareInterface {
            public function __construct(private readonly string $name)
            {
            }

            /**
             * @param Closure(Request): Response $next
             */
            public function process(Request $request, Closure $next): Response
            {
                $trace = $request->attribute('middleware.trace', '');

                if (!is_string($trace)) {
                    throw new RuntimeException('Invalid middleware trace.');
                }

                $request = $request->withAttribute('middleware.trace', $trace . $this->name . '>');

                return $next($request)->withAddedHeader('X-Middleware', $this->name);
            }
        };
    }
}
