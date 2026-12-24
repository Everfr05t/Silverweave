<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http\Cookie;

use Everfrost\Silverweave\Http\Cookie\Cookie;
use Everfrost\Silverweave\Http\Cookie\SameSite;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CookieTest extends TestCase
{
    public function testItCreatesSecureCookiesByDefault(): void
    {
        $cookie = new Cookie('session', 'abc123');
        self::assertSame('session=abc123; Path=/; Secure; HttpOnly; SameSite=Lax', $cookie->toHeader());
    }

    public function testItEncodesCookieValues(): void
    {
        $cookie = new Cookie('example', 'hello world;');
        self::assertStringContainsString('example=hello%20world%3B', $cookie->toHeader());
    }

    public function testItSupportsPersistentCookies(): void
    {
        $cookie = new Cookie(
            name: 'language',
            value: 'fr-FR',
            maxAge: 3600,
            httpOnly: false
        );

        self::assertStringContainsString('Max-Age=3600', $cookie->toHeader());
        self::assertStringNotContainsString('HttpOnly', $cookie->toHeader());
    }

    public function testItCreatesExpiredCookies(): void
    {
        $cookie = Cookie::expired('session');

        self::assertStringContainsString('Max-Age=0', $cookie->toHeader());
        self::assertStringContainsString('Expires=Thu, 01 Jan 1970 00:00:00 GMT', $cookie->toHeader());
    }

    public function testItRejectsInvalidCookieNames(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Cookie('invalid name');
    }

    public function testItRejectsInsecureSameSiteNone(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Cookie(
            name: 'session',
            secure: false,
            sameSite: SameSite::NONE
        );
    }

    public function testItRejectsInvalidHostPrefixedCookies(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Cookie(
            name: '__Host-session',
            domain: 'example.com'
        );
    }
}
