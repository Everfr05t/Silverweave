<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http;

use Everfrost\Silverweave\Http\HttpStatus;
use PHPUnit\Framework\TestCase;

final class HttpStatusTest extends TestCase
{
    public function testItProvidesHttpStatusValues(): void
    {
        self::assertSame(200, HttpStatus::OK->value);
        self::assertSame(404, HttpStatus::NOT_FOUND->value);
        self::assertSame(500, HttpStatus::INTERNAL_SERVER_ERROR->value);
    }

    public function testItValidatesStatusCodeRange(): void
    {
        self::assertTrue(HttpStatus::isValid(100));
        self::assertTrue(HttpStatus::isValid(200));
        self::assertTrue(HttpStatus::isValid(599));

        self::assertFalse(HttpStatus::isValid(99));
        self::assertFalse(HttpStatus::isValid(600));
    }

    public function testItIdentifiesInformationalStatuses(): void
    {
        self::assertTrue(HttpStatus::CONTINUE->isInformational());
        self::assertFalse(HttpStatus::OK->isInformational());
    }

    public function testItIdentifiesSuccessfulStatuses(): void
    {
        self::assertTrue(HttpStatus::OK->isSuccessful());
        self::assertTrue(HttpStatus::CREATED->isSuccessful());
        self::assertFalse(HttpStatus::NOT_FOUND->isSuccessful());
    }

    public function testItIdentifiesRedirections(): void
    {
        self::assertTrue(HttpStatus::MOVED_PERMANENTLY->isRedirection());

        self::assertFalse(HttpStatus::OK->isRedirection());
    }

    public function testItIdentifiesClientErrors(): void
    {
        self::assertTrue(HttpStatus::NOT_FOUND->isClientError());
        self::assertFalse(HttpStatus::OK->isClientError());
    }

    public function testItIdentifiesServerErrors(): void
    {
        self::assertTrue(HttpStatus::INTERNAL_SERVER_ERROR->isServerError());

        self::assertFalse(HttpStatus::NOT_FOUND->isServerError());
    }

    public function testItIdentifiesErrors(): void
    {
        self::assertTrue(HttpStatus::NOT_FOUND->isError());
        self::assertTrue(HttpStatus::SERVICE_UNAVAILABLE->isError());

        self::assertFalse(HttpStatus::OK->isError());
        self::assertFalse(HttpStatus::FOUND->isError());
    }
}
