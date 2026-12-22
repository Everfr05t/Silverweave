<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

use Everfrost\Silverweave\Http\Exception\InvalidHttpMethodException;
use Everfrost\Silverweave\Http\Exception\InvalidJsonBodyException;
use Everfrost\Silverweave\Http\Exception\RequestBodyTooLargeException;
use Everfrost\Silverweave\Http\Upload\UploadedFileFactory;
use JsonException;
use RuntimeException;

final class RequestFactory
{
    private const MAX_JSON_BODY_SIZE = 1048576;

    public function fromGlobals(): Request
    {
        $headers = $this->extractHeaders($_SERVER);

        $rawBody = $this->isJsonContentType($headers['content-type'] ?? '') ? $this->readRawBody() : '';

        return $this->fromArrays(
            server: $_SERVER,
            query: $_GET,
            post: $_POST,
            rawBody: $rawBody,
            cookies: $_COOKIE,
            files: $_FILES
        );
    }

    /**
     * @param array<array-key, mixed> $server
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $post
     * @param array<array-key, mixed> $cookies
     * @param array<array-key, mixed> $files
     */
    public function fromArrays(
        array $server = [],
        array $query = [],
        array $post = [],
        string $rawBody = '',
        array $cookies = [],
        array $files = []
    ): Request {
        $method = $this->serverString($server, 'REQUEST_METHOD', 'GET');
        if (!HttpMethod::isValid($method)) {
            throw new InvalidHttpMethodException('Invalid HTTP request method.');
        }

        $requestUri = $this->serverString($server, 'REQUEST_URI', '/');
        $path = parse_url($requestUri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $headers = $this->extractHeaders($server);
        $body = $this->isJsonContentType($headers['content-type'] ?? '') ? $this->decodeJsonBody($rawBody) : $post;

        return new Request(
            method: $method,
            path: $path,
            query: $query,
            body: $body,
            headers: $headers,
            cookies: $this->normalizeCookies($cookies),
            files: (new UploadedFileFactory())->fromArray($files)
        );
    }

    /**
     * @param array<array-key, mixed> $server
     */
    private function serverString(array $server, string $key, string $default): string
    {
        $value = $server[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    /**
     * @param array<array-key, mixed> $server
     *
     * @return array<string, string>
     */
    private function extractHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (!is_string($key) || !is_string($value)) {
                continue;
            }

            if ($key === 'HTTP_PROXY') {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));

                $headers[$name] = $value;
            }
        }

        foreach (['CONTENT_TYPE', 'CONTENT_LENGTH'] as $key) {
            $value = $server[$key] ?? null;

            if (is_string($value)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    private function isJsonContentType(string $contentType): bool
    {
        $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));

        return $mediaType === 'application/json' || (
            str_starts_with($mediaType, 'application/')
            && str_ends_with($mediaType, '+json')
        );
    }

    private function readRawBody(): string
    {
        $body = file_get_contents('php://input', false, null, 0, self::MAX_JSON_BODY_SIZE + 1);

        if ($body === false) {
            throw new RuntimeException('Unable to read the HTTP request body.');
        }

        return $body;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decodeJsonBody(string $body): array
    {
        if (strlen($body) > self::MAX_JSON_BODY_SIZE) {
            throw new RequestBodyTooLargeException('The JSON request body exceeds the allowed size.');
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidJsonBodyException('The request body contains invalid JSON.', 0, $exception);
        }

        if (!is_array($decoded)) {
            throw new InvalidJsonBodyException('The JSON request body must be an object or an array.');
        }

        return $decoded;
    }

    /**
     * @param array<array-key, mixed> $cookies
     *
     * @return array<array-key, string>
     */
    private function normalizeCookies(array $cookies): array
    {
        $normalized = [];

        foreach ($cookies as $name => $value) {
            if (is_string($value)) {
                $normalized[$name] = $value;
            }
        }

        return $normalized;
    }
}
