<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Application;

use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Application\KernelInterface;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Error\ErrorRendererInterface;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Error\JsonErrorRenderer;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\ResponseEmitter;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;

final class ApplicationServiceProvider
{
    public function register(ServiceRegistry $registry): void
    {
        $services = [
            Router::class => Router::class,
            MiddlewarePipeline::class => MiddlewarePipeline::class,
            RequestFactory::class => RequestFactory::class,
            ResponseEmitter::class => ResponseEmitter::class,
            ExceptionMapper::class => ExceptionMapper::class,
            ErrorRendererInterface::class => JsonErrorRenderer::class,
            ExceptionHandlerInterface::class => ExceptionHandler::class,
            KernelInterface::class => Kernel::class,
            HttpApplication::class => HttpApplication::class
        ];

        foreach ($services as $id => $className) {
            if (!$registry->has($id)) {
                $registry->register(
                    ServiceDefinition::forClass($id, $className)
                );
            }
        }
    }
}
