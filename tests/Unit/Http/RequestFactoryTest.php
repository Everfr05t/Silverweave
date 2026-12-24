<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http;

use Everfrost\Silverweave\Http\Exception\InvalidHttpMethodException;
use Everfrost\Silverweave\Http\Exception\InvalidJsonBodyException;
use Everfrost\Silverweave\Http\Exception\RequestBodyTooLargeException;
use Everfrost\Silverweave\Http\RequestFactory;
use PHPUnit\Framework\TestCase;

final class RequestFactoryTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SERVER = [];
        $_GET = [];
        $_POST = [];
        $_COOKIE = [];
        $_FILES = [];
    }

    public function testItCreatesARequestFromGlobals(): void
    {
        $_SERVER["REQUEST_METHOD"] = "POST";
        $_SERVER["REQUEST_URI"] = "/projects?page=2";

        $_GET = ["page" => "2"];
        $_POST = ["name" => "Everfrost"];

        $request = (new RequestFactory())->fromGlobals();
        self::assertSame('POST', $request->method());
        self::assertSame('/projects', $request->path());
        self::assertSame('2', $request->query("page"));
        self::assertSame("Everfrost", $request->input("name"));
    }

    public function testItUsesDefaultsWhenServerValuesAreMissing(): void
    {
        $_SERVER = [];
        $_GET = [];
        $_POST = [];

        $request = (new RequestFactory())->fromGlobals();

        self::assertSame("GET", $request->method());
        self::assertSame("/", $request->path());
    }

    public function testItExtractsHttpHeaders(): void
    {
        $rawBody = '{"name":"Everfrost"}';

        $request = (new RequestFactory())->fromArrays(
            server: [
                'REQUEST_METHOD' => 'POST',
                'REQUEST_URI' => '/api/projects',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_ACCEPT_LANGUAGE' => 'fr-FR',
                'CONTENT_TYPE' => 'application/json',
                'CONTENT_LENGTH' => (string) strlen($rawBody),
            ],
            rawBody: $rawBody
        );

        self::assertSame('application/json', $request->header('Accept'));
        self::assertSame('fr-FR', $request->header('Accept-Language'));
        self::assertSame('application/json', $request->header('Content-Type'));
        self::assertSame((string) strlen($rawBody), $request->header('Content-Length'));
    }

    public function testItIgnoresHttpProxy(): void
    {
        $_SERVER = ['HTTP_PROXY' => 'http://example.com'];
        $_GET = [];
        $_POST = [];

        $request = (new RequestFactory())->fromGlobals();

        self::assertFalse($request->hasHeader('Proxy'));
    }

    public function testItDecodesJsonObjects(): void
    {
        $request = (new RequestFactory())->fromArrays(
            server: [
                'REQUEST_METHOD' => 'POST',
                'REQUEST_URI' => '/api/projects',
                'CONTENT_TYPE' => 'application/json',
            ],
            rawBody: '{"name":"Everfrost","active":true}'
        );

        self::assertSame('Everfrost', $request->input('name'));
        self::assertTrue($request->input('active'));
    }

    public function testItDecodesJsonArrays(): void
    {
        $request = (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            rawBody: '["Everfrost","Digital Manor"]'
        );

        self::assertSame(['Everfrost', 'Digital Manor'], $request->body());
        self::assertSame('Everfrost', $request->input(0));
    }

    public function testItSupportsStructuredJsonMediaTypes(): void
    {
        $request = (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'Application/Merge-Patch+JSON; charset=utf-8',
            ],
            rawBody: '{"description":null}'
        );

        self::assertSame(['description' => null], $request->body());
    }

    public function testItRejectsMalformedJson(): void
    {
        $this->expectException(InvalidJsonBodyException::class);

        (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            rawBody: '{"name":'
        );
    }

    public function testItRejectsScalarJson(): void
    {
        $this->expectException(InvalidJsonBodyException::class);

        (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            rawBody: '42'
        );
    }

    public function testItRejectsEmptyJsonBodies(): void
    {
        $this->expectException(InvalidJsonBodyException::class);

        (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            rawBody: ''
        );
    }

    public function testItPreservesFormData(): void
    {
        $request = (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            ],
            post: [
                'name' => 'Everfrost',
            ],
            rawBody: 'name=Everfrost'
        );

        self::assertSame('Everfrost', $request->input('name'));
    }

    public function testItRejectsOversizedJsonBodies(): void
    {
        $this->expectException(RequestBodyTooLargeException::class);

        (new RequestFactory())->fromArrays(
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            rawBody: str_repeat(' ', 1048577)
        );
    }

    public function testItExtractsCookiesFromGlobals(): void
    {
        $_SERVER = [];
        $_GET = [];
        $_POST = [];
        $_COOKIE = [
            'language' => 'fr-FR',
            'session' => 'abc123',
            'invalid' => ['value'],
        ];

        $request = (new RequestFactory())->fromGlobals();

        self::assertSame('fr-FR', $request->cookie('language'));
        self::assertSame('abc123', $request->cookie('session'));
        self::assertFalse($request->hasCookie('invalid'));
    }

    public function testItExtractsUploadedFilesFromGlobals(): void
    {
        $_SERVER = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/documents',
            'CONTENT_TYPE' => 'multipart/form-data',
        ];
        $_GET = [];
        $_POST = [];
        $_COOKIE = [];
        $_FILES = [
            'document' => [
                'name' => 'contract.pdf',
                'type' => 'application/pdf',
                'tmp_name' => '/tmp/upload',
                'size' => 1024,
                'error' => UPLOAD_ERR_OK,
            ],
        ];

        $request = (new RequestFactory())->fromGlobals();
        $file = $request->file('document');

        self::assertNotNull($file);
        self::assertSame('contract.pdf', $file->clientFilename());
        self::assertTrue($request->hasFile('document'));
    }

    public function testItRejectsInvalidHttpRequestMethods(): void
    {
        $this->expectException(InvalidHttpMethodException::class);

        (new RequestFactory())->fromArrays(
            server: [
                'REQUEST_METHOD' => 'GET POST',
                'REQUEST_URI' => '/'
            ]
        );
    }
}
