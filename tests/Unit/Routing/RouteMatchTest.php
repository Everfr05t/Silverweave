<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Routing\Route;
use Everfrost\Silverweave\Routing\RouteMatch;
use PHPUnit\Framework\TestCase;

final class RouteMatchTest extends TestCase
{
    public function testItStoresRouteAndParameters(): void
    {
        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $match = new RouteMatch($route, ['id' => '42']);

        self::assertSame($route, $match->route());
        self::assertSame(['id' => '42'], $match->parameters());
        self::assertSame('42', $match->parameter('id'));
        self::assertTrue($match->hasParameter('id'));
    }

    public function testItHandlesMissingParameters(): void
    {
        $route = new Route(
            'GET',
            '/projects/{id?}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $match = new RouteMatch($route);

        self::assertSame([], $match->parameters());
        self::assertNull($match->parameter('id'));
        self::assertFalse($match->hasParameter('id'));
        self::assertSame('default', $match->parameter('id', 'default'));
    }

    public function testItEnrichesRequestsWithoutMutatingThem(): void
    {
        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $request = new Request('GET', '/projects/42');
        $request = $request->withAttribute('existing', 'preserved');

        $match = new RouteMatch($route, ['id' => '42']);
        $enriched = $match->applyTo($request);

        self::assertNotSame($request, $enriched);
        self::assertNull($request->attribute(RouteMatch::PARAMETERS_ATTRIBUTE));
        self::assertSame(['id' => '42'], $enriched->attribute(RouteMatch::PARAMETERS_ATTRIBUTE));
        self::assertSame('preserved', $enriched->attribute('existing'));
        self::assertSame('GET', $enriched->method());
        self::assertSame('/projects/42', $enriched->path());
    }
}
