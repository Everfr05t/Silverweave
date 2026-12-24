<?php


declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Routing;

use Closure;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RouterIndexTest extends TestCase
{
    public function testItIndexesRoutesByHttpMethod(): void
    {
        $router = new Router();
        $router->get('/projects/create', self::handler());
        $router->post('/projects/{action}', self::handler());

        $get = $router->match(new Request('GET', '/projects/create'));
        $post = $router->match(new Request('POST', '/projects/create'));

        self::assertNotNull($get);
        self::assertNotNull($post);
        self::assertSame('/projects/create', $get->path());
        self::assertSame('/projects/{action}', $post->path());
    }


    public function testItPreservesParameterExtraction(): void
    {
        $router = new Router();
        $router->get('/projects/{id}', self::handler());

        $match = $router->resolve(new Request('GET', '/projects/42'));

        self::assertNotNull($match);
        self::assertSame(['id' => '42'], $match->parameters());
    }


    public function testItUpdatesPrioritiesAfterRegistration(): void
    {
        $router = new Router();
        $router->get('/projects/{slug}', self::handler());

        $initial = $router->match(new Request('GET', '/projects/42'));

        self::assertNotNull($initial);
        self::assertSame('/projects/{slug}', $initial->path());

        $router->get(
            '/projects/{id}',
            self::handler(),
            constraints: ['id' => '[0-9]+']
        );

        $updated = $router->match(new Request('GET', '/projects/42'));

        self::assertNotNull($updated);
        self::assertSame('/projects/{id}', $updated->path());
    }


    public function testItPreservesHeadFallback(): void
    {
        $router = new Router();
        $router->get('/projects', self::handler());

        $route = $router->match(new Request('HEAD', '/projects'));

        self::assertNotNull($route);
        self::assertSame('GET', $route->method());
    }


    public function testExplicitHeadRoutesTakePrecedence(): void
    {
        $router = new Router();
        $router->get('/projects/42', self::handler());
        $router->head('/projects/{id}', self::handler());

        $route = $router->match(new Request('HEAD', '/projects/42'));

        self::assertNotNull($route);
        self::assertSame('HEAD', $route->method());
    }


    public function testItCombinesAllowedMethods(): void
    {
        $router = new Router();
        $router->get('/projects/42', self::handler());
        $router->post(
            '/projects/{id}',
            self::handler(),
            constraints: ['id' => '[0-9]+']
        );

        $request = new Request('OPTIONS', '/projects/42');

        $route = $router->match($request);

        self::assertNotNull($route);

        $response = ($route->handler())($request);

        self::assertSame(204, $response->status());
        self::assertSame('GET, HEAD, OPTIONS, POST', $response->header('Allow'));
    }


    public function testItDoesNotMatchUnknownPaths(): void
    {
        $router = new Router();
        $router->get(
            '/projects/{id}',
            self::handler(),
            constraints: ['id' => '[0-9]+']
        );

        self::assertNull($router->match(new Request('GET', '/projects/unknown')));
        self::assertNull($router->match(new Request('OPTIONS', '/projects/unknown')));
    }

    public function testAutomaticOptionsPreservesRegistrationOrder(): void
    {
        $router = new Router();
        $router->get('/unrelated', self::handler());
        $router->post('/projects/{postId}', self::handler());
        $router->get('/projects/{getId}', self::handler());

        $match = $router->resolve(new Request('OPTIONS', '/projects/42'));

        self::assertNotNull($match);
        self::assertSame(['postId' => '42'], $match->parameters());
    }


    /**
     * @return Closure(Request): Response
     */
    private static function handler(): Closure
    {
        return static fn (Request $request): Response =>
            Response::text('OK');
    }
}
