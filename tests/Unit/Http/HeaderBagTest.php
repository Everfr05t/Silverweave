<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http;

use Everfrost\Silverweave\Http\HeaderBag;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HeaderBagTest extends TestCase
{
    public function testItStoresHeaders(): void
    {
        $headers = new HeaderBag(['Content-Type' => 'application/json',]);
        self::assertSame('application/json', $headers->get('Content-Type'));
    }

    public function testHeaderNamesAreCaseInsensitive(): void
    {
        $headers = new HeaderBag(['Content-Type' => 'application/json']);

        self::assertSame('application/json', $headers->get('content-type'));
        self::assertTrue($headers->has('CONTENT-TYPE'));
    }

    public function testItReturnsDefaultForMissingHeader(): void
    {
        $headers = new HeaderBag();

        self::assertNull($headers->get('Missing'));
        self::assertSame('default', $headers->get('Missing', 'default'));
        self::assertFalse($headers->has('Missing'));
    }

    public function testItAddsHeadersImmutably(): void
    {
        $headers = new HeaderBag();
        $modified = $headers->with('Accept', 'application/json');

        self::assertFalse($headers->has('Accept'));
        self::assertSame('application/json', $modified->get('Accept'));
    }

    public function testItReplacesHeadersRegardlessOfCase(): void
    {
        $headers = new HeaderBag(['Content-Type' => 'application/json']);
        $modified = $headers->with('content-type', 'text/html');

        self::assertCount(1, $modified->all());
        self::assertSame('text/html', $modified->get('Content-Type'));
    }

    public function testItRemovesHeadersImmutably(): void
    {
        $headers = new HeaderBag(['Accept' => 'application/json',]);
        $modified = $headers->without('accept');

        self::assertTrue($headers->has('Accept'));
        self::assertFalse($modified->has('Accept'));
    }

    public function testItRejectsInvalidHeaderNames(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new HeaderBag(['Invalid Header' => 'value']);
    }

    public function testItRejectsHeaderInjection(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new HeaderBag(['X-Test' => "value\r\nX-Injected: true"]);
    }

    public function testItPreservesHeaderNames(): void
    {
        $headers = new HeaderBag(['Content-Type' => 'application/json']);
        self::assertSame(['Content-Type' => 'application/json'], $headers->all());
    }

    public function testItSupportsMultipleHeaderValues(): void
    {
        $headers = new HeaderBag(['Set-Cookie' => ['a=1', 'b=2']]);

        self::assertSame(['a=1', 'b=2'], $headers->getAll('set-cookie'));
        self::assertSame('a=1', $headers->get('Set-Cookie'));
    }

    public function testItAddsHeaderValuesImmutably(): void
    {
        $headers = new HeaderBag(['Set-Cookie' => 'a=1']);
        $modified = $headers->withAdded('set-cookie', 'b=2');

        self::assertSame(['a=1'], $headers->getAll('Set-Cookie'));
        self::assertSame(['a=1', 'b=2'], $modified->getAll('Set-Cookie'));
    }

    public function testItReplacesMultipleHeaderValues(): void
    {
        $headers = new HeaderBag(['Set-Cookie' => ['a=1', 'b=2']]);
        $modified = $headers->with('Set-Cookie', 'c=3');

        self::assertSame(['c=3'], $modified->getAll('Set-Cookie'));
    }
}
