<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Application;

use Closure;
use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApplicationIntegrationTest extends TestCase
{
    public function testItHandlesACompleteHttpRequest(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::globalMiddleware());

        $router->post(
            '/projects/{id}',
            static fn (Request $request): Response =>
                Response::json([
                    'parameters' => $request->attribute('route.parameters'),
                    'name' => $request->input('name'),
                    'source' => $request->query('source'),
                    'global' => $request->attribute('global.context'),
                ], 201),
            constraints: ['id' => '[0-9]+'],
            name: 'projects.create'
        );

        $application = self::application($router, $pipeline);

        $url = $router->url('projects.create', ['id' => 42]);

        $result = $application->process(
            static fn (): Request => (new RequestFactory())->fromArrays(
                server: [
                        'REQUEST_METHOD' => 'POST',
                        'REQUEST_URI' => $url . '?source=test',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                query: ['source' => 'test'],
                rawBody: '{"name":"Digital Manor"}'
            )
        );

        $request = $result->request();
        $response = $result->response();

        self::assertNotNull($request);
        self::assertSame('/projects/42', $request->path());
        self::assertNull($request->attribute('route.parameters'));
        self::assertSame(201, $response->status());
        self::assertSame(
            '{"parameters":{"id":"42"},"name":"Digital Manor","source":"test","global":true}',
            $response->body()
        );
        self::assertSame('executed', $response->header('X-Global'));
    }

    public function testItPreservesHeadRequestsForEmission(): void
    {
        $router = new Router();
        $router->get(
            '/status',
            static fn (Request $request): Response => Response::text('OK')
        );

        $application = self::application($router);

        $request = new Request('HEAD', '/status');

        $result = $application->process(static fn (): Request => $request);

        self::assertSame($request, $result->request());
        self::assertSame(200, $result->response()->status());
        self::assertFalse($result->response()->allowsBody($request->method()));
    }

    public function testItHandlesAutomaticOptions(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::globalMiddleware());

        $router->get(
            '/projects',
            static fn (Request $request): Response => Response::text('Projects')
        );

        $application = self::application($router, $pipeline);

        $result = $application->process(
            static fn (): Request => new Request('OPTIONS', '/projects')
        );

        $response = $result->response();

        self::assertSame(204, $response->status());
        self::assertSame('GET, HEAD, OPTIONS', $response->header('Allow'));
        self::assertSame('executed', $response->header('X-Global'));
        self::assertSame('', $response->body());
    }

    public function testItHandlesRoutingErrorsThroughMiddleware(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();
        $pipeline->add(self::globalMiddleware());

        $router->get(
            '/projects',
            static fn (Request $request): Response => Response::text('Projects')
        );

        $application = self::application($router, $pipeline);

        $result = $application->process(
            static fn (): Request => new Request('POST', '/projects')
        );

        $response = $result->response();

        self::assertSame(405, $response->status());
        self::assertSame('{"error":"Method Not Allowed"}', $response->body());
        self::assertSame('GET, HEAD, OPTIONS', $response->header('Allow'));
        self::assertSame('executed', $response->header('X-Global'));
    }

    public function testItHandlesRequestCreationErrorsBeforeMiddleware(): void
    {
        $router = new Router();

        $pipeline = new MiddlewarePipeline();

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects(self::never())->method('process');

        $pipeline->add($middleware);

        $application = self::application($router, $pipeline);

        $result = $application->process(
            static fn (): Request => (new RequestFactory())->fromArrays(
                server: [
                        'REQUEST_METHOD' => 'POST',
                        'REQUEST_URI' => '/projects',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                rawBody: '{"invalid":'
            )
        );

        self::assertNull($result->request());
        self::assertSame(400, $result->response()->status());
        self::assertSame('{"error":"Invalid JSON request body"}', $result->response()->body());
    }

    public function testItRendersApplicationFailuresAsHtml(): void
    {
        $router = new Router();
        $router->get(
            '/failure',
            static function (Request $request): Response {
                throw new RuntimeException('Internal application failure.');
            }
        );

        $application = self::application(
            $router,
            errorHandler: new ExceptionHandler(
                renderer: new HtmlErrorRenderer()
            )
        );

        $result = $application->process(
            static fn (): Request => new Request('GET', '/failure')
        );

        $response = $result->response();

        self::assertSame(500, $response->status());
        self::assertSame('text/html; charset=utf-8', $response->header('Content-Type'));
        self::assertStringContainsString('<h1>500 Internal Server Error</h1>', $response->body());
        self::assertStringNotContainsString('Internal application failure.', $response->body());
    }


    private static function application(
        Router $router,
        ?MiddlewarePipeline $pipeline = null,
        ?ExceptionHandlerInterface $errorHandler = null
    ): HttpApplication {
        $errorHandler ??= new ExceptionHandler();

        return new HttpApplication(
            new Kernel($router, $pipeline ?? new MiddlewarePipeline(), $errorHandler),
            $errorHandler
        );
    }

    private static function globalMiddleware(): MiddlewareInterface
    {
        return new class () implements MiddlewareInterface {
            /**
             * @param Closure(Request): Response $next
             */
            public function process(Request $request, Closure $next): Response
            {
                $request = $request->withAttribute('global.context', true);

                return $next($request)->withHeader('X-Global', 'executed');
            }
        };
    }
}
