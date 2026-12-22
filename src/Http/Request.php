<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

use Everfrost\Silverweave\Http\Upload\UploadedFile;

final readonly class Request
{
    private HeaderBag $headers;

    /**
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $body
     * @param array<string, mixed> $attributes
     * @param array<array-key, string|list<string>> $headers
     * @param array<array-key, string> $cookies
     * @param array<array-key, list<UploadedFile>> $files
     */
    public function __construct(
        private string|HttpMethod $method,
        private string $path,
        private array $query = [],
        private array $body = [],
        private array $attributes = [],
        array $headers = [],
        private array $cookies = [],
        private array $files = []
    ) {
        $this->headers = new HeaderBag($headers);
    }

    public function method(): string
    {
        return $this->method instanceof HttpMethod
            ? $this->method->value
            : strtoupper($this->method);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->query) ? $this->query[$key] : $default;
    }

    public function input(string|int $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->body) ? $this->body[$key] : $default;
    }

    public function attribute(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        $attributes = $this->attributes;
        $attributes[$name] = $value;

        return new self(
            method: $this->method,
            path: $this->path,
            query: $this->query,
            body: $this->body,
            attributes: $attributes,
            headers: $this->headers->allValues(),
            cookies: $this->cookies,
            files: $this->files
        );
    }

    public function bodyField(string $name): mixed
    {
        return $this->body[$name] ?? null;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers->get($name, $default);
    }

    public function hasHeader(string $name): bool
    {
        return $this->headers->has($name);
    }

    /**
     * @return array<array-key, string>
     */
    public function headers(): array
    {
        return $this->headers->all();
    }

    public function withHeader(string $name, string $value): self
    {
        return new self(
            method: $this->method,
            path: $this->path,
            query: $this->query,
            body: $this->body,
            attributes: $this->attributes,
            headers: $this->headers->with($name, $value)->allValues(),
            cookies: $this->cookies,
            files: $this->files
        );
    }

    public function httpMethod(): ?HttpMethod
    {
        return HttpMethod::tryFrom($this->method());
    }

    public function isMethod(string|HttpMethod $method): bool
    {
        $value = $method instanceof HttpMethod ? $method->value : strtoupper($method);

        return $this->method() === $value;
    }

    public function isSafe(): bool
    {
        return $this->httpMethod()?->isSafe() ?? false;
    }

    public function isIdempotent(): bool
    {
        return $this->httpMethod()?->isIdempotent() ?? false;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function body(): array
    {
        return $this->body;
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        return $this->cookies[$name] ?? $default;
    }

    public function hasCookie(string $name): bool
    {
        return isset($this->cookies[$name]);
    }

    /**
     * @return array<array-key, string>
     */
    public function cookies(): array
    {
        return $this->cookies;
    }

    /**
     * @return list<string>
     */
    public function headerValues(string $name): array
    {
        return $this->headers->getAll($name);
    }

    public function file(string $name, int $index = 0): ?UploadedFile
    {
        return $this->files[$name][$index] ?? null;
    }

    /**
    * @return list<UploadedFile>
    */
    public function filesFor(string $name): array
    {
        return $this->files[$name] ?? [];
    }

    /**
    * @return array<array-key, list<UploadedFile>>
    */
    public function files(): array
    {
        return $this->files;
    }

    public function hasFile(string $name, int $index = 0): bool
    {
        return $this->file($name, $index)?->isSuccessful() ?? false;
    }
}
