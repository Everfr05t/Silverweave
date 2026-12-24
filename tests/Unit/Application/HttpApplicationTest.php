<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Application;

use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\KernelInterface;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HttpApplicationTest extends TestCase
{
    public function testItPreservesRequestAndResponse(): void
    {
        $request = new Request('GET', '/status');
        $expected = Response::text('OK');

        $kernel = $this->createMock(KernelInterface::class);

        $kernel->expects(self::once())->method('handle')->with($request)->willReturn($expected);

        $application = new HttpApplication($kernel, new ExceptionHandler());

        $result = $application->process(static fn (): Request => $request);

        self::assertSame($request, $result->request());
        self::assertSame($expected, $result->response());
    }

    public function testItHandlesInvalidJsonBeforeKernelExecution(): void
    {
        $kernel = $this->createMock(KernelInterface::class);
        $kernel->expects(self::never())->method('handle');

        $application = new HttpApplication($kernel, new ExceptionHandler());

        $result = $application->process(
            static fn (): Request => (new RequestFactory())->fromArrays(
                server: [
                        'REQUEST_METHOD' => 'POST',
                        'REQUEST_URI' => '/projects',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                rawBody: '{"invalid":'
            )
        );

        self::assertNull($result->request());
        self::assertSame(400, $result->response()->status());
        self::assertSame('{"error":"Invalid JSON request body"}', $result->response()->body());
    }

    public function testItHandlesOversizedRequests(): void
    {
        $kernel = $this->createMock(KernelInterface::class);
        $kernel->expects(self::never())->method('handle');

        $application = new HttpApplication($kernel, new ExceptionHandler());

        $result = $application->process(
            static fn (): Request => (new RequestFactory())->fromArrays(
                server: [
                        'REQUEST_METHOD' => 'POST',
                        'REQUEST_URI' => '/projects',
                        'CONTENT_TYPE' => 'application/json',
                    ],
                rawBody: str_repeat(' ', 1048577)
            )
        );

        self::assertNull($result->request());
        self::assertSame(413, $result->response()->status());
    }

    public function testItHandlesExceptionsFromCustomKernels(): void
    {
        $request = new Request('HEAD', '/failure');

        $kernel = $this->createMock(KernelInterface::class);
        $kernel->expects(self::once())->method('handle')
            ->willThrowException(new RuntimeException('Kernel failure.'));

        $application = new HttpApplication($kernel, new ExceptionHandler());

        $result = $application->process(static fn (): Request => $request);

        self::assertSame($request, $result->request());
        self::assertSame(500, $result->response()->status());
        self::assertFalse($result->response()->allowsBody($request->method()));
    }

    public function testItSupportsCustomExceptionHandlers(): void
    {
        $exception = new RuntimeException('Request creation failed.');
        $expected = Response::text('Service unavailable', 503);

        $kernel = $this->createMock(KernelInterface::class);
        $kernel->expects(self::never())->method('handle');

        $exceptionHandler = $this->createMock(ExceptionHandlerInterface::class);
        $exceptionHandler->expects(self::once())->method('handle')->with($exception)
            ->willReturn($expected);

        $application = new HttpApplication($kernel, $exceptionHandler);

        $result = $application->process(
            static function () use ($exception): Request {
                throw $exception;
            }
        );

        self::assertNull($result->request());
        self::assertSame($expected, $result->response());
    }

    public function testItHandlesRequestsFromGlobals(): void
    {
        $server = $_SERVER;
        $query = $_GET;
        $post = $_POST;
        $cookies = $_COOKIE;
        $files = $_FILES;

        try {
            $_SERVER = [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/status?source=test',
            ];

            $_GET = ['source' => 'test'];
            $_POST = [];
            $_COOKIE = [];
            $_FILES = [];

            $kernel = $this->createMock(KernelInterface::class);
            $kernel->expects(self::once())->method('handle')->willReturn(Response::text('OK'));

            $application = new HttpApplication($kernel, new ExceptionHandler());

            $result = $application->handleFromGlobals();

            $request = $result->request();

            self::assertNotNull($request);
            self::assertSame('GET', $request->method());
            self::assertSame('/status', $request->path());
            self::assertSame('test', $request->query('source'));
            self::assertSame(200, $result->response()->status());
        } finally {
            $_SERVER = $server;
            $_GET = $query;
            $_POST = $post;
            $_COOKIE = $cookies;
            $_FILES = $files;
        }
    }
}
