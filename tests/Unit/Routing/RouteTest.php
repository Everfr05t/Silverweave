<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Routing\Route;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouteTest extends TestCase
{
    public function testItStoresItsState(): void
    {
        $handler = static fn (Request $request): Response => Response::json(['status' => 'ok',]);
        $route = new Route('GET', '/status', $handler);

        self::assertSame('GET', $route->method());
        self::assertSame('/status', $route->path());
        self::assertSame($handler, $route->handler());
    }

    public function testItMatchesMethodAndPath(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        self::assertTrue($route->matches('get', '/status'));
    }

    public function testItDoesNotMatchAnotherMethod(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        self::assertFalse($route->matches('POST', '/status'));
    }

    public function testItDoesNotMatchAnotherPath(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        self::assertFalse($route->matches('GET', '/projects'));
    }

    public function testItMatchesDynamicRoutes(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );


        self::assertTrue($route->isDynamic());
        self::assertTrue($route->matches(HttpMethod::GET, '/projects/42'));
        self::assertFalse($route->matches(HttpMethod::POST, '/projects/42'));
        self::assertSame(['id'], $route->parameterNames());
        self::assertSame(['id' => '42'], $route->matchParameters('/projects/42'));
        self::assertNull($route->matchParameters('/clients/42'));
    }

    public function testItAcceptsTypedHttpMethods(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('GET', $route->method());
        self::assertSame(HttpMethod::GET, $route->httpMethod());
    }

    public function testItNormalizesHttpMethods(): void
    {
        $route = new Route(
            'post',
            '/projects',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('POST', $route->method());
        self::assertSame(HttpMethod::POST, $route->httpMethod());
    }

    public function testItSupportsExtensionMethods(): void
    {
        $route = new Route(
            'PROPFIND',
            '/resources',
            static fn (Request $request): Response => Response::text('OK')
        );


        self::assertSame('PROPFIND', $route->method());
        self::assertNull($route->httpMethod());
        self::assertTrue($route->matches('PROPFIND', '/resources'));
    }

    public function testItMatchesTypedHttpMethods(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertTrue($route->matches(HttpMethod::GET, '/projects'));
        self::assertFalse($route->matches(HttpMethod::POST, '/projects'));
    }

    #[DataProvider('invalidMethodProvider')]
    public function testItRejectsInvalidHttpMethods(string $method): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid HTTP method.');

        new Route(
            $method,
            '/',
            static fn (Request $request): Response => Response::text('OK')
        );
    }

    /**
    * @return array<string, array{string}>
    */
    public static function invalidMethodProvider(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ['INVALID METHOD'],
            'control-character' => ["GET\r\n"],
            'separator' => ['GET/POST'],
            'tab' => ["GET\t"],
        ];
    }

    #[DataProvider('invalidPathProvider')]
    public function testItRejectsInvalidPaths(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route path.');

        new Route(
            HttpMethod::GET,
            $path,
            static fn (Request $request): Response => Response::text('OK')
        );
    }

    /**
    * @return array<string, array{string}>
    */
    public static function invalidPathProvider(): array
    {
        return [
            'empty' => [''],
            'relative' => ['projects'],
            'query-string' => ['/projects?page=2'],
            'fragment' => ['/projects#details'],
            'whitespace' => ['/my projects'],
            'control-character' => ["/projects\r\n"],
            'backslash' => ['/projects\\details'],
            'absolute-url' => ['https://everfrost.fr/projects'],
        ];
    }

    public function testItAcceptsRootPaths(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('/', $route->path());
        self::assertTrue($route->matches(HttpMethod::GET, '/'));
    }

    public function testItAcceptsRouteParameterSyntax(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('/projects/{id}', $route->path());
    }

    public function testItSupportsConstrainedOptionalRoutes(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects/{id?}',
            static fn (Request $request): Response => Response::text('OK'),
            constraints: [
                'id' => '[0-9]+',
            ]
        );

        self::assertTrue($route->isOptional('id'));
        self::assertSame(['id'], $route->optionalParameterNames());
        self::assertSame(['id' => '[0-9]+'], $route->constraints());
        self::assertTrue($route->matches(HttpMethod::GET, '/projects'));
        self::assertTrue($route->matches(HttpMethod::GET, '/projects/42'));
        self::assertFalse($route->matches(HttpMethod::GET, '/projects/abc'));
    }

    public function testItSupportsNamedRoutes(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK'),
            name: 'projects.show'
        );

        self::assertSame('projects.show', $route->name());

        $unnamed = new Route(
            HttpMethod::GET,
            '/',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertNull($unnamed->name());
    }

    public function testItRejectsInvalidRouteNames(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route name.');

        new Route(
            HttpMethod::GET,
            '/projects',
            static fn (Request $request): Response => Response::text('OK'),
            name: 'invalid route'
        );
    }

    public function testItSupportsUnderscoresInRouteName(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects',
            static fn (Request $request): Response => Response::noContent(),
            name: 'projects.list_all'
        );

        self::assertSame('projects.list_all', $route->name());
    }
}
