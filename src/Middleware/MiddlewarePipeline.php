<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Middleware;

use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

final class MiddlewarePipeline
{
    /** @var list<MiddlewareInterface> */
    private array $middlewares = [];

    public function add(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $routeMiddlewares
     */
    public function handle(Request $request, Closure $handler, array $routeMiddlewares = []): Response
    {
        $middlewares = array_merge($this->middlewares, $routeMiddlewares);

        /** @var Closure(Request): Response $next */
        $next = $handler;

        foreach (array_reverse($middlewares) as $middleware) {
            $following = $next;

            $next = static fn (Request $current): Response => $middleware->process($current, $following);
        }

        return $next($request);
    }
}
