<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container\Exception;

final class CircularDependencyException extends ServiceResolutionException
{
    /**
     * @var list<string>
     */
    private array $path = [];

    /**
     * @param non-empty-list<string> $path
     */
    public static function fromPath(array $path): self
    {
        $exception = new self(
            sprintf('Circular dependency detected: %s.', implode(' -> ', $path))
        );

        $exception->path = $path;

        return $exception;
    }

    /**
     * @return list<string>
     */
    public function path(): array
    {
        return $this->path;
    }
}
