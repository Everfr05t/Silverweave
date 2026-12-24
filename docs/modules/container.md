# Container Module

The Container module provides dependency registration,
service resolution, and constructor-based dependency
injection for Silverweave applications.

It implements the PSR-11 container contract and remains
independent of application-specific business logic.

## Features

- Explicit service registration.
- Immutable service definitions.
- Class-based service construction.
- Factory-based service construction.
- Existing instance registration.
- Shared and transient service lifetimes.
- Lazy service resolution.
- Constructor autowiring.
- Interface-based dependency injection.
- Circular dependency detection.
- Explicit resolution exceptions.

## Requirements

- PHP 8.4 or later.
- Composer autoloading.
- `psr/container` version 2.x.

## Container

The `Container` class implements the Silverweave
`ContainerInterface`, which extends the PSR-11
container interface.

The Container exposes two primary methods.

| Method | Description |
|---|---|
| `has()` | Checks whether a service is registered |
| `get()` | Resolves a registered service |

The `has()` method does not construct services and
does not guarantee successful resolution.

Services must be explicitly registered before they
can be resolved.

Only object services are supported.

## Service Definitions

The `ServiceDefinition` class represents an immutable
service definition.

Three registration mechanisms are supported.

### Class Services

```php
use Everfrost\Silverweave\Container\ServiceDefinition;

$definition = ServiceDefinition::forClass(
    'service',
    Service::class
);
```

Class services are constructed when requested.

The target class must exist and be instantiable.

### Factory Services

```php
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\ServiceDefinition;

$definition = ServiceDefinition::forFactory(
    'service',
    static fn (ContainerInterface $container): object =>
        new stdClass()
);
```

Factories receive the current container when executed
and must return an object.

Factories are not executed during service registration.

### Instance Services

```php
use Everfrost\Silverweave\Container\ServiceDefinition;

$instance = new stdClass();

$definition = ServiceDefinition::forInstance(
    'service',
    $instance
);
```

Instance services preserve the original object identity
and always use the shared lifetime.

### Definition API

| Method | Description |
|---|---|
| `forClass()` | Creates a class definition |
| `forFactory()` | Creates a factory definition |
| `forInstance()` | Creates an instance definition |
| `id()` | Returns the service identifier |
| `lifetime()` | Returns the service lifetime |
| `className()` | Returns the target class, if defined |
| `factory()` | Returns the factory, if defined |
| `instance()` | Returns the existing instance, if defined |

## Service Registry

The `ServiceRegistry` stores service definitions.

```php
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;

$registry = (new ServiceRegistry())->register(
    ServiceDefinition::forClass(
        'service',
        stdClass::class
    )
);

$container = new Container($registry);

$service = $container->get('service');
```

### Registry API

| Method | Description |
|---|---|
| `register()` | Registers a service definition |
| `has()` | Checks whether a definition exists |
| `get()` | Retrieves a service definition |
| `all()` | Returns registered definitions |

Duplicate identifiers and empty service identifiers
are rejected.

The container takes a copy of the registry during
construction.

Subsequent registry modifications do not alter
the definitions of existing containers.

## Service Lifetimes

The `ServiceLifetime` enumeration defines supported
service lifetimes.

### Shared

Shared services are constructed once per container
after successful resolution.

This is the default service lifetime.

```php
use Everfrost\Silverweave\Container\ServiceLifetime;

$definition = ServiceDefinition::forClass(
    'service',
    stdClass::class,
    ServiceLifetime::Shared
);
```

Subsequent resolutions return the cached instance.

Independently constructed containers maintain
separate instance caches.

Explicitly registered objects retain their original
identity, even when registered in multiple containers.

### Transient

Transient services are resolved on every request.

```php
$definition = ServiceDefinition::forClass(
    'service',
    stdClass::class,
    ServiceLifetime::Transient
);
```

Transient factories are executed on every resolution.

The container does not cache transient factory results.
Factories may nevertheless return existing objects.

Failed resolutions are never cached.

## Autowiring

The container uses PHP reflection to resolve constructor
dependencies from their declared parameter types.

```php
interface RepositoryInterface
{
}

final class Repository implements RepositoryInterface
{
}

final readonly class ApplicationService
{
    public function __construct(
        public RepositoryInterface $repository
    ) {
    }
}
```

Register the interface and the consuming service.

```php
$registry = (new ServiceRegistry())
    ->register(
        ServiceDefinition::forClass(
            RepositoryInterface::class,
            Repository::class
        )
    )
    ->register(
        ServiceDefinition::forClass(
            ApplicationService::class,
            ApplicationService::class
        )
    );

$container = new Container($registry);

$service = $container->get(
    ApplicationService::class
);
```

Constructor dependencies are resolved using their
fully qualified type names as service identifiers.

### Resolution Rules

- Registered named class and interface types are injected.
- Injected objects must be compatible with parameter types.
- Registered dependencies take precedence over defaults.
- Default values are used when automatic resolution is unavailable.
- Required scalar parameters must be supplied through factories.
- Required union and intersection types are not automatically resolved.
- Nullable parameters without defaults remain required.
- Variadic parameters receive no injected arguments.
- Parameters passed by reference are rejected.
- Unregistered classes are not automatically registered.

The internal `Autowirer` component is not part of
the public container API.

## Circular Dependencies

Circular dependencies are detected during service resolution.

For example:

```text
service.a -> service.b -> service.c -> service.a
```

Such a resolution throws `CircularDependencyException`.

The exception exposes the complete resolution path
through its `path()` method.

```php
use Everfrost\Silverweave\Container\Exception\CircularDependencyException;

try {
    $container->get('service.a');
} catch (CircularDependencyException $exception) {
    $path = $exception->path();
}
```

Failed resolutions clear their active resolution state.

Dependencies shared between independent branches of
a service graph are not considered circular.

Circular dependency detection applies within the
same container instance.

## Configuration Integration

Configuration objects can be registered as existing
services.

```php
use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;

$config = new Config([
    'app' => [
        'name' => 'Silverweave',
    ],
]);

$registry = (new ServiceRegistry())->register(
    ServiceDefinition::forInstance(
        ConfigInterface::class,
        $config
    )
);

$container = new Container($registry);
```

Any registered service requiring `ConfigInterface`
can receive this configuration through its constructor.

The Container and Configuration modules remain
independent.

## Application Integration

The Container can assemble Silverweave application
components through explicit service definitions.

```php
use Everfrost\Silverweave\Application\HttpApplication;
use Everfrost\Silverweave\Application\Kernel;
use Everfrost\Silverweave\Application\KernelInterface;
use Everfrost\Silverweave\Error\ExceptionHandler;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Middleware\MiddlewarePipeline;
use Everfrost\Silverweave\Routing\Router;

$registry = (new ServiceRegistry())
    ->register(
        ServiceDefinition::forClass(
            Router::class,
            Router::class
        )
    )
    ->register(
        ServiceDefinition::forClass(
            MiddlewarePipeline::class,
            MiddlewarePipeline::class
        )
    )
    ->register(
        ServiceDefinition::forClass(
            ExceptionHandlerInterface::class,
            ExceptionHandler::class
        )
    )
    ->register(
        ServiceDefinition::forClass(
            KernelInterface::class,
            Kernel::class
        )
    )
    ->register(
        ServiceDefinition::forClass(
            HttpApplication::class,
            HttpApplication::class
        )
    );

$container = new Container($registry);

$application = $container->get(
    HttpApplication::class
);
```

Applications remain responsible for registering routes,
middleware, and application-specific services.

## Exceptions

Container exceptions are located in the
`Everfrost\Silverweave\Container\Exception` namespace.

| Exception | Description |
|---|---|
| `ContainerException` | Base container exception |
| `ServiceNotFoundException` | Unregistered service |
| `InvalidServiceDefinitionException` | Invalid or duplicate definition |
| `ServiceResolutionException` | Service construction or resolution failure |
| `CircularDependencyException` | Circular service dependency |

Container exceptions implement the relevant PSR-11
exception contracts.

Exceptions originating from service construction
may be wrapped in `ServiceResolutionException`, with
the original throwable available through `getPrevious()`.

## Architectural Recommendations

The container should primarily be used at the
application composition root.

Application services should declare their dependencies
through constructor parameters instead of retrieving
dependencies directly from the container.

Service factories may use the container to assemble
services that require explicit construction logic.

The container should not replace application
configuration or business logic.

Service definitions and factories must originate
from trusted application code.

## Current Limitations

The Container module does not currently provide:

- Scoped service lifetimes.
- Automatic service discovery.
- Dedicated service aliases.
- Contextual bindings.
- Service tags and decorators.
- Property or method injection.
- Attribute-based dependency injection.
- Automatic scalar parameter injection.
- Compiled container definitions.

## Testing

The module is covered by unit and integration tests.

Run the complete quality checks:

```shell
composer check
```

Run the unit test suite:

```shell
vendor/bin/phpunit --testsuite Unit
```

Run the container integration tests:

```shell
vendor/bin/phpunit --filter ContainerIntegrationTest
```