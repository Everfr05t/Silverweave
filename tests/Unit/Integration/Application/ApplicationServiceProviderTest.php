<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Integration\Application;

use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Application\KernelInterface;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceLifetime;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Error\ErrorRendererInterface;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;
use Everfrost\Silverweave\Error\JsonErrorRenderer;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\ResponseEmitter;
use Everfrost\Silverweave\Integration\Application\ApplicationServiceProvider;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;

final class ApplicationServiceProviderTest extends TestCase
{
    public function testItRegistersStandardServices(): void
    {
        $registry = new ServiceRegistry();

        (new ApplicationServiceProvider())->register($registry);

        $services = [
            Router::class => Router::class,
            MiddlewarePipeline::class => MiddlewarePipeline::class,
            RequestFactory::class => RequestFactory::class,
            ResponseEmitter::class => ResponseEmitter::class,
            ExceptionMapper::class => ExceptionMapper::class,
            ErrorRendererInterface::class => JsonErrorRenderer::class,
            ExceptionHandlerInterface::class => ExceptionHandler::class,
            KernelInterface::class => Kernel::class,
            HttpApplication::class => HttpApplication::class,
        ];

        self::assertCount(9, $registry->all());

        foreach ($services as $id => $className) {
            self::assertTrue($registry->has($id));

            $definition = $registry->get($id);

            self::assertSame($className, $definition->className());
            self::assertSame(ServiceLifetime::Shared, $definition->lifetime());
        }
    }


    public function testItIsIdempotent(): void
    {
        $registry = new ServiceRegistry();

        $provider = new ApplicationServiceProvider();

        $provider->register($registry);

        $definitions = $registry->all();

        $provider->register($registry);

        self::assertSame($definitions, $registry->all());
    }


    public function testItPreservesExistingErrorRenderer(): void
    {
        $registry = new ServiceRegistry();

        $definition = ServiceDefinition::forClass(ErrorRendererInterface::class, HtmlErrorRenderer::class);

        $registry->register($definition);

        (new ApplicationServiceProvider())->register($registry);

        self::assertSame($definition, $registry->get(ErrorRendererInterface::class));
        self::assertCount(9, $registry->all());
    }


    public function testItPreservesExistingExceptionMapper(): void
    {
        $registry = new ServiceRegistry();

        $definition = ServiceDefinition::forInstance(ExceptionMapper::class, new ExceptionMapper(debug: true));

        $registry->register($definition);

        (new ApplicationServiceProvider())->register($registry);

        self::assertSame($definition, $registry->get(ExceptionMapper::class));
    }
}
