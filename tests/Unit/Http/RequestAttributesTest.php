<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http;

use Everfrost\Silverweave\Http\Request;
use PHPUnit\Framework\TestCase;

final class RequestAttributesTest extends TestCase
{
    public function testItCreatesARequestWithAttribute(): void
    {
        $request = new Request('GET', '/dashboard', [], []);

        $modified = $request->withAttribute('example', 'value');

        self::assertSame('value', $modified->attribute('example'));
        self::assertNull($request->attribute('example'));
        self::assertNotSame($request, $modified);
    }

    public function testItPreservesExistingAttributes(): void
    {
        $request = new Request('GET', '/dashboard', [], []);

        $modified = $request->withAttribute('first', 1)->withAttribute('second', 2);

        self::assertSame(1, $modified->attribute('first'));
        self::assertSame(2, $modified->attribute('second'));
    }

    public function testItSupportsDefaultValues(): void
    {
        $request = new Request('GET', '/dashboard', [], []);
        self::assertSame('default', $request->attribute('missing', 'default'));

        $modified = $request->withAttribute('nullable', null);
        self::assertNull($modified->attribute('nullable', 'default'));
    }

    public function testQueryAndBodyDoNotBecomeAttributes(): void
    {
        $request = new Request('POST', '/dashboard', ['identity.user' => 'spoofed-query'], ['identity.user' => 'spoofed-body']);

        self::assertNull($request->attribute('identity.user'));
    }

    public function testBodyFieldDoesNotReadQueryParameters(): void
    {
        $request = new Request('POST', '/clients', ['_csrf' => 'query-token'], ['_csrf' => 'body-token']);
        self::assertSame('body-token', $request->bodyField('_csrf'));

        $queryOnly = new Request('POST', '/clients', ['_csrf' => 'query-token'], []);
        self::assertNull($queryOnly->bodyField('_csrf'));
    }
}
