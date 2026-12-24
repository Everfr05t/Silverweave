<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http;

use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Upload\UploadedFile;
use Everfrost\Silverweave\Http\Upload\UploadError;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testItStoresTheHttpMethod(): void
    {
        $request = new Request("GET", "/status");
        self::assertSame("GET", $request->method());
    }

    public function testItNormalizesTheHttpMethodToUppercase(): void
    {
        $request = new Request("post", "/projects");
        self::assertSame("POST", $request->method());
    }

    public function testItStoresThePath(): void
    {
        $request = new Request("GET", "/status");
        self::assertSame("/status", $request->path());
    }

    public function testItStoresQueryParameters(): void
    {
        $request = new Request("GET", "/projects", query: ["page" => "2"]);
        self::assertSame("2", $request->query("page"));
    }

    public function testItReturnsDefaultForMissingQueryParameters(): void
    {
        $request = new Request("GET", "/projects");
        self::assertSame("default", $request->query("missing", "default"));
    }

    public function testItDoesNotModifyInputValues(): void
    {
        $request = new Request("POST", "/login", body: ["password" => " secret "]);
        self::assertSame(" secret ", $request->input("password"));
    }

    public function testItStoresHeaders(): void
    {
        $request = new Request('GET', '/', headers: ['Accept' => 'application/json']);

        self::assertSame('application/json', $request->header('accept'));
        self::assertTrue($request->hasHeader('Accept'));
    }

    public function testItAddsHeadersImmutably(): void
    {
        $request = new Request('GET', '/');

        $modified = $request->withHeader('Accept', 'application/json');

        self::assertFalse($request->hasHeader('Accept'));
        self::assertTrue($modified->hasHeader('Accept'));
    }

    public function testItPreservesHeadersWhenAddingAttributes(): void
    {
        $request = new Request('GET', '/', headers: ['Accept' => 'application/json']);
        $modified = $request->withAttribute('user.id', 42);

        self::assertSame('application/json', $modified->header('Accept'));
        self::assertSame(42, $modified->attribute('user.id'));
    }

    public function testItAcceptsTypedHttpMethods(): void
    {
        $request = new Request(HttpMethod::POST, '/projects');

        self::assertSame('POST', $request->method());
        self::assertSame(HttpMethod::POST, $request->httpMethod());
    }

    public function testItComparesHttpMethods(): void
    {
        $request = new Request(HttpMethod::GET, '/');

        self::assertTrue($request->isMethod(HttpMethod::GET));
        self::assertTrue($request->isMethod('get'));
        self::assertFalse($request->isMethod(HttpMethod::POST));
    }

    public function testItSupportsExtensionMethods(): void
    {
        $request = new Request('PROPFIND', '/');

        self::assertSame('PROPFIND', $request->method());
        self::assertNull($request->httpMethod());
        self::assertTrue($request->isMethod('PROPFIND'));
        self::assertFalse($request->isSafe());
        self::assertFalse($request->isIdempotent());
    }

    public function testItIdentifiesMethodProperties(): void
    {
        $get = new Request(HttpMethod::GET, '/');
        $put = new Request(HttpMethod::PUT, '/');
        $post = new Request(HttpMethod::POST, '/');

        self::assertTrue($get->isSafe());
        self::assertTrue($get->isIdempotent());

        self::assertFalse($put->isSafe());
        self::assertTrue($put->isIdempotent());

        self::assertFalse($post->isSafe());
        self::assertFalse($post->isIdempotent());
    }

    public function testItPreservesTypedMethodsWhenAddingAttributes(): void
    {
        $request = new Request(HttpMethod::GET, '/');
        $modified = $request->withAttribute('example', true);

        self::assertSame(HttpMethod::GET, $modified->httpMethod());
        self::assertTrue($modified->attribute('example'));
    }

    public function testItPreservesExplicitNullInputValues(): void
    {
        $request = new Request(
            HttpMethod::PATCH,
            '/projects/1',
            body: [
                'description' => null,
            ]
        );

        self::assertNull($request->input('description', 'default'));
        self::assertSame('default', $request->input('missing', 'default'));
    }

    public function testItPreservesBodyWhenAddingHeaders(): void
    {
        $request = new Request(
            HttpMethod::POST,
            '/projects',
            body: [
                'name' => 'Everfrost',
                'active' => true,
            ]
        );
        $modified = $request->withHeader('Accept', 'application/json');

        self::assertSame($request->body(), $modified->body());
    }

    public function testItStoresCookies(): void
    {
        $request = new Request('GET', '/', cookies: ['language' => 'fr-FR',]);

        self::assertSame('fr-FR', $request->cookie('language'));
        self::assertTrue($request->hasCookie('language'));
        self::assertFalse($request->hasCookie('missing'));
        self::assertSame('default', $request->cookie('missing', 'default'));
    }

    public function testItPreservesCookiesAndMultipleHeaders(): void
    {
        $request = new Request('GET', '/', headers: ['Accept' => ['text/html', 'application/json']], cookies: ['language' => 'fr-FR']);
        $modified = $request->withAttribute('example', true)->withHeader('X-Test', 'value');

        self::assertSame('fr-FR', $modified->cookie('language'));
        self::assertSame(['text/html', 'application/json'], $modified->headerValues('Accept'));
    }

    public function testItStoresUploadedFiles(): void
    {
        $file = new UploadedFile('document.pdf', 'application/pdf', '/tmp/upload', 1024, UploadError::OK);

        $request = new Request(
            'POST',
            '/documents',
            files: ['document' => [$file]]
        );

        self::assertSame($file, $request->file('document'));
        self::assertTrue($request->hasFile('document'));
        self::assertFalse($request->hasFile('missing'));
        self::assertNull($request->file('missing'));
        self::assertSame([$file], $request->filesFor('document'));
    }

    public function testItPreservesUploadedFilesWhenModified(): void
    {
        $file = new UploadedFile('document.pdf', 'application/pdf', '/tmp/upload', 1024, UploadError::OK);

        $request = new Request(
            'POST',
            '/documents',
            files: ['document' => [$file]]
        );
        $modified = $request->withAttribute('user.id', 42)->withHeader('X-Test', 'value');

        self::assertSame($file, $modified->file('document'));
        self::assertSame($request->files(), $modified->files());
    }

    public function testItPreservesExplicitNullQueryValues(): void
    {
        $request = new Request(
            method: HttpMethod::GET,
            path: '/',
            query: ['filter' => null]
        );

        self::assertNull($request->query('filter', 'default'));
    }

    public function testItRejectsInvalidHttpMethods(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Request('GET POST', '/');
    }
}
