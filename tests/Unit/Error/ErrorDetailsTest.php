<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Error;

use Everfrost\Silverweave\Error\ErrorDetails;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ErrorDetailsTest extends TestCase
{
    public function testItStoresErrorDetails(): void
    {
        $error = new ErrorDetails(
            405,
            'Method Not Allowed',
            headers: ['Allow' => 'GET, HEAD, OPTIONS'],
            debugDetails: ['context' => 'Test']
        );

        self::assertSame(405, $error->status());
        self::assertSame('Method Not Allowed', $error->message());
        self::assertSame(['Allow' => 'GET, HEAD, OPTIONS'], $error->headers());
        self::assertSame(['context' => 'Test'], $error->debugDetails());
    }

    public function testItRejectsNonErrorStatusCodes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid HTTP error status code.');

        new ErrorDetails(200, 'OK');
    }
}
