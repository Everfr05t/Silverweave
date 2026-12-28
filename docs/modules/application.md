# Application

Silverweave's Application module coordinates HTTP request creation, routing, middleware execution, handler invocation, exception handling and response emission. It brings the HTTP, Routing, Middleware and Error modules together without requiring a third-party application framework.

## Quick start

Create a public entry point, for example `public/index.php`:

```php
<?php

declare(strict_types=1);

use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

$router = new Router();

$router->get(
    '/status',
    static fn (Request $request): Response =>
        Response::json(['status' => 'ok']),
    name: 'status'
);

$pipeline = new MiddlewarePipeline();
$errorHandler = new ExceptionHandler();

$kernel = new Kernel(
    $router,
    $pipeline,
    $errorHandler
);

$application = new HttpApplication(
    $kernel,
    $errorHandler
);

$application->run();
```

The example requires Composer's autoloader and an installation of Silverweave. Register the application's routes and middleware before running the application.

## Architecture

| Component | Responsibility |
| --- | --- |
| `KernelInterface` | Defines the contract for handling an existing HTTP request. |
| `Kernel` | Resolves routes, applies parameters, executes middleware and handlers, and handles processing exceptions. |
| `HttpApplication` | Creates or receives a request through a factory, delegates to a kernel, handles request creation failures and emits the result. |
| `HttpResult` | Retains the original request, if available, together with the response. |

The Application module does not automatically configure databases, sessions, routing rules for a web server, dependency injection, templates or application-specific services. The entry point or application bootstrap remains responsible for creating these dependencies.

### Request lifecycle

```text
public/index.php
    |
HttpApplication
    |
RequestFactory
    |
Kernel
    |
Router -> RouteMatch -> Request parameter enrichment
    |
MiddlewarePipeline -> handler
    |
Response
    |
HttpResult (original Request + Response)
    |
ResponseEmitter
```

Exceptions from request creation or from a custom kernel can be handled by the application boundary. The default kernel handles exceptions from route resolution, middleware and handlers through its configured exception handler.

## Kernel

The kernel implements `KernelInterface`:

```php
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

interface KernelInterface
{
    public function handle(Request $request): Response;
}
```

The default implementation is constructed with a `Router`, a `MiddlewarePipeline` and an `ExceptionHandlerInterface`.

```php
$request = new Request('GET', '/status');
$response = $kernel->handle($request);
```

The kernel only handles the supplied request. It does not read PHP superglobals or emit HTTP response headers or body content.

### Routes and middleware

A successful route resolution produces a `RouteMatch`. The kernel applies its extracted parameters to the request before invoking the middleware pipeline. Middleware and handlers can access these parameters using the `route.parameters` attribute.

The middleware execution order is:

1. Global pipeline middleware.
2. Outer route-group middleware.
3. Inner route-group middleware.
4. Middleware declared on the route.
5. The route handler.

On a normal return, the response flows back through the middleware chain in reverse order. A middleware may return early or throw an exception.

Route selection occurs before global middleware executes. Therefore, modifying the path or method in middleware does not trigger a new route resolution. A distinct pre-routing stage is not currently provided.

See [Routing](routing.md) and [Middleware](middleware.md) for the corresponding contracts.

### Routing errors

If the router reports a missing route or a disallowed method, the kernel dispatches the configured exception handler through the global middleware pipeline. There is no selected route middleware in this case.

With the default exception handler, missing routes produce a 404 response and disallowed methods produce a 405 response with an `Allow` header. Global middleware can modify or replace these responses.

Other exceptions propagating from a handler or middleware are passed to the configured exception handler at the kernel boundary. The kernel does not rerun the middleware pipeline on such errors; middleware that failed to complete normally is not guaranteed to execute its response-processing code.

## HttpApplication

`HttpApplication` coordinates request creation and response emission around any implementation of `KernelInterface`.

Its constructor accepts:

- `kernel: KernelInterface`
- `exceptionHandler: ExceptionHandlerInterface`
- `requestFactory: RequestFactory` (defaults to a new instance)
- `responseEmitter: ResponseEmitter` (defaults to a new instance)

Using the same exception handler for the kernel and application boundary gives both stages the same error configuration.

| Method | Behavior |
| --- | --- |
| `process(Closure $requestFactory): HttpResult` | Calls a supplied request factory and processes its result through the kernel. |
| `handleFromGlobals(): HttpResult` | Creates a request using PHP superglobals and handles it without emitting a response. |
| `run(): void` | Handles a request from the superglobals and emits the resulting response. |

The closure passed to `process()` must accept no arguments and return a `Request`. This method allows applications and tests to supply a request without altering global state.

```php
$result = $application->process(
    static fn (): Request =>
        new Request('GET', '/status')
);

$response = $result->response();
```

The low-level methods are also useful for command-line tests or other environments where the result must be inspected before emission.

### HttpResult

`HttpResult` is an immutable pair containing the original request and the resulting response.

```php
$request = $result->request();  // ?Request
$response = $result->response(); // Response
```

Its request is the object created by the factory, not the enriched or modified request later passed through middleware. If request creation fails, `request()` returns null.

### Request creation failures

The application catches exceptions from its request factory before calling the kernel. For example, invalid JSON can produce a 400 response, and an oversized JSON body can produce a 413 response.

When request creation fails, the kernel and its middleware pipeline do not execute. The exception handler at the application boundary creates the response instead.

The application also catches exceptions escaping from custom kernels implementing `KernelInterface`.

### Response emission

The `run()` method passes both the response and original request to `ResponseEmitter`. This allows the emitter to preserve the request method when deciding whether to emit the response body.

When a request could not be created, the emitter can fall back to the server's request method.

Response emission remains outside the application's exception-catching scope. Exceptions during emission or partial output cannot always be converted into a new HTTP response. Bootstrap failures occurring before an application is constructed also remain outside this boundary.

## Error configuration

Silverweave provides JSON and HTML error renderers. The application explicitly selects its error configuration.

For an HTML-oriented website:

```php
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;

$errorHandler = new ExceptionHandler(
    renderer: new HtmlErrorRenderer()
);

$kernel = new Kernel($router, $pipeline, $errorHandler);
$application = new HttpApplication($kernel, $errorHandler);
```

For development diagnostics, supply an `ExceptionMapper(debug: true)` to the exception handler. Debug mode is disabled by default; applications are responsible for enabling it only in appropriate environments.

The default mapper and renderers can be replaced at the exception-handler contract boundary. See [Error handling](error.md) for the default mappings and renderer customization.

## HEAD and OPTIONS

The kernel preserves the router's automatic HEAD and OPTIONS behavior.

- HEAD without an explicit HEAD route may fall back to a GET route, retaining that route's middleware and the original HEAD request method.
- Automatic OPTIONS produces a 204 response with an `Allow` header and uses the global middleware pipeline only.
- An explicit OPTIONS route uses its own configured middleware, including inherited group middleware.

The emitter suppresses response bodies when required by the original method or response status. The kernel does not discard the response body itself.

## Local smoke test

With the quick-start entry point in a local application, start PHP's development server:

```sh
php -S 127.0.0.1:8085 public/index.php
```

In another terminal, try the following requests (use `curl` instead of `curl.exe` on Linux or macOS):

```powershell
curl.exe -i http://127.0.0.1:8085/status
curl.exe -I http://127.0.0.1:8085/status
curl.exe -i -X OPTIONS http://127.0.0.1:8085/status
curl.exe -i -X POST http://127.0.0.1:8085/status
curl.exe -i http://127.0.0.1:8085/missing
curl.exe -i -H "Content-Type: application/json" --data-binary '{' http://127.0.0.1:8085/status
```

Expected results for the quick-start example:

| Request | Status | Additional expectation |
| --- | ---: | --- |
| GET /status | 200 | JSON status response |
| HEAD /status | 200 | No emitted response body |
| OPTIONS /status | 204 | Allow: GET, HEAD, OPTIONS |
| POST /status | 405 | Allow: GET, HEAD, OPTIONS |
| GET /missing | 404 | JSON error response |
| POST /status with invalid JSON | 400 | JSON error response before routing |

Stop the temporary server with Ctrl+C. This is a local development smoke test rather than a production deployment configuration.

## Container Integration

The optional `ApplicationServiceProvider` registers standard
HTTP application services in a `ServiceRegistry`.

```php
use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Integration\Application\ApplicationServiceProvider;

$registry = new ServiceRegistry();

(new ApplicationServiceProvider())->register($registry);

$container = new Container($registry);

$application = $container->get(HttpApplication::class);
```

### Registered Services

| Service identifier | Implementation |
|---|---|
| `Router` | `Router` |
| `MiddlewarePipeline` | `MiddlewarePipeline` |
| `RequestFactory` | `RequestFactory` |
| `ResponseEmitter` | `ResponseEmitter` |
| `ExceptionMapper` | `ExceptionMapper` |
| `ErrorRendererInterface` | `JsonErrorRenderer` |
| `ExceptionHandlerInterface` | `ExceptionHandler` |
| `KernelInterface` | `Kernel` |
| `HttpApplication` | `HttpApplication` |

All registered services use the shared lifetime by default.

Services are resolved lazily through constructor autowiring.

Registration is idempotent and preserves previously
registered service definitions.

### Customization

Applications may register custom service definitions before
invoking the provider.

```php
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Error\ErrorRendererInterface;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;

$registry->register(
    ServiceDefinition::forClass(
        ErrorRendererInterface::class,
        HtmlErrorRenderer::class
    )
);
```

Debug mode is disabled by default.

Applications may explicitly register a configured
`ExceptionMapper` instance when appropriate.

The provider does not depend on the Configuration module.

Applications remain responsible for environment-specific
configuration, route registration, middleware registration
and application-specific service definitions.

## Tests

Run the Application unit tests:

```sh
vendor/bin/phpunit tests/Application
```

Run the integration tests:

```sh
vendor/bin/phpunit tests/Integration/Application
```

Run the full quality checks:

```sh
composer check
```

The automated integration tests exercise the application boundary, real kernel, route resolution, middleware, request creation and error rendering without starting a web server. The local smoke test additionally checks the HTTP emission boundary.
