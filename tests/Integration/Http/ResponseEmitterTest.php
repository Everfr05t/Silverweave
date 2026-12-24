<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Http;

use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ResponseEmitterTest extends TestCase
{
    /** @var resource|null */
    private static $process = null;
    private static string $address;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new RuntimeException('Unable to allocate a test server port');
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if ($address === false) {
            throw new RuntimeException('Unable to determine the test server address.');
        }

        self::$address = $address;

        $router = dirname(__DIR__, 2) . '/Fixtures/Http/response-emitter-router.php';

        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';

        $process = proc_open(
            [
                PHP_BINARY, '-S', self::$address, $router
            ],
            [
                0 => ['file', $nullDevice, 'r'],
                1 => ['file', $nullDevice, 'a'],
                2 => ['file', $nullDevice, 'a']
            ],
            $pipes,
            dirname(__DIR__, 3)
        );
        if ($process === false) {
            throw new RuntimeException('Unable to start the HTTP test server.');
        }
        self::$process = $process;

        for ($attempt = 0; $attempt < 50; ++$attempt) {
            $connection = @stream_socket_client('tcp://' . self::$address, timeout: 0.1);
            if ($connection !== false) {
                fclose($connection);
                return;
            }

            usleep(50000);
        }

        self::tearDownAfterClass();

        throw new RuntimeException('The HTTP test server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$process !== null) {
            proc_terminate(self::$process);
            proc_close(self::$process);

            self::$process = null;
        }
    }

    /**
     * @return array{
     *      status: int,
     *      headers: array<array-key, list<string>>,
     *      body: string
     * }
     */
    private function request(string $path, string $method = 'GET'): array
    {
        $connection = stream_socket_client('tcp://' . self::$address, timeout: 5);
        if ($connection === false) {
            throw new RuntimeException('Unable to connect to the HTTP test server.');
        }

        try {
            stream_set_timeout($connection, 5);

            $request = sprintf(
                "%s %s HTTP/1.0\r\nHost:localhost\r\nConnection:close\r\n\r\n",
                $method,
                $path
            );

            if (fwrite($connection, $request) !== strlen($request)) {
                throw new RuntimeException('Unable to send the HTTP request.');
            }

            $rawResponse = stream_get_contents($connection);
            if ($rawResponse === false || stream_get_meta_data($connection)['timed_out']) {
                throw new RuntimeException('Unable to read the HTTP response.');
            }
        } finally {
            fclose($connection);
        }

        $parts = explode("\r\n\r\n", $rawResponse, 2);
        if (count($parts) !== 2) {
            throw new RuntimeException("Invalid HTTP response.");
        }

        [$rawHeaders, $body] = $parts;
        $lines = explode("\r\n", $rawHeaders);

        $statusLine = array_shift($lines);
        if (preg_match('/\AHTTP\/[0-9.]+ ([0-9]{3})\b/', $statusLine, $matches) !== 1) {
            throw new RuntimeException('Invalid HTTP status line');
        }

        $headers = [];
        foreach ($lines as $line) {
            $header = explode(':', $line, 2);
            if (count($header) !== 2) {
                throw new RuntimeException('Invalid HTTP response header.');
            }

            [$name, $value] = $header;
            $headers[strtolower($name)][] = trim($value);
        }

        return [
            'status' => (int) $matches[1],
            'headers' => $headers,
            'body' => $body
        ];
    }

    public function testItEmitsTextResponses(): void
    {
        $response = $this->request('/text');

        self::assertSame(200, $response['status']);
        self::assertSame('Everfrost', $response['body']);
        self::assertSame(['text/plain; charset=utf-8'], $response['headers']['content-type']);
        self::assertSame(['Everfrost'], $response['headers']['x-framework']);
    }

    public function testItEmitsMultipleCookies(): void
    {
        $response = $this->request('/cookies');

        self::assertSame(200, $response['status']);
        self::assertSame(
            [
                'session=abc123; Path=/; Secure; HttpOnly; SameSite=Lax',
                'language=fr-FR; Path=/; Secure; HttpOnly; SameSite=Lax',
            ],
            $response['headers']['set-cookie']
        );
    }

    public function testItEmitsRedirectResponses(): void
    {
        $response = $this->request('/redirect');

        self::assertSame(303, $response['status']);
        self::assertSame(['/dashboard'], $response['headers']['location']);
        self::assertSame('', $response['body']);
    }

    public function testItEmitsBinaryResponses(): void
    {
        $response = $this->request('/binary');

        self::assertSame(200, $response['status']);
        self::assertSame("\x00\x01\xFF", $response['body']);
        self::assertSame(['3'], $response['headers']['content-length']);
        self::assertSame(['application/octet-stream'], $response['headers']['content-type']);
    }

    public function testItEmitsStreamedResponses(): void
    {
        $response = $this->request('/stream');

        self::assertSame(200, $response['status']);
        self::assertSame('FirstSecondThird', $response['body']);
        self::assertSame(['text/plain; charset=utf-8'], $response['headers']['content-type']);
    }

    public function testItDoesNotProduceStreamsForHeadRequests(): void
    {
        $response = $this->request('/head', 'HEAD');

        self::assertSame(200, $response['status']);
        self::assertSame('', $response['body']);
        self::assertArrayNotHasKey('x-producer-executed', $response['headers']);
    }

    public function testItEmitsNoContentResponses(): void
    {
        $response = $this->request('/no-content');

        self::assertSame(204, $response['status']);
        self::assertSame('', $response['body']);
        self::assertArrayNotHasKey('content-length', $response['headers']);
    }

    public function testItRejectsInvalidResponsesBeforeEmission(): void
    {
        $response = $this->request('/invalid-length');

        self::assertSame(500, $response['status']);
        self::assertSame('Invalid response', $response['body']);
        self::assertSame(['true'], $response['headers']['x-validation-failed']);
        self::assertArrayNotHasKey('x-should-not-emit', $response['headers']);
    }
}
