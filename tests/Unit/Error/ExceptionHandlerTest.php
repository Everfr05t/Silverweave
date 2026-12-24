<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Error;

use Everfrost\Silverweave\Error\ErrorRendererInterface;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExceptionHandlerTest extends TestCase
{
    public function testItHandlesRouteNotFoundExceptions(): void
    {
        $handler = new ExceptionHandler();

        $response = $handler->handle(new RouteNotFoundException());

        self::assertSame(404, $response->status());
        self::assertSame(
            '{"error":"Not Found"}',
            $response->body()
        );
    }

    public function testItPreservesAllowedMethods(): void
    {
        $handler = new ExceptionHandler();

        $response = $handler->handle(
            new MethodNotAllowedException([
                'GET',
                'HEAD',
                'OPTIONS',
            ])
        );

        self::assertSame(405, $response->status());
        self::assertSame('GET, HEAD, OPTIONS', $response->header('Allow'));
    }

    public function testItHidesInternalErrorsByDefault(): void
    {
        $handler = new ExceptionHandler();

        $response = $handler->handle(new RuntimeException('Internal details.'));

        self::assertSame(500, $response->status());
        self::assertSame('{"error":"Internal Server Error"}', $response->body());
    }

    public function testItExposesDebugDetailsWhenEnabled(): void
    {
        $handler = new ExceptionHandler(
            mapper: new ExceptionMapper(debug: true)
        );

        $response = $handler->handle(new RuntimeException('Unexpected failure.'));

        self::assertSame(500, $response->status());
        self::assertSame(
            '{"error":"Internal Server Error","exception":"RuntimeException","message":"Unexpected failure."}',
            $response->body()
        );
    }

    public function testItSupportsHtmlRendering(): void
    {
        $handler = new ExceptionHandler(
            renderer: new HtmlErrorRenderer()
        );

        $response = $handler->handle(new RouteNotFoundException());

        self::assertSame(404, $response->status());
        self::assertSame('text/html; charset=utf-8', $response->header('Content-Type'));
        self::assertStringContainsString('<h1>404 Not Found</h1>', $response->body());
    }

    public function testItFallsBackWhenRenderingFails(): void
    {
        $renderer = $this->createMock(ErrorRendererInterface::class);
        $renderer->expects(self::once())->method('render')
            ->willThrowException(new RuntimeException('Renderer failure.'));

        $handler = new ExceptionHandler(
            renderer: $renderer
        );

        $response = $handler->handle(new RouteNotFoundException());

        self::assertSame(500, $response->status());
        self::assertSame('{"error":"Internal Server Error"}', $response->body());
    }


    public function testItHandlesInvalidDebugEncoding(): void
    {
        $handler = new ExceptionHandler(
            mapper: new ExceptionMapper(debug: true)
        );

        $response = $handler->handle(new RuntimeException("\xFF"));

        self::assertSame(500, $response->status());
        self::assertStringContainsString('Internal Server Error', $response->body());
        self::assertStringNotContainsString("\xFF", $response->body());
    }
}
