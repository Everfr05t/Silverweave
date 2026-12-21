<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use InvalidArgumentException;

final readonly class ErrorDetails
{
    /**
     * @param array<string, string> $headers
     * @param array<string, string> $debugDetails
     */
    public function __construct(private int $status, private string $message, private array $headers = [], private array $debugDetails = [])
    {
        if ($status < 400 || $status > 599) {
            throw new InvalidArgumentException('Invalid HTTP error status code.');
        }
    }

    public function status(): int
    {
        return $this->status;
    }

    public function message(): string
    {
        return $this->message;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * @return array<string, string>
     */
    public function debugDetails(): array
    {
        return $this->debugDetails;
    }
}
