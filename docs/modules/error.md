# Error handling

The Silverweave Error module converts exceptions into HTTP error responses while separating exception classification from response rendering. It works with Silverweave's HTTP, Routing and Middleware modules and does not depend on IvoryHall, Rimestone or a third-party framework.

## Quick start

```php
use Everfrost\Silverweave\Error\ExceptionHandler;

$handler = new ExceptionHandler();

try {
    // Execute application code.
    throw new \RuntimeException('Example failure.');
} catch (\Throwable $exception) {
    $response = $handler->handle($exception);
}
```

By default, the handler produces a JSON response with HTTP status 500 and body `{"error":"Internal Server Error"}` for unexpected exceptions. Debug details are disabled by default.

## Responsibilities

| Component | Responsibility |
| --- | --- |
| `ErrorDetails` | Immutable representation of an HTTP error, independent of the output format. |
| `ExceptionMapper` | Maps exceptions to error details. |
| `ErrorRendererInterface` | Defines the contract for rendering an error response. |
| `JsonErrorRenderer` | Renders JSON error responses. |
| `HtmlErrorRenderer` | Renders basic HTML error pages. |
| `ExceptionHandlerInterface` | Defines the application's exception-handling contract. |
| `ExceptionHandler` | Coordinates mapping, rendering and the emergency fallback. |

The default handler uses an `ExceptionMapper` and a `JsonErrorRenderer`. Both are provided by Silverweave.

## Error details

```php
use Everfrost\Silverweave\Error\ErrorDetails;

$error = new ErrorDetails(
    405,
    'Method Not Allowed',
    headers: ['Allow' => 'GET, HEAD, OPTIONS']
);
```

The constructor accepts:

- `status: int` — an HTTP error status between 400 and 599 inclusive.
- `message: string` — a public-facing description.
- `headers: array<string, string>` — optional response headers.
- `debugDetails: array<string, string>` — optional diagnostic details.

The corresponding getters are `status()`, `message()`, `headers()` and `debugDetails()`. An invalid error status is rejected with an `InvalidArgumentException`.

Only place information intended for the selected audience in the public message, headers and diagnostic details.

## Exception mapping

`ExceptionMapper::map(Throwable $exception): ErrorDetails` classifies the following exceptions:

| Exception | HTTP status | Public message |
| --- | ---: | --- |
| `InvalidJsonBodyException` | 400 | Invalid JSON request body |
| `RouteNotFoundException` | 404 | Not Found |
| `MethodNotAllowedException` | 405 | Method Not Allowed |
| `RequestBodyTooLargeException` | 413 | Request body too large |
| Other throwables | 500 | Internal Server Error |

The 405 mapping includes the `Allow` header supplied by the routing exception. Other listed mappings do not add response headers.

Unexpected exceptions, including programming and configuration errors, map to 500 rather than automatically being treated as client errors. Application-specific exceptions are not mapped by the default mapper.

### Debug mode

```php
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionMapper;

$handler = new ExceptionHandler(
    mapper: new ExceptionMapper(debug: true)
);
```

When debug mode is enabled, unexpected exceptions include their class name and original message in the diagnostic details. Known HTTP and routing exceptions retain their predefined public messages.

Debug mode is disabled by default and should remain disabled in production. Its setting is supplied explicitly by the application; the mapper does not read environment variables. Debug mode does not include stack traces automatically.

## Rendering

### JSON

`JsonErrorRenderer` is the default renderer and sets the JSON response content type.

```php
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\JsonErrorRenderer;

$handler = new ExceptionHandler(
    renderer: new JsonErrorRenderer()
);
```

Example response body for a missing route:

```json
{"error":"Not Found"}
```

Example response body for an unexpected exception with debug mode enabled:

```json
{
    "error": "Internal Server Error",
    "exception": "RuntimeException",
    "message": "Example failure."
}
```

The public `error` field takes precedence over any diagnostic field using the same key. The renderer preserves the HTTP status and applies the supplied error headers.

### HTML

```php
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;

$handler = new ExceptionHandler(
    renderer: new HtmlErrorRenderer()
);
```

The default HTML renderer generates a minimal error page containing the status and public message. When diagnostic details are present, they are displayed as escaped text. The renderer escapes messages, diagnostic labels and values before inserting them into HTML.

The default page does not depend on CSS, JavaScript, a template engine or external assets. It is an uncomplicated fallback, not an application-specific visual design.

### Custom renderers

Implement `ErrorRendererInterface` to replace the standard representation with a site-specific response:

```php
namespace Example\Error;

use Everfrost\Silverweave\Error\ErrorDetails;
use Everfrost\Silverweave\Error\ErrorRendererInterface;
use Everfrost\Silverweave\Http\Response;

final class SiteErrorRenderer implements ErrorRendererInterface
{
    public function render(ErrorDetails $error): Response
    {
        $message = htmlspecialchars(
            $error->message(),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $response = Response::html(
            '<h1>' . $message . '</h1>',
            $error->status()
        );

        foreach ($error->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}
```

Then supply an instance to the exception handler:

```php
$handler = new \Everfrost\Silverweave\Error\ExceptionHandler(
    renderer: new \Example\Error\SiteErrorRenderer()
);
```

Custom renderers are responsible for preserving the intended HTTP status and relevant headers, including `Allow` for 405 responses. They also control which diagnostics are displayed and how values are escaped for the output format.

The current module selects the renderer explicitly. It does not negotiate HTML or JSON from the request's Accept header automatically.

## Emergency fallback

If the mapper or renderer throws during handling, `ExceptionHandler` returns a minimal JSON response with HTTP status 500 and body:

```json
{"error":"Internal Server Error"}
```

This fallback is used regardless of the originally selected renderer. It avoids invoking the failing renderer recursively and does not include its exception details. It also covers rendering failures such as a JSON encoding exception.

The module currently does not log the original exception or a rendering failure automatically. Applications that require logging must provide it at the application boundary or through a custom implementation of `ExceptionHandlerInterface`.

## Integration with HTTP and Routing

Exceptions may occur before the route handler is invoked. For example, invalid JSON can cause `RequestFactory` to throw, and `Router::resolveOrFail()` can throw for a missing route or disallowed method.

A minimal application boundary can handle these exceptions in one place:

```php
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Http\ResponseEmitter;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;

$router = new Router();
$pipeline = new MiddlewarePipeline();
$errorHandler = new ExceptionHandler();

$router->get(
    '/status',
    static fn (Request $request): Response =>
        Response::json(['status' => 'ok'])
);

$request = null;

try {
    $request = (new RequestFactory())->fromGlobals();

    $match = $router->resolveOrFail($request);
    $route = $match->route();

    $response = $pipeline->handle(
        $match->applyTo($request),
        $route->handler(),
        $route->middlewares()
    );
} catch (\Throwable $exception) {
    $response = $errorHandler->handle($exception);
}

(new ResponseEmitter())->emit($response, $request);
```

This is a low-level example, not a full application kernel. It also catches failures during request creation, when no Request object may be available. The response emitter can then use its HTTP method fallback.

In this example, exceptions from route resolution are handled outside the middleware pipeline. A full application kernel may instead execute global middleware around routing-error responses. Error handling does not implicitly rerun middleware.

Response emission happens after exception handling and is outside this example's exception-catching scope. The Error module cannot recover a partially emitted response.

See [Routing](routing.md) and [Middleware](middleware.md) for additional integration details.

## Tests

Run the Error module unit tests:

```sh
vendor/bin/phpunit tests/Error
```

Run the integration tests:

```sh
vendor/bin/phpunit tests/Integration/Error
```

Run all quality checks:

```sh
composer check
```

Unit tests cover exception classification, status validation, public messages, diagnostic details, Allow header preservation, escaping, customizable rendering and fallback behavior. Integration tests exercise exceptions originating from request creation, route resolution and middleware or handler execution.
