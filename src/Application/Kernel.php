<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Application;

use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use Everfrost\Silverweave\Routing\Router;
use Throwable;

final readonly class Kernel implements KernelInterface
{
    public function __construct(
        private Router $router,
        private MiddlewarePipeline $middlewarePipeline,
        private ExceptionHandlerInterface $exceptionHandler
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            try {
                $match = $this->router->resolveOrFail($request);
            } catch (RouteNotFoundException | MethodNotAllowedException $exception) {
                return $this->middlewarePipeline->handle(
                    $request,
                    fn (Request $request): Response => $this->exceptionHandler->handle($exception)
                );
            }

            $route = $match->route();

            return $this->middlewarePipeline->handle(
                $match->applyTo($request),
                $route->handler(),
                $route->middlewares()
            );
        } catch (Throwable $exception) {
            return $this->exceptionHandler->handle($exception);
        }
    }
}
