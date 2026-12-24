<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Container;

use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Application\KernelInterface;
use Everfrost\Silverweave\Config\ConfigBuilder;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironmentResolver;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;
use Everfrost\Silverweave\Tests\Fixtures\Container\StatusController;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface as PsrContainerInterface;

final class ContainerIntegrationTest extends TestCase
{
    public function testItAssemblesACompleteHttpApplication(): void
    {
        $environment = Environment::fromArray(['APP_ENV' => 'testing']);

        $runtime = (new RuntimeEnvironmentResolver())->resolve($environment);

        $config = (new ConfigBuilder())->add([
                'app' => [
                    'name' => 'Silverweave',
                    'environment' => $runtime->value,
                ],
            ])->build();

        $registry = (new ServiceRegistry())
            ->register(
                ServiceDefinition::forInstance(ConfigInterface::class, $config)
            )
            ->register(
                ServiceDefinition::forClass(StatusController::class, StatusController::class)
            )
            ->register(
                ServiceDefinition::forFactory(
                    Router::class,
                    static function (ContainerInterface $container): Router {
                        $controller = $container->get(StatusController::class);

                        self::assertInstanceOf(StatusController::class, $controller);

                        $router = new Router();
                        $router->get('/status', $controller->handle(...));

                        return $router;
                    }
                )
            )
            ->register(
                ServiceDefinition::forClass(MiddlewarePipeline::class, MiddlewarePipeline::class)
            )
            ->register(
                ServiceDefinition::forClass(ExceptionHandlerInterface::class, ExceptionHandler::class)
            )
            ->register(
                ServiceDefinition::forClass(KernelInterface::class, Kernel::class)
            )
            ->register(
                ServiceDefinition::forClass(HttpApplication::class, HttpApplication::class)
            );

        $container = new Container($registry);

        $application = $this->resolveApplication($container);

        $result = $application->process(
            static fn (): Request => new Request('GET', '/status')
        );

        $response = $result->response();

        self::assertSame(200, $response->status());
        self::assertSame('application/json; charset=utf-8', $response->header('Content-Type'));
        self::assertSame(
            '{"name":"Silverweave","environment":"testing","path":"/status"}',
            $response->body()
        );
    }

    public function testItRejectsIncompleteApplicationBootstrap(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass(HttpApplication::class, HttpApplication::class)
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);
        $this->expectExceptionMessageIsOrContains('is not registered');

        $container->get(HttpApplication::class);
    }


    private function resolveApplication(PsrContainerInterface $container): HttpApplication
    {
        $application = $container->get(HttpApplication::class);

        self::assertInstanceOf(HttpApplication::class, $application);

        return $application;
    }
}
