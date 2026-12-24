<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container;

use Everfrost\Silverweave\Container\Exception\CircularDependencyException;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use ReflectionClass;
use Throwable;

final class Container implements ContainerInterface
{
    private readonly ServiceRegistry $registry;

    /**
     * @var array<string, object>
     */
    private array $sharedInstances = [];

    /**
     * @var array<string, true>
     */
    private array $resolving = [];

    public function __construct(ServiceRegistry $registry = new ServiceRegistry())
    {
        $this->registry = clone $registry;
    }

    public function has(string $id): bool
    {
        return $this->registry->has($id);
    }

    public function get(string $id): object
    {
        $definition = $this->registry->get($id);
        $key = ':' . $id;

        if (isset($this->sharedInstances[$key])) {
            return $this->sharedInstances[$key];
        }

        if (isset($this->resolving[$key])) {
            throw new CircularDependencyException(
                sprintf('Circular dependency detected while resolving service "%s".', $id)
            );
        }

        $this->resolving[$key] = true;

        try {
            $instance = $this->resolve($definition);

            if ($definition->lifetime() === ServiceLifetime::Shared) {
                $this->sharedInstances[$key] = $instance;
            }

            return $instance;
        } catch (ServiceResolutionException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ServiceResolutionException(
                sprintf('Unable to resolve service "%s".', $id),
                previous: $exception
            );
        } finally {
            unset($this->resolving[$key]);
        }
    }

    private function resolve(ServiceDefinition $definition): object
    {
        $instance = $definition->instance();
        if ($instance !== null) {
            return $instance;
        }

        $factory = $definition->factory();
        if ($factory !== null) {
            $result = $factory($this);

            if (!is_object($result)) {
                throw new ServiceResolutionException(
                    sprintf('Factory for service "%s" must return an object', $definition->id())
                );
            }

            return $result;
        }

        $className = $definition->className();
        if ($className !== null) {
            return $this->instantiate($className);
        }

        throw new ServiceResolutionException(
            sprintf('Service "%s" has no valid definition', $definition->id())
        );
    }

    private function instantiate(string $className): object
    {
        if (!class_exists($className)) {
            throw new ServiceResolutionException(
                sprintf('Service class "%s" does not exist.', $className)
            );
        }

        $reflection = new ReflectionClass($className);
        if (!$reflection->isInstantiable()) {
            throw new ServiceResolutionException(
                sprintf('Service class "%s" is not instantiable.', $className)
            );
        }

        $constructor = $reflection->getConstructor();
        if ($constructor !== null && $constructor->getNumberOfRequiredParameters() > 0) {
            throw new ServiceResolutionException(
                sprintf('Service class "%s" requires constructor arguments.', $className)
            );
        }

        return $reflection->newInstance();
    }
}
