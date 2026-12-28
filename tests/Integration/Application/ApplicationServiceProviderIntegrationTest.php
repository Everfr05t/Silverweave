<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Application;

use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\KernelInterface;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Error\ErrorRendererInterface;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Integration\Application\ApplicationServiceProvider;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApplicationServiceProviderIntegrationTest extends TestCase
{
    public function testItAssemblesHttpApplication(): void
    {
        $container = $this->createContainer();

        $application = $this->application($container);

        $router = $container->get(Router::class);

        self::assertInstanceOf(Router::class, $router);

        $router->get(
            '/status',
            static fn (Request $request): Response =>
                Response::json(['status' => 'ok'])
        );

        $result = $application->process(
            static fn (): Request =>
                new Request('GET', '/status')
        );

        self::assertSame(200, $result->response()->status());
        self::assertSame(
            '{"status":"ok"}',
            $result->response()->body()
        );
    }


    public function testItUsesDefaultErrorHandling(): void
    {
        $container = $this->createContainer();

        $application = $this->application($container);

        $result = $application->process(
            static fn (): Request =>
                new Request('GET', '/missing')
        );

        self::assertSame(404, $result->response()->status());
        self::assertSame(
            '{"error":"Not Found"}',
            $result->response()->body()
        );
    }


    public function testItDisablesDebugByDefault(): void
    {
        $container = $this->createContainer();

        $application = $this->application($container);

        $result = $application->process(
            static function (): Request {
                throw new RuntimeException('Internal diagnostic.');
            }
        );

        self::assertSame(500, $result->response()->status());
        self::assertSame(
            '{"error":"Internal Server Error"}',
            $result->response()->body()
        );
    }

    public function testItSupportsCustomErrorConfiguration(): void
    {
        $registry = new ServiceRegistry();
        $registry->register(
            ServiceDefinition::forClass(ErrorRendererInterface::class, HtmlErrorRenderer::class)
        );
        $registry->register(
            ServiceDefinition::forInstance(ExceptionMapper::class, new ExceptionMapper(debug: true))
        );

        $container = $this->createContainer($registry);

        $application = $this->application($container);

        $result = $application->process(
            static function (): Request {
                throw new RuntimeException('Internal diagnostic.');
            }
        );

        $response = $result->response();

        self::assertSame(500, $response->status());
        self::assertSame('text/html; charset=utf-8', $response->header('Content-Type'));
        self::assertStringContainsString('Internal diagnostic.', $response->body());
    }


    public function testItSharesCustomExceptionHandler(): void
    {
        $registry = new ServiceRegistry();

        $handler = $this->createMock(ExceptionHandlerInterface::class);

        $handler->expects(self::exactly(2))->method('handle')
            ->willReturn(Response::text('Custom error', 500));

        $registry->register(
            ServiceDefinition::forInstance(ExceptionHandlerInterface::class, $handler)
        );

        $container = $this->createContainer($registry);

        $application = $this->application($container);

        $result = $application->process(static fn (): Request => new Request('GET', '/missing'));

        self::assertSame('Custom error', $result->response()->body());

        $result = $application->process(
            static function (): Request {
                throw new RuntimeException('Request failure.');
            }
        );

        self::assertSame('Custom error', $result->response()->body());
    }


    public function testItSupportsCustomKernel(): void
    {
        $registry = new ServiceRegistry();

        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('handle')->willReturn(Response::text('Custom kernel'));

        $registry->register(
            ServiceDefinition::forInstance(KernelInterface::class, $kernel)
        );

        $container = $this->createContainer($registry);

        $application = $this->application($container);

        $result = $application->process(static fn (): Request => new Request('GET', '/'));

        self::assertSame('Custom kernel', $result->response()->body());
    }

    private function createContainer(ServiceRegistry $registry = new ServiceRegistry()): Container
    {
        (new ApplicationServiceProvider())->register($registry);

        return new Container($registry);
    }

    private function application(Container $container): HttpApplication
    {
        $application = $container->get(HttpApplication::class);

        self::assertInstanceOf(HttpApplication::class, $application);

        return $application;
    }
}
