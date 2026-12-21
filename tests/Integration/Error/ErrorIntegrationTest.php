<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Error;

use Closure;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

final class ErrorIntegrationTest extends TestCase
{
    public function testItHandlesInvalidJsonRequests(): void
    {
        $response = self::dispatch(
            static fn (): Request =>
                (new RequestFactory())->fromArrays(
                    server: [
                        'REQUEST_METHOD' => 'POST',
                        'REQUEST_URI' => '/projects',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                    rawBody: '{"invalid":'
                ),
            new Router(),
            new ExceptionHandler()
        );

        self::assertSame(400, $response->status());
        self::assertSame('{"error":"Invalid JSON request body"}', $response->body());
    }

    public function testItHandlesOversizedJsonRequests(): void
    {
        $response = self::dispatch(
            static fn (): Request =>
                (new RequestFactory())->fromArrays(
                    server: [
                        'REQUEST_METHOD' => 'POST',
                        'REQUEST_URI' => '/projects',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                    rawBody: str_repeat(' ', 1048577)
                ),
            new Router(),
            new ExceptionHandler()
        );

        self::assertSame(413, $response->status());
        self::assertSame('{"error":"Request body too large"}', $response->body());
    }

    public function testItRendersRoutingErrorsAsHtml(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('Project'),
            constraints: ['id' => '[0-9]+']
        );

        $response = self::dispatch(
            static fn (): Request => new Request('GET', '/projects/unknown'),
            $router,
            new ExceptionHandler(
                renderer: new HtmlErrorRenderer()
            )
        );

        self::assertSame(404, $response->status());
        self::assertSame('text/html; charset=utf-8', $response->header('Content-Type'));
        self::assertStringContainsString('<h1>404 Not Found</h1>', $response->body());
    }

    public function testItPreservesAllowedMethodsOnRoutingErrors(): void
    {
        $router = new Router();
        $router->get(
            '/projects',
            static fn (Request $request): Response => Response::text('Projects')
        );
        $router->post('/projects', static fn (Request $request): Response => Response::noContent());

        $response = self::dispatch(
            static fn (): Request => new Request('PUT', '/projects'),
            $router,
            new ExceptionHandler()
        );

        self::assertSame(405, $response->status());
        self::assertSame('GET, HEAD, OPTIONS, POST', $response->header('Allow'));
        self::assertSame('{"error":"Method Not Allowed"}', $response->body());
    }

    public function testItHandlesExceptionsThrownByMiddleware(): void
    {
        $router = new Router();
        $pipeline = new MiddlewarePipeline();

        $middleware = $this->createMock(MiddlewareInterface::class);

        $middleware->expects(self::once())->method('process')
            ->willThrowException(new RuntimeException('Middleware failure.'));

        $pipeline->add($middleware);

        $router->get(
            '/projects',
            static fn (Request $request): Response => Response::text('Projects')
        );

        $response = self::dispatch(
            static fn (): Request => new Request('GET', '/projects'),
            $router,
            new ExceptionHandler(),
            $pipeline
        );

        self::assertSame(500, $response->status());
        self::assertSame('{"error":"Internal Server Error"}', $response->body());
    }


    public function testItHandlesHandlerExceptionsInDebugMode(): void
    {
        $router = new Router();
        $router->get(
            '/failure',
            static function (Request $request): Response {
                throw new RuntimeException('Handler failure.');
            }
        );

        $response = self::dispatch(
            static fn (): Request => new Request('GET', '/failure'),
            $router,
            new ExceptionHandler(
                mapper: new ExceptionMapper(debug: true)
            )
        );

        self::assertSame(500, $response->status());
        self::assertSame(
            '{"error":"Internal Server Error","exception":"RuntimeException","message":"Handler failure."}',
            $response->body()
        );
    }


    /**
     * @param Closure(): Request $requestFactory
     */
    private static function dispatch(Closure $requestFactory, Router $router, ExceptionHandlerInterface $errorHandler, ?MiddlewarePipeline $pipeline = null): Response
    {
        try {
            $request = $requestFactory();
            $match = $router->resolveOrFail($request);
            $route = $match->route();

            return ($pipeline ?? new MiddlewarePipeline())->handle(
                $match->applyTo($request),
                $route->handler(),
                $route->middlewares()
            );
        } catch (Throwable $exception) {
            return $errorHandler->handle($exception);
        }
    }
}
