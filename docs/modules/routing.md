# Routing

Silverweave provides a routing module for mapping HTTP requests to handlers. It supports static and dynamic paths, named routes, URL generation, constraints, nested groups, route-level middleware declarations, and automatic HEAD and OPTIONS handling.

The routing module uses Silverweave's own HTTP abstractions. It does not depend on Rimestone or a third-party routing framework.

## Quick start

```php
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Routing\Router;

$router = new Router();

$router->get(
    '/projects',
    static fn (Request $request): Response => Response::json([
        'projects' => [],
    ]),
    name: 'projects.index'
);

$request = new Request('GET', '/projects');
$match = $router->resolveOrFail($request);

$response = ($match->route()->handler())(
    $match->applyTo($request)
);
```

This example demonstrates routing and direct handler invocation. In an application with middleware, pass the enriched request through the application pipeline before invoking the handler. Routing does not execute middleware or emit the response.

## Route registration

A route binds an HTTP method and a path to a closure with the signature `Closure(Request): Response`.

Use the registration helpers on both `Router` and `RouteGroup`:

| Method | HTTP method |
| --- | --- |
| `get()` | GET |
| `post()` | POST |
| `put()` | PUT |
| `patch()` | PATCH |
| `delete()` | DELETE |
| `head()` | HEAD |
| `options()` | OPTIONS |

The helper methods accept `path`, `handler`, and the optional arguments `middlewares`, `constraints`, and `name`. They return `void`.

The generic `register()` method accepts a string or an `HttpMethod` enum value, including custom valid HTTP method tokens.

```php
use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Routing\Route;

$handler = static fn (Request $request): Response =>
    Response::text('OK');

$router->register(HttpMethod::POST, '/messages', $handler);
$router->register('PROPFIND', '/resources', $handler);

$router->add(new Route('GET', '/about', $handler, name: 'about'));
```

## Route patterns

Paths are absolute application paths beginning with `/`. Static segments are matched literally. Parameters occupy an entire path segment.

| Pattern | Example matching paths |
| --- | --- |
| `/` | `/` |
| `/projects` | `/projects` |
| `/projects/{id}` | `/projects/42` |
| `/projects/{id}/files/{fileId}` | `/projects/42/files/7` |
| `/archive/{year?}` | `/archive`, `/archive/2026` |
| `/archive/{year?}/{month?}` | `/archive`, `/archive/2026`, `/archive/2026/12` |

Optional parameters must form a suffix of the route. An optional parameter cannot precede a required segment. Parameter names must be unique within a pattern.

Query strings and fragments are not part of route matching. The request factory extracts the path from the incoming request URI. Trailing slashes are not automatically interchangeable.

### Constraints

A constraint is a regular-expression fragment associated with a parameter name, without surrounding delimiters. Silverweave anchors it to match the complete parameter segment.

```php
$router->get(
    '/projects/{id}',
    $handler,
    constraints: ['id' => '[0-9]+'],
    name: 'projects.show'
);

$router->get(
    '/archive/{year?}/{month?}',
    $handler,
    constraints: [
        'year' => '[0-9]{4}',
        'month' => '[0-9]{2}',
    ],
    name: 'archive.index'
);
```

A path that does not satisfy its constraints does not match that route. Constraints can also apply to optional parameters when they are present. Invalid regular expressions and constraints referring to unknown parameters are rejected. The current constraint compiler reserves the `~` delimiter.

Route constraints perform routing-time matching; they do not replace application-level validation, authorization, or safe handling of input.

## Resolving a request

```php
$request = new Request('GET', '/projects/42');

$route = $router->match($request);            // ?Route
$match = $router->resolve($request);          // ?RouteMatch
$required = $router->resolveOrFail($request); // RouteMatch
```

| Method | Behavior |
| --- | --- |
| `match(Request $request)` | Returns the selected route or `null`. |
| `resolve(Request $request)` | Returns the route and extracted parameters in a `RouteMatch`, or `null`. |
| `resolveOrFail(Request $request)` | Returns a `RouteMatch` or throws a routing exception. |
| `allowedMethods(string $path)` | Returns the sorted list of HTTP methods allowed for a matching path, including applicable automatic methods. |

### Route parameters

`RouteMatch::parameters()` returns the extracted parameters as an associative array of strings. Missing optional parameters are omitted.

```php
$match = $router->resolveOrFail(
    new Request('GET', '/projects/42')
);

// ['id' => '42']
$parameters = $match->parameters();

$request = new Request('GET', '/projects/42');
$routedRequest = $match->applyTo($request);

// ['id' => '42']
$parameters = $routedRequest->attribute('route.parameters');
```

`applyTo()` returns a new immutable request with the routing parameters under the `route.parameters` attribute. Request query data, body data, headers, and unrelated attributes are preserved.

Route parameters are separate from query and body inputs. Percent-encoded values remain encoded during matching. For example, `caf%C3%A9` is extracted as `caf%C3%A9`, not decoded automatically. If an application needs decoded values, it should explicitly decode and validate them for the intended use.

## Named routes and URL generation

Give a route a unique name to reference it independently of its path.

```php
$router->get(
    '/rooms/{slug}',
    $handler,
    name: 'rooms.show'
);

$route = $router->named('rooms.show');

// /rooms/library
$url = $router->url('rooms.show', ['slug' => 'library']);
```

`named()` returns a route or `null`. `url()` generates an application path, not an absolute URL with a host.

Parameters supplied to `url()` are strings or integers. Values are percent-encoded as path segments, and the generated path must satisfy the route pattern and constraints. For example:

```php
// /rooms/winter%20garden
$url = $router->url('rooms.show', ['slug' => 'winter garden']);
```

Unknown route names, unknown parameters, missing required parameters, skipped optional parameters, invalid segment values and failed constraints are rejected with an `InvalidArgumentException`. Optional trailing parameters can be omitted.

Use named routes for internal links so path changes do not require changing every link.

## Route groups

Route groups share a static path prefix, an optional name prefix, and optional middleware declarations.

```php
use Everfrost\Silverweave\Routing\RouteGroup;

$router->group(
    '/api',
    static function (RouteGroup $api) use ($handler): void {
        $api->group(
            '/v1',
            static function (RouteGroup $v1) use ($handler): void {
                $v1->get(
                    '/projects/{id}',
                    $handler,
                    constraints: ['id' => '[0-9]+'],
                    name: 'projects.show'
                );
            },
            namePrefix: 'v1'
        );
    },
    namePrefix: 'api'
);

// /api/v1/projects/42
$url = $router->url('api.v1.projects.show', ['id' => 42]);
```

Group rules:

- Nested groups concatenate path prefixes.
- Name prefixes are joined with dots and are applied only to named routes.
- Middleware declarations are inherited in order: outer group, inner group, route.
- Group prefixes must be valid static paths. A trailing slash on a group prefix is normalized, except for `/`.
- Registering `/` inside a non-root group maps to the group prefix itself.
- Groups register routes immediately in the same router. Group registration is not transactional.

### Middleware declarations

```php
// $authentication and $authorization are MiddlewareInterface instances.
$router->group(
    '/admin',
    static function (RouteGroup $admin) use (
        $handler,
        $authorization
    ): void {
        $admin->get(
            '/projects',
            $handler,
            middlewares: [$authorization]
        );
    },
    middlewares: [$authentication]
);
```

The matched route exposes the middleware list through `middlewares()`. The effective list is `[$authentication, $authorization]`. The application is responsible for executing the middleware pipeline.

## Route precedence and conflicts

Silverweave prioritizes matching routes by segment specificity, comparing from left to right.

| Rank | Segment |
| --- | --- |
| 5 | Static literal |
| 4 | Required constrained parameter |
| 3 | Required unconstrained parameter |
| 2 | Optional constrained parameter |
| 1 | Optional unconstrained parameter |

When the shared segments have equal ranks, shorter routes are preferred. Routes with equal precedence preserve registration order.

For example, the static route below wins for `GET /projects/create` even though the dynamic route was registered first:

```php
$router->get('/projects/{slug}', $handler);
$router->get('/projects/create', $handler);
```

Two routes conflict if their HTTP methods and structural patterns are identical, including the constraints associated with each segment. Differences in parameter names do not make those routes distinct.

- `GET /projects/{id}` and `GET /projects/{slug}` without constraints are duplicates.
- The same path under GET and POST is allowed.
- Routes with different constraints may coexist, even when the constraints overlap.
- Duplicate route names are rejected independently of structural conflicts.

Equivalent but textually different regular expressions are not detected as duplicates. No manual priority override is currently provided.

## Automatic HEAD and OPTIONS

### HEAD

An explicit matching HEAD route takes precedence. If none exists, the router attempts to resolve a GET route for the same path.

The original request method remains HEAD. The response emission layer, rather than the router, is responsible for suppressing the body when handling a HEAD request.

### OPTIONS

An explicit matching OPTIONS route takes precedence. Otherwise, when at least one route matches the path, Silverweave creates an automatic `204 No Content` response with an `Allow` header.

For a path accepting GET and POST, the automatic response includes:

```http
Allow: GET, HEAD, OPTIONS, POST
```

Automatic OPTIONS inherits neither the selected route's middleware declarations nor its handler. Application-wide middleware remains the responsibility of the surrounding application. Register explicit OPTIONS routes or configure application-level middleware when a custom preflight or authorization policy is needed. The automatic response is not a complete CORS implementation.

An unknown path does not produce an automatic OPTIONS response.

## Exceptions and HTTP error handling

Both routing exceptions belong to the `Everfrost\Silverweave\Routing\Exception` namespace.

| Exception | Meaning | Intended HTTP status |
| --- | --- | --- |
| `RouteNotFoundException` | No route matches the path and its constraints. | 404 |
| `MethodNotAllowedException` | The path matches a route, but the request method is not allowed. | 405 |

Application error handling must convert these exceptions into HTTP responses. The 405 response should include the allowed methods in its `Allow` header. The router itself does not emit HTTP errors.

Invalid route definitions, duplicate registrations and invalid URL-generation arguments are reported as `InvalidArgumentException`.

## Architecture and performance

| Component | Responsibility |
| --- | --- |
| `Router` | Registration, name lookup, resolution and automatic HTTP methods |
| `Route` | HTTP method, path, handler, constraints, middleware and name |
| `RoutePattern` | Pattern validation, parameter extraction and path generation |
| `RouteMatch` | Matched route, parameters and request enrichment |
| `RouteGroup` | Shared prefixes and middleware declarations |
| `RouteRegistrarTrait` | Shared registration helpers |
| `RoutePrecedence` | Structural route signatures and specificity comparison |
| `RouteIndex` | Internal static and dynamic route indexes |

Static routes can be located directly by HTTP method and path. Dynamic routes are indexed by method and sorted by precedence on demand. A new dynamic route invalidates the sorted state of its method only.

Dynamic resolution still involves scanning candidate patterns for the requested method. `RouteIndex` is an internal implementation detail, rather than an application-facing API. No performance benchmark or persistent compiled route cache is provided by this module.

## Tests

Run the routing unit tests:

```sh
vendor/bin/phpunit tests/Routing
```

Run the routing integration tests:

```sh
vendor/bin/phpunit tests/Integration/Routing
```

Run the full Silverweave quality checks:

```sh
composer check
```

Integration tests cover request creation, grouped registration, URL generation, route parameter injection, handler invocation, constraints, routing exceptions, HEAD and OPTIONS. Middleware execution and full response emission are outside the scope of the routing integration tests.
