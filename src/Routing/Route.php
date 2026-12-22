<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

use Closure;
use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use InvalidArgumentException;

final readonly class Route
{
    private string $method;

    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    private RoutePattern $pattern;

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function __construct(
        string|HttpMethod $method,
        private string $path,
        private Closure $handler,
        array $middlewares = [],
        array $constraints = [],
        private ?string $name = null
    ) {
        $this->method = HttpMethod::validate($method);
        $this->middlewares = $middlewares;

        $this->validate();

        $this->pattern = new RoutePattern($this->path, $constraints);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function httpMethod(): ?HttpMethod
    {
        return HttpMethod::tryFrom($this->method);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function name(): ?string
    {
        return $this->name;
    }

    /**
     * @return Closure(Request): Response
     */
    public function handler(): Closure
    {
        return $this->handler;
    }

    /**
     * @return list<MiddlewareInterface>
     */
    public function middlewares(): array
    {
        return $this->middlewares;
    }

    public function isDynamic(): bool
    {
        return $this->pattern->isDynamic();
    }

    /**
     * @return list<string>
     */
    public function parameterNames(): array
    {
        return $this->pattern->parameterNames();
    }

    /**
     * @return array<string, string>|null
     */
    public function matchParameters(string $path): ?array
    {
        return $this->pattern->match($path);
    }

    public function matches(string|HttpMethod $method, string $path): bool
    {
        return $this->method === HttpMethod::normalize($method)
            && $this->pattern->match($path) !== null;
    }

    private function validate(): void
    {
        if ($this->name !== null && preg_match('~\A[A-Za-z_][A-Za-z0-9_.-]*\z~', $this->name) !== 1) {
            throw new InvalidArgumentException('Invalid route name.');
        }
    }

    /**
     * @return array<string,string>
     */
    public function constraints(): array
    {
        return $this->pattern->constraints();
    }

    /**
     * @return list<string>
     */
    public function optionalParameterNames(): array
    {
        return $this->pattern->optionalParameterNames();
    }

    public function isOptional(string $name): bool
    {
        return $this->pattern->isOptional($name);
    }

    public function pattern(): RoutePattern
    {
        return $this->pattern;
    }
}
