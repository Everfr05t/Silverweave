# Middleware

The Silverweave middleware module executes a chain of request and response processors around an HTTP handler. It uses Silverweave's own HTTP objects and does not require a third-party middleware framework.

## Middleware contract

All middleware implements `Everfrost\Silverweave\Middleware\MiddlewareInterface`:

```php
use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

interface MiddlewareInterface
{
    /** @param Closure(Request): Response $next */
    public function process(Request $request, Closure $next): Response;
}
```

A middleware can inspect or enrich the request, delegate to the next processor, inspect or modify its response, or return a response directly to stop further processing.

For example, a middleware can add an application response header:

```php
use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;

final class ApplicationHeaderMiddleware implements MiddlewareInterface
{
    /** @param Closure(Request): Response $next */
    public function process(Request $request, Closure $next): Response
    {
        return $next($request)
            ->withHeader('X-Application', 'Example');
    }
}
```

In a standalone PHP file, define the class in the application's namespace and import the corresponding Silverweave types.

## Creating and executing a pipeline

`MiddlewarePipeline` registers global middleware through `add()`. Its `handle()` method accepts a request, a handler closure, and optionally a list of middleware for the selected route.

```php
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;

$pipeline = new MiddlewarePipeline();
$pipeline->add(new ApplicationHeaderMiddleware());

$response = $pipeline->handle(
    new Request('GET', '/status'),
    static fn (Request $request): Response =>
        Response::json(['status' => 'ok'])
);
```

| Method | Responsibility |
| --- | --- |
| `add(MiddlewareInterface $middleware): void` | Append a global middleware to the pipeline. |
| `handle(Request $request, Closure $handler, array $routeMiddlewares = []): Response` | Execute the global and route middleware around the handler. |

The handler must accept a `Request` and return a `Response`. The `routeMiddlewares` array must be a list of `MiddlewareInterface` instances.

A pipeline without middleware invokes its handler directly.

## Execution order

Global middleware executes before route middleware. The lists are concatenated for each execution, and the pipeline builds nested closures around the handler.

For two global middleware instances and two route middleware instances, the execution order is:

```text
Global A: before
  Global B: before
    Route A: before
      Route B: before
        Handler
      Route B: after
    Route A: after
  Global B: after
Global A: after
```

This order assumes each middleware invokes its next closure exactly once and continues normally. A middleware may instead return early or throw an exception.

The outer middleware receives the response returned by the inner middleware or handler.

## Request enrichment and response modification

Silverweave requests and responses are immutable. Use their modification methods and pass the resulting objects through the pipeline.

```php
final class RequestContextMiddleware implements MiddlewareInterface
{
    /** @param Closure(Request): Response $next */
    public function process(Request $request, Closure $next): Response
    {
        $request = $request->withAttribute(
            'application.context',
            'example'
        );

        $response = $next($request);

        return $response->withHeader('X-Context', 'example');
    }
}
```

The enriched request reaches subsequent middleware and the handler. The original request object remains unchanged.

Use application-specific request attributes rather than overwriting reserved routing attributes such as `route.parameters`.

Use `withHeader()` to replace a header and `withAddedHeader()` to append a header value when multiple values are appropriate.

## Short-circuiting

A middleware can return a response without calling its next closure. This bypasses all remaining middleware and the handler.

```php
final class MaintenanceMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly bool $enabled
    ) {}

    /** @param Closure(Request): Response $next */
    public function process(Request $request, Closure $next): Response
    {
        if ($this->enabled) {
            return Response::text('Service temporarily unavailable', 503);
        }

        return $next($request);
    }
}
```

Any outer middleware that already delegated to this middleware will receive its returned response and can continue its response-processing logic.

The pipeline does not enforce that the next closure is called zero or one time. Middleware should ordinarily call it once, or not at all when short-circuiting.

## Route middleware and groups

The Routing module supports middleware declarations on routes and nested groups. The router selects the route and exposes its effective middleware list; it does not execute this list.

```php
use Everfrost\Silverweave\Routing\RouteGroup;
use Everfrost\Silverweave\Routing\Router;

$router = new Router();
$handler = static fn (Request $request): Response =>
    Response::text('Projects');

$router->group(
    '/api',
    static function (RouteGroup $api) use ($handler): void {
        $api->get(
            '/projects/{id}',
            $handler,
            middlewares: [new RequestContextMiddleware()],
            name: 'projects.show'
        );
    },
    middlewares: [new ApplicationHeaderMiddleware()],
    namePrefix: 'api'
);
```

When a route is inside nested groups, its effective middleware list is ordered from the outer group to the inner group, followed by its own middleware.

Application-wide middleware registered on the pipeline executes before this entire list.

## Integration with routing

To execute a routed request, resolve the route, apply its extracted parameters to the request, and pass the selected middleware and handler to the pipeline.

```php
$request = new Request('GET', '/api/projects/42');

$match = $router->resolveOrFail($request);
$route = $match->route();

$response = $pipeline->handle(
    $match->applyTo($request),
    $route->handler(),
    $route->middlewares()
);
```

This is a low-level integration example, not a complete application kernel. It applies route parameters before middleware execution, so middleware can access the `route.parameters` request attribute.

See [Routing](routing.md) for the full routing contract.

### HEAD and OPTIONS

- A HEAD request falling back to a GET route runs that GET route's middleware. The original request method remains HEAD.
- Automatic OPTIONS routes declare no route-specific middleware. Global pipeline middleware still executes when the application dispatches that route through the pipeline.
- Explicit OPTIONS routes run their own configured middleware, including inherited group middleware.

The pipeline itself does not change request methods, identify CORS policies, suppress response bodies, or emit responses. Applications should configure any required OPTIONS or CORS policies explicitly.

### Routing errors and exceptions

Exceptions thrown by middleware or the handler propagate to the caller. The pipeline does not convert them to HTTP responses.

An application kernel or surrounding error handler must manage exceptions and determine how global middleware participates in routing-error responses. If route resolution throws before the pipeline starts, no middleware runs unless the caller deliberately dispatches an error handler through the pipeline.

## Pipeline lifecycle

Global middleware remains registered for every call to `handle()`. Route-specific middleware is combined with this list only for the current execution and does not persist in the pipeline.

Middleware objects are not cloned or reset. Avoid unintentionally storing request-specific state inside middleware instances that are reused between requests.

The current pipeline is a synchronous, in-process execution chain. It does not provide a dependency injection container, automatic middleware discovery, or persistent configuration.

## Components

| Component | Responsibility |
| --- | --- |
| `MiddlewareInterface` | Defines the middleware processing contract. |
| `MiddlewarePipeline` | Registers global middleware and executes the composed chain. |
| `Route` / `RouteGroup` | Declare middleware associated with routes and groups. |
| `RouteMatch` | Provides the selected route and enriches the request with parameters. |
| `Request` / `Response` | Provide the immutable HTTP objects exchanged through the chain. |

## Tests

Run the middleware unit tests:

```sh
vendor/bin/phpunit tests/Middleware
```

Run the integration tests:

```sh
vendor/bin/phpunit tests/Integration/Middleware
```

Run the complete quality checks:

```sh
composer check
```

The tests cover empty pipelines, execution order, request immutability, short-circuiting, exception propagation, isolated route middleware, inherited group middleware, HEAD fallback, and both automatic and explicit OPTIONS resolution.
