<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container;

use Everfrost\Silverweave\Container\Exception\InvalidServiceDefinitionException;
use Everfrost\Silverweave\Container\Exception\ServiceNotFoundException;

final class ServiceRegistry
{
    /**
     * @var array<string, ServiceDefinition>
     */
    private array $definitions = [];

    public function register(ServiceDefinition $definition): self
    {
        $id = $definition->id();

        if ($this->has($id)) {
            throw new InvalidServiceDefinitionException(
                sprintf('Service "%s" is already registered.', $id)
            );
        }

        $this->definitions[$this->key($id)] = $definition;

        return $this;
    }

    public function has(string $id): bool
    {
        return array_key_exists($this->key($id), $this->definitions);
    }

    public function get(string $id): ServiceDefinition
    {
        return $this->definitions[$this->key($id)]
            ?? throw new ServiceNotFoundException(
                sprintf('Service "%s" is not registered.', $id)
            );
    }

    /**
     * @return list<ServiceDefinition>
     */
    public function all(): array
    {
        return array_values($this->definitions);
    }

    private function key(string $id): string
    {
        return ':' . $id;
    }
}
