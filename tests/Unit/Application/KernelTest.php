<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Application;

use Closure;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class KernelTest extends TestCase
{
    public function testItHandlesMatchingRoutes(): void
    {
        $router = new Router();
        $router->get(
            '/status',
            static fn (Request $request): Response => Response::json(['status' => 'ok'])
        );

        $kernel = new Kernel($router, new MiddlewarePipeline(), new ExceptionHandler());

        $response = $kernel->handle(new Request('GET', '/status'));

        self::assertSame(200, $response->status());
        self::assertSame('{"status":"ok"}', $response->body());
    }

    public function testItAppliesParametersBeforeMiddleware(): void
    {
        $router = new Router();

        $middleware = new class () implements MiddlewareInterface {
            /**
             * @param Closure(Request): Response $next
             */
            public function process(Request $request, Closure $next): Response
            {
                $parameters = $request->attribute('route.parameters');

                return $next($request)->withHeader(
                    'X-Parameters',
                    $parameters === ['id' => '42'] ? 'matched' : 'missing'
                );
            }
        };

        $router->get(
            '/projects/{id}',
            static fn (Request $request): Response =>
                Response::json([
                    'parameters' => $request->attribute('route.parameters')
                ]),
            middlewares: [$middleware]
        );

        $kernel = new Kernel($router, new MiddlewarePipeline(), new ExceptionHandler());

        $request = new Request('GET', '/projects/42');

        $response = $kernel->handle($request);

        self::assertSame(200, $response->status());
        self::assertSame('{"parameters":{"id":"42"}}', $response->body());
        self::assertSame('matched', $response->header('X-Parameters'));
        self::assertNull($request->attribute('route.parameters'));
    }

    public function testItExecutesGlobalMiddlewareOnRoutingErrors(): void
    {
        $router = new Router();
        $pipeline = new MiddlewarePipeline();

        $router->get(
            '/projects',
            static fn (Request $request): Response => Response::text('Projects')
        );

        $pipeline->add(new class () implements MiddlewareInterface {
            /**
             * @param Closure(Request): Response $next
             */
            public function process(Request $request, Closure $next): Response
            {
                return $next($request)->withHeader('X-Global', 'executed');
            }
        });

        $kernel = new Kernel($router, $pipeline, new ExceptionHandler());

        $notFound = $kernel->handle(new Request('GET', '/unknown'));

        self::assertSame(404, $notFound->status());
        self::assertSame('executed', $notFound->header('X-Global'));

        $notAllowed = $kernel->handle(new Request('POST', '/projects'));

        self::assertSame(405, $notAllowed->status());
        self::assertSame('GET, HEAD, OPTIONS', $notAllowed->header('Allow'));
        self::assertSame('executed', $notAllowed->header('X-Global'));
    }

    public function testItHandlesHandlerExceptions(): void
    {
        $router = new Router();
        $router->get(
            '/failure',
            static function (Request $request): Response {
                throw new RuntimeException('Handler failure.');
            }
        );

        $kernel = new Kernel(
            $router,
            new MiddlewarePipeline(),
            new ExceptionHandler(
                mapper: new ExceptionMapper(debug: true)
            )
        );

        $response = $kernel->handle(new Request('GET', '/failure'));

        self::assertSame(500, $response->status());
        self::assertStringContainsString('Handler failure.', $response->body());
    }

    public function testItHandlesMiddlewareExceptions(): void
    {
        $router = new Router();
        $pipeline = new MiddlewarePipeline();

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware->expects(self::once())->method('process')
            ->willThrowException(new RuntimeException('Middleware failure.'));

        $pipeline->add($middleware);

        $router->get(
            '/status',
            static fn (Request $request): Response => Response::text('OK')
        );

        $kernel = new Kernel($router, $pipeline, new ExceptionHandler());

        $response = $kernel->handle(new Request('GET', '/status'));

        self::assertSame(500, $response->status());
        self::assertSame('{"error":"Internal Server Error"}', $response->body());
    }

    public function testItSupportsCustomExceptionHandlers(): void
    {
        $router = new Router();

        $exception = new RuntimeException('Application failure.');

        $expected = Response::text('Custom error', 503);

        $exceptionHandler = $this->createMock(ExceptionHandlerInterface::class);

        $exceptionHandler->expects(self::once())->method('handle')->with($exception)->willReturn($expected);

        $router->get(
            '/failure',
            static function (Request $request) use ($exception): Response {
                throw $exception;
            }
        );

        $kernel = new Kernel($router, new MiddlewarePipeline(), $exceptionHandler);

        $response = $kernel->handle(new Request('GET', '/failure'));

        self::assertSame($expected, $response);
    }

    public function testItPreservesHeadFallbackMiddlewares(): void
    {
        $router = new Router();

        $guard = $this->createMock(MiddlewareInterface::class);
        $guard->expects(self::once())->method('process')
            ->willReturn(Response::text('Unauthorized', 401));

        $router->get(
            '/private',
            static fn (Request $request): Response => Response::text('Private'),
            middlewares: [$guard]
        );

        $kernel = new Kernel($router, new MiddlewarePipeline(), new ExceptionHandler());

        $request = new Request('HEAD', '/private');

        $response = $kernel->handle($request);

        self::assertSame(401, $response->status());
        self::assertFalse($response->allowsBody($request->method()));
    }

    public function testItHandlesAutomaticOptions(): void
    {
        $router = new Router();

        $guard = $this->createMock(MiddlewareInterface::class);
        $guard->expects(self::never())->method('process');

        $router->get(
            '/projects',
            static fn (Request $request): Response => Response::text('Projects'),
            middlewares: [$guard]
        );

        $kernel = new Kernel($router, new MiddlewarePipeline(), new ExceptionHandler());

        $response = $kernel->handle(new Request('OPTIONS', '/projects'));

        self::assertSame(204, $response->status());
        self::assertSame('GET, HEAD, OPTIONS', $response->header('Allow'));
    }
}
