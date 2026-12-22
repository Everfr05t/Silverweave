# HTTP Module

The HTTP module provides the foundational request and response
abstractions of Silverweave.

It is designed to be lightweight, immutable, extensible, and
independent of application-specific business logic.

## Features

- HTTP request and response abstractions
- Typed HTTP methods and status codes
- Case-insensitive and multi-valued HTTP headers
- Query parameters and form data
- JSON request body decoding
- Request attributes
- Cookie management
- Uploaded file handling
- HTML, JSON, text, and binary responses
- HTTP redirections
- File downloads
- Streamed responses
- HTTP response validation
- HEAD request support
- Native PHP response emission

## Requirements

- PHP 8.4 or later
- Composer autoloading

The HTTP module does not require additional runtime libraries.

## Request

The `Request` class represents an incoming HTTP request.

```php
use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;

$request = new Request(
    method: HttpMethod::GET,
    path: '/projects',
    query: ['page' => '1']
);
```

### Request factory

Use `RequestFactory` to create a request from the current PHP
execution environment.

```php
use Everfrost\Silverweave\Http\RequestFactory;

$request = (new RequestFactory())->fromGlobals();
```

The factory reads the following PHP superglobals:

- `$_SERVER`
- `$_GET`
- `$_POST`
- `$_COOKIE`
- `$_FILES`

JSON request bodies are read from `php://input`.

The `fromArrays()` method can be used to construct requests
without relying on global state.

```php
$request = (new RequestFactory())->fromArrays(
    server: [
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/projects',
        'CONTENT_TYPE' => 'application/json',
    ],
    rawBody: '{"name":"Everfrost"}'
);
```

### HTTP methods

HTTP methods can be represented using strings or the
`HttpMethod` enumeration.

```php
$request->method();
$request->httpMethod();
$request->isMethod(HttpMethod::GET);
$request->isSafe();
$request->isIdempotent();
```

Custom HTTP methods are supported through string values.
Unlisted methods return `null` from `httpMethod()`.

String methods are currently normalized to uppercase.

### Query parameters and request body

Query parameters and body values are stored separately.

```php
$page = $request->query('page', '1');
$name = $request->input('name');
$body = $request->body();
```

The `input()` method distinguishes missing values from
explicit null values.

Request body values are not automatically sanitized,
validated, or converted into application-specific types.

### Request attributes

Attributes contain internal application data, such as route
parameters or authenticated user information.

```php
$request = $request->withAttribute('user.id', 42);

$userId = $request->attribute('user.id');
```

Query parameters and request body values are never
automatically promoted to internal attributes.

### Request headers

Header names are case-insensitive.

```php
$contentType = $request->header('Content-Type');
$authorization = $request->header('authorization');

$request->hasHeader('Accept');
$request->headerValues('Accept');
$request->headers();
```

The `header()` method returns the first value of a header.
Use `headerValues()` to retrieve all its values.

### JSON request bodies

The request factory supports:

- `application/json`
- `application/*+json`

Media type parameters such as `charset=utf-8` are supported.

JSON objects and arrays are decoded into PHP arrays.

Scalar JSON values, empty JSON bodies, and malformed JSON
are rejected.

The maximum JSON body size is currently 1 MiB.

The following exceptions may be thrown:

| Exception | Recommended HTTP status |
|---|---|
| InvalidJsonBodyException | 400 |
| RequestBodyTooLargeException | 413 |

These exceptions are located in the
`Everfrost\Silverweave\Http\Exception` namespace.

Applications are responsible for converting these exceptions
into appropriate HTTP responses.

## Headers

The `HeaderBag` class provides immutable, case-insensitive,
multi-valued HTTP header management.

```php
use Everfrost\Silverweave\Http\HeaderBag;

$headers = new HeaderBag([
    'Accept' => 'application/json',
]);

$modified = $headers->with(
    'Content-Type',
    'application/json'
);
```

### Header API

| Method | Description |
|---|---|
| `has()` | Checks whether a header exists |
| `get()` | Returns the first header value |
| `getAll()` | Returns all values of a header |
| `all()` | Returns the first value of every header |
| `allValues()` | Returns all headers and their values |
| `with()` | Replaces a header |
| `withAdded()` | Appends a header value |
| `without()` | Removes a header |

Header names and values are validated to prevent invalid
headers and CRLF injection.

## Cookies

Incoming cookies are available through the request.

```php
$language = $request->cookie('language', 'en-GB');

$request->hasCookie('language');
$request->cookies();
```

Only string cookie values are retained by the request factory.

### Creating cookies

```php
use Everfrost\Silverweave\Http\Cookie\Cookie;
use Everfrost\Silverweave\Http\Cookie\SameSite;
use Everfrost\Silverweave\Http\Response;

$response = Response::text('Preferences updated')
    ->withCookie(
        new Cookie(
            name: 'language',
            value: 'en-GB',
            maxAge: 86400,
            sameSite: SameSite::LAX
        )
    );
```

### Default cookie configuration

| Option | Default |
|---|---|
| Path | `/` |
| Domain | `null` |
| Secure | `true` |
| HttpOnly | `true` |
| SameSite | `Lax` |
| Max-Age | `null` |

The `Max-Age` value is expressed in seconds.

Cookies are session cookies by default.

### Removing cookies

Use an expired cookie with the same name, path, and domain.

```php
$response = $response->withCookie(
    Cookie::expired('language')
);
```

Cookie values are not automatically signed or encrypted.

Multiple cookies can be attached to a response without
replacing existing Set-Cookie headers.

## Uploaded Files

Uploaded files are represented by `UploadedFile` instances.

```php
$file = $request->file('document');

if ($file !== null && $file->isSuccessful()) {
    $filename = $file->clientFilename();
    $size = $file->size();
}
```

### Uploaded file API

| Method | Description |
|---|---|
| `clientFilename()` | Client-provided filename |
| `clientMediaType()` | Client-provided media type |
| `temporaryPath()` | Temporary file path |
| `size()` | File size in bytes |
| `error()` | Typed upload error |
| `isSuccessful()` | Checks the PHP upload status |
| `isUploadedFile()` | Verifies the HTTP upload origin |
| `moveTo()` | Moves the uploaded file |

Multiple files can be retrieved using `filesFor()`.

```php
foreach ($request->filesFor('documents') as $file) {
    if (!$file->isSuccessful()) {
        continue;
    }

    // Validate and store the uploaded file.
}
```

The original filename and media type must not be trusted.

Applications must validate file contents, enforce size
restrictions, and generate trusted storage destinations.

## Response

The `Response` class represents an outgoing HTTP response.

```php
use Everfrost\Silverweave\Http\HttpStatus;
use Everfrost\Silverweave\Http\Response;

$response = new Response(
    body: 'Everfrost',
    status: HttpStatus::OK
);
```

### HTML responses

```php
return Response::html('<h1>Welcome to Everfrost</h1>');
```

### JSON responses

```php
return Response::json([
    'status' => 'ok',
]);
```

### Text responses

```php
return Response::text('Service operational');
```

### Redirections

```php
return Response::redirect(
    '/dashboard',
    HttpStatus::SEE_OTHER
);
```

Supported redirection status codes are:

- 301
- 302
- 303
- 307
- 308

The default redirection status is 302.

Applications must validate untrusted redirection destinations
to prevent open redirect vulnerabilities.

### Empty responses

```php
return Response::noContent();
```

This creates a response with status 204 and an empty body.

### Response status

Responses support integer status codes between 100 and 599,
as well as the `HttpStatus` enumeration.

```php
$response->status();
$response->httpStatus();
$response->isInformational();
$response->isSuccessful();
$response->isRedirection();
$response->isClientError();
$response->isServerError();
$response->isError();
```

Unlisted status codes return `null` from `httpStatus()`.

### Response headers

```php
$response = Response::json(['status' => 'ok'])
    ->withHeader('Cache-Control', 'no-store')
    ->withHeader('X-Content-Type-Options', 'nosniff');
```

Use `withAddedHeader()` to append a value without replacing
existing values.

Use `withoutHeader()` to remove all values of a header.

The `allHeaderValues()` method returns all headers and their
associated values.

## Binary Responses

Binary responses support arbitrary byte sequences.

```php
return Response::binary(
    body: $binaryContent,
    contentType: 'application/pdf'
);
```

Binary responses automatically define:

- Content-Type
- Content-Length
- X-Content-Type-Options

Content length is calculated in bytes.

## File Downloads

### Generated content

```php
return Response::download(
    body: $generatedContent,
    filename: 'report.pdf',
    contentType: 'application/pdf'
);
```

### Local files

```php
return Response::downloadFile(
    path: $filePath,
    filename: 'report.pdf',
    contentType: 'application/pdf'
);
```

The default maximum file size is 8 MiB.
This limit can be overridden using the `maxBytes` argument.

Files are loaded into memory before emission.

### Content disposition

The `ContentDisposition` class supports attachment and inline
dispositions.

```php
use Everfrost\Silverweave\Http\ContentDisposition;

ContentDisposition::attachment('report.pdf');
ContentDisposition::inline('report.pdf');
```

Unicode filenames are supported through an ASCII fallback
and an encoded UTF-8 filename parameter.

## Streamed Responses

Streamed responses produce their content incrementally.

```php
return Response::stream(
    static function (): iterable {
        yield 'First part';
        yield 'Second part';
        yield 'Third part';
    },
    headers: [
        'Content-Type' => 'text/plain; charset=utf-8',
    ]
);
```

A streamed response cannot contain a regular body.

The producer must return an iterable of strings.
For streamed responses, `body()` returns an empty string.

Use `isStreamed()` to identify streamed responses and
`chunks()` to access their content.

### Streamed file downloads

```php
return Response::streamFile(
    path: $filePath,
    filename: 'archive.zip',
    contentType: 'application/zip'
);
```

Files are read in 64 KiB chunks.

Streamed responses do not currently support Content-Length.

Actual delivery timing depends on PHP and web server
buffering configuration.

## Response Validation

Responses are validated during construction and before
emission.

The following constraints are enforced:

- Status codes must be between 100 and 599.
- Informational responses cannot contain a body.
- Status codes 204, 205, and 304 cannot contain a body.
- Informational responses and status 204 cannot define
  Content-Length.
- Status 205 cannot define a non-zero Content-Length.
- Content-Length must contain a single numeric value.
- Content-Length must match the emitted regular body.
- Transfer-Encoding must be managed by the HTTP server.
- Regular bodies and streamed bodies cannot be combined.
- Streamed responses cannot define Content-Length.

HEAD and 304 responses may declare the length of the
corresponding representation under HTTP protocol constraints.

The application remains responsible for ensuring that
representation metadata is accurate.

## Response Emission

The `ResponseEmitter` class sends responses through the
native PHP HTTP environment.

```php
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Http\ResponseEmitter;

$request = (new RequestFactory())->fromGlobals();

$response = Response::json([
    'status' => 'ok',
]);

(new ResponseEmitter())->emit($response, $request);
```

The emitter is responsible for:

1. Validating the response before emission.
2. Setting the HTTP status code.
3. Sending response headers.
4. Preserving multiple Set-Cookie headers.
5. Sending the response body or stream when allowed.

HEAD requests do not emit response bodies or execute
stream producers.

Response emission should occur before application output
has been sent to the client.

## Immutability

Requests, responses, header bags, and cookies are immutable
value objects.

Methods that modify a request or response return a new
instance.

```php
$original = Response::text('Everfrost');

$modified = $original->withHeader(
    'Cache-Control',
    'no-store'
);
```

The original response remains unchanged.

Immutability does not guarantee that objects stored inside
request attributes or stream producers are themselves immutable.

## Security Considerations

The HTTP module provides foundational HTTP validation.

Applications remain responsible for:

- Authentication and authorization
- Input and business validation
- CSRF protection
- Rate limiting
- HTML escaping
- Cookie signing and encryption
- File content validation
- Trusted file storage and download paths
- Trusted redirection destinations

Client-provided headers, cookies, filenames, and request
parameters must always be treated as untrusted input.

## Current Limitations

The following features are not currently supported:

- PSR-7 and PSR-17 interfaces
- Arbitrarily nested uploaded file structures
- Raw request body access
- Configurable JSON body size limits
- HTTP Range requests
- Content-Length for streamed responses
- Automatic content negotiation
- Server-Sent Events as a dedicated abstraction
- Protocol upgrades and CONNECT tunnels
- Intermediate response emission

## Testing

The HTTP module is covered by unit and integration tests.

Integration tests use the native PHP HTTP development server
to verify actual response emission.

Run the complete quality checks:

```shell
composer check
```

Run the response emitter integration tests:

```shell
vendor/bin/phpunit --filter ResponseEmitterTest
```

Integration tests require local TCP sockets and permission
to start PHP subprocesses. 