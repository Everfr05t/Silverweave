<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Error;

use Everfrost\Silverweave\Error\ExceptionMapper;
use Everfrost\Silverweave\Http\Exception\InvalidHttpMethodException;
use Everfrost\Silverweave\Http\Exception\InvalidJsonBodyException;
use Everfrost\Silverweave\Http\Exception\RequestBodyTooLargeException;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExceptionMapperTest extends TestCase
{
    public function testItMapsInvalidJsonExceptions(): void
    {
        $mapper = new ExceptionMapper();

        $error = $mapper->map(new InvalidJsonBodyException('Invalid JSON.'));

        self::assertSame(400, $error->status());
        self::assertSame('Invalid JSON request body', $error->message());
    }

    public function testItMapsRouteNotFoundExceptions(): void
    {
        $mapper = new ExceptionMapper();

        $error = $mapper->map(new RouteNotFoundException());

        self::assertSame(404, $error->status());
        self::assertSame('Not Found', $error->message());
    }

    public function testItMapsMethodNotAllowedExceptions(): void
    {
        $mapper = new ExceptionMapper();

        $error = $mapper->map(new MethodNotAllowedException(['GET', 'HEAD', 'OPTIONS']));

        self::assertSame(405, $error->status());
        self::assertSame('Method Not Allowed', $error->message());
        self::assertSame(['Allow' => 'GET, HEAD, OPTIONS'], $error->headers());
    }

    public function testItMapsRequestBodyTooLargeExceptions(): void
    {
        $mapper = new ExceptionMapper();

        $error = $mapper->map(new RequestBodyTooLargeException('Request exceeds allowed size.'));

        self::assertSame(413, $error->status());
        self::assertSame('Request body too large', $error->message());
    }


    public function testItHidesInternalExceptionDetailsByDefault(): void
    {
        $mapper = new ExceptionMapper();

        $error = $mapper->map(new RuntimeException('Unexpected failure.'));

        self::assertSame(500, $error->status());
        self::assertSame('Internal Server Error', $error->message());
        self::assertSame([], $error->headers());
        self::assertSame([], $error->debugDetails());
    }


    public function testItIncludesExceptionDetailsInDebugMode(): void
    {
        $mapper = new ExceptionMapper(debug: true);

        $error = $mapper->map(new RuntimeException('Unexpected failure.'));

        self::assertSame(500, $error->status());
        self::assertSame(
            [
                'exception' => RuntimeException::class,
                'message' => 'Unexpected failure.',
            ],
            $error->debugDetails()
        );
    }

    public function testItMapsInvalidHttpMethodsToBadRequest(): void
    {
        $mapper = new ExceptionMapper();

        $details = $mapper->map(new InvalidHttpMethodException());

        self::assertSame(400, $details->status());
    }
}
