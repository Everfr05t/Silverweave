<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container;

use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * @internal
 */
final class Autowirer
{
    public function instantiate(string $className, ContainerInterface $container): object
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
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->isPassedByReference()) {
                throw new ServiceResolutionException(
                    sprintf(
                        'Cannot autowire parameter "$%s" passed by reference in "%s".',
                        $parameter->getName(),
                        $className
                    )
                );
            }

            if ($parameter->isVariadic()) {
                continue;
            }

            $arguments[] = $this->resolveParameter($parameter, $container, $className);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    private function resolveParameter(
        ReflectionParameter $parameter,
        ContainerInterface $container,
        string $className
    ): mixed {
        $type = $parameter->getType();
        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            $dependencyId = $this->resolveTypeName($type, $parameter);

            if ($container->has($dependencyId)) {
                $dependency = $container->get($dependencyId);
                if (!$dependency instanceof $dependencyId) {
                    throw new ServiceResolutionException(
                        sprintf(
                            'Service "%s" is incompatible with parameter "$%s" of "%s".',
                            $dependencyId,
                            $parameter->getName(),
                            $className
                        )
                    );
                }

                return $dependency;
            }

            if ($parameter->isDefaultValueAvailable()) {
                return $parameter->getDefaultValue();
            }

            throw new ServiceResolutionException(
                sprintf(
                    'Dependency "%s" required by parameter "$%s" of "%s" is not registered.',
                    $dependencyId,
                    $parameter->getName(),
                    $className
                )
            );
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new ServiceResolutionException(
            sprintf('Cannot autowire parameter "$%s" of "%s".', $parameter->getName(), $className)
        );
    }

    private function resolveTypeName(ReflectionNamedType $type, ReflectionParameter $parameter): string
    {
        $name = $type->getName();
        if ($name === 'self') {
            return $parameter->getDeclaringClass()?->getName()
                ?? throw new ServiceResolutionException('Unable to resolve self parameter type.');
        }
        if ($name === 'parent') {
            $parent = $parameter->getDeclaringClass()?->getParentClass();
            if ($parent instanceof ReflectionClass) {
                return $parent->getName();
            }

            throw new ServiceResolutionException('Unable to resolve parent parameter type.');
        }

        return $name;
    }
}
