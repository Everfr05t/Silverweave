<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container;

use Closure;
use Everfrost\Silverweave\Container\Exception\InvalidServiceDefinitionException;

final readonly class ServiceDefinition
{
    /**
     * @param (Closure(ContainerInterface): mixed)|null $factory
     */
    private function __construct(
        private string $id,
        private ServiceLifetime $lifetime,
        private ?string $className = null,
        private ?Closure $factory = null,
        private ?object $instance = null
    ) {
        if ($id === '') {
            throw new InvalidServiceDefinitionException('Service identifier cannot be empty.');
        }
    }

    public static function forClass(
        string $id,
        string $className,
        ServiceLifetime $lifetime = ServiceLifetime::Shared
    ): self {
        if ($className === '' || trim($className) !== $className) {
            throw new InvalidServiceDefinitionException('Invalid service class name.');
        }

        return new self($id, lifetime: $lifetime, className: $className);
    }

    /**
     * @param Closure(ContainerInterface): mixed $factory
     */
    public static function forFactory(
        string $id,
        Closure $factory,
        ServiceLifetime $lifetime = ServiceLifetime::Shared
    ): self {
        return new self(id: $id, lifetime: $lifetime, factory: $factory);
    }

    public static function forInstance(string $id, object $instance): self
    {
        return new self(id: $id, lifetime: ServiceLifetime::Shared, instance: $instance);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function lifetime(): ServiceLifetime
    {
        return $this->lifetime;
    }

    public function className(): ?string
    {
        return $this->className;
    }

    /**
     * @return (Closure(ContainerInterface): mixed)|null
     */
    public function factory(): ?Closure
    {
        return $this->factory;
    }

    public function instance(): ?object
    {
        return $this->instance;
    }
}
