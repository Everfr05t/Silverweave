<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

use InvalidArgumentException;

enum HttpMethod: string
{
    case GET = 'GET';
    case HEAD = 'HEAD';
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
    case OPTIONS = 'OPTIONS';
    case CONNECT = 'CONNECT';
    case TRACE = 'TRACE';

    public function isSafe(): bool
    {
        return match($this) {
            self::GET,
            self::HEAD,
            self::OPTIONS,
            self::TRACE => true,
            default => false,
        };
    }

    public function isIdempotent(): bool
    {
        return $this->isSafe() || match ($this) {
            self::PUT,
            self::DELETE => true,
            default => false,
        };
    }

    public static function normalize(string|self $method): string
    {
        return $method instanceof self ? $method->value : strtoupper($method);
    }

    public static function isValid(string|self $method): bool
    {
        return preg_match('/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/', self::normalize($method)) === 1;
    }

    public static function validate(string|self $method): string
    {
        if (!self::isValid($method)) {
            throw new InvalidArgumentException('Invalid HTTP method.');
        }

        return self::normalize($method);
    }
}
