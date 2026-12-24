<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Middleware;

use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MiddlewarePipelineTest extends TestCase
{
    public function testItHandlesRequestsWithoutMiddleware(): void
    {
        $pipeline = new MiddlewarePipeline();

        $request = new Request('GET', '/status');
        $expected = Response::text('OK');

        $response = $pipeline->handle(
            $request,
            static fn (Request $request): Response => $expected
        );

        self::assertSame($expected, $response);
    }


    public function testItExecutesMiddlewaresInOrder(): void
    {
        $pipeline = new MiddlewarePipeline();

        $global = $this->createMock(MiddlewareInterface::class);

        $global->expects(self::once())->method('process')
            ->willReturnCallback(
                static function (Request $request, Closure $next): Response {
                    /** @var Closure(Request): Response $next */

                    self::assertNull($request->attribute('stage'));

                    $response = $next($request->withAttribute('stage', 'global'));

                    self::assertSame('route', $response->header('X-Stage'));

                    return $response->withHeader('X-Stage', 'global');
                }
            );

        $route = $this->createMock(MiddlewareInterface::class);
        $route->expects(self::once())->method('process')
            ->willReturnCallback(
                static function (Request $request, Closure $next): Response {
                    /** @var Closure(Request): Response $next */

                    self::assertSame('global', $request->attribute('stage'));

                    $response = $next($request->withAttribute('stage', 'route'));

                    self::assertSame('handler', $response->header('X-Stage'));

                    return $response->withHeader('X-Stage', 'route');
                }
            );

        $pipeline->add($global);

        $request = new Request('GET', '/projects');

        $response = $pipeline->handle(
            $request,
            static function (Request $request): Response {
                self::assertSame('route', $request->attribute('stage'));

                return Response::text('OK')->withHeader('X-Stage', 'handler');
            },
            [$route]
        );

        self::assertSame('global', $response->header('X-Stage'));
        self::assertNull($request->attribute('stage'));
    }


    public function testItCanShortCircuitThePipeline(): void
    {
        $pipeline = new MiddlewarePipeline();

        $guard = $this->createMock(MiddlewareInterface::class);

        $guard->expects(self::once())->method('process')
            ->willReturn(Response::text('Forbidden', 403));

        $pipeline->add($guard);

        $route = $this->createMock(MiddlewareInterface::class);
        $route->expects(self::never())->method('process');

        $response = $pipeline->handle(
            new Request('GET', '/private'),
            static function (Request $request): Response {
                throw new RuntimeException(
                    'Handler must not be executed.'
                );
            },
            [$route]
        );

        self::assertSame(403, $response->status());
        self::assertSame('Forbidden', $response->body());
    }


    public function testRouteMiddlewaresDoNotLeak(): void
    {
        $pipeline = new MiddlewarePipeline();

        $guard = $this->createMock(MiddlewareInterface::class);
        $guard->expects(self::once())->method('process')
            ->willReturn(Response::text('Unauthorized', 401));

        $handler = static fn (Request $request): Response => Response::text('OK');

        $privateResponse = $pipeline->handle(
            new Request('GET', '/private'),
            $handler,
            [$guard]
        );

        $publicResponse = $pipeline->handle(new Request('GET', '/public'), $handler);

        self::assertSame(401, $privateResponse->status());
        self::assertSame(200, $publicResponse->status());
    }


    public function testItPropagatesExceptions(): void
    {
        $pipeline = new MiddlewarePipeline();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Handler failure.');

        $pipeline->handle(
            new Request('GET', '/failure'),
            static function (Request $request): Response {
                throw new RuntimeException('Handler failure.');
            }
        );
    }
}
