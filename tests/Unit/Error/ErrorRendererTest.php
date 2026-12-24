<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Error;

use Everfrost\Silverweave\Error\ErrorDetails;
use Everfrost\Silverweave\Error\HtmlErrorRenderer;
use Everfrost\Silverweave\Error\JsonErrorRenderer;
use PHPUnit\Framework\TestCase;

final class ErrorRendererTest extends TestCase
{
    public function testJsonRendererPreservesStatusAndHeaders(): void
    {
        $renderer = new JsonErrorRenderer();

        $response = $renderer->render(
            new ErrorDetails(
                405,
                'Method Not Allowed',
                headers: ['Allow' => 'GET, HEAD, OPTIONS']
            )
        );

        self::assertSame(405, $response->status());
        self::assertSame('{"error":"Method Not Allowed"}', $response->body());
        self::assertSame('GET, HEAD, OPTIONS', $response->header('Allow'));
        self::assertSame('application/json; charset=utf-8', $response->header('Content-Type'));
    }

    public function testJsonRendererPreservesThePublicErrorMessage(): void
    {
        $renderer = new JsonErrorRenderer();

        $response = $renderer->render(
            new ErrorDetails(
                500,
                'Internal Server Error',
                debugDetails: [
                    'error' => 'Overridden',
                    'exception' => 'RuntimeException',
                ]
            )
        );

        self::assertSame(
            '{"error":"Internal Server Error","exception":"RuntimeException"}',
            $response->body()
        );
    }

    public function testHtmlRendererEscapesContent(): void
    {
        $renderer = new HtmlErrorRenderer();

        $response = $renderer->render(
            new ErrorDetails(
                500,
                '<script>alert(1)</script>',
                headers: ['X-Error' => 'test'],
                debugDetails: ['message' => '<strong>Failure</strong>']
            )
        );

        self::assertSame(500, $response->status());
        self::assertSame('text/html; charset=utf-8', $response->header('Content-Type'));
        self::assertSame('test', $response->header('X-Error'));
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $response->body());
        self::assertStringContainsString('&lt;strong&gt;Failure&lt;/strong&gt;', $response->body());
        self::assertStringNotContainsString('<script>', $response->body());
    }
}
