# Configuration Module

The Configuration module provides immutable application
configuration, typed environment variable access, configuration
loading, and runtime environment resolution.

It is independent of application-specific business logic and
does not require external runtime dependencies.

## Features

- Immutable configuration snapshots.
- Nested configuration access using dot notation.
- Strictly typed configuration getters.
- Environment variable access and conversion.
- PHP configuration file loading.
- Configuration directory loading.
- Recursive configuration merging.
- Configuration source composition.
- Runtime environment resolution.
- Explicit configuration exceptions.

## Requirements

- PHP 8.4 or later.
- Composer autoloading.

## Configuration

The `Config` class implements `ConfigInterface` and represents
an immutable configuration snapshot.

```php
use Everfrost\Silverweave\Config\Config;

$config = new Config([
    'app' => [
        'name' => 'Silverweave',
        'debug' => false,
    ],
    'database' => [
        'port' => 5432,
    ],
]);

$name = $config->getString('app.name');
$debug = $config->getBool('app.debug');
$port = $config->getInt('database.port');
```

### Configuration API

| Method | Description |
|---|---|
| `has()` | Checks whether a configuration key exists |
| `get()` | Retrieves a configuration value |
| `getString()` | Retrieves a string |
| `getInt()` | Retrieves an integer |
| `getFloat()` | Retrieves a float |
| `getBool()` | Retrieves a boolean |
| `getArray()` | Retrieves an array |
| `all()` | Returns the complete configuration |

### Dot notation

Nested configuration values can be accessed using
dot-separated key segments.

```php
$config->getString('app.name');
$config->getArray('database');
```

Empty segments and segments containing leading or trailing
whitespace are not supported.

Stored string keys cannot contain dots.

Root configuration keys must be strings. Nested arrays
may contain integer keys.

### Typed access

Typed configuration getters do not perform implicit
type conversion.

For example, the string `'5432'` is not accepted
by `getInt()`.

A default value may be supplied for missing keys.

```php
$timeout = $config->getInt('database.timeout', 30);
```

Explicit null values are preserved and are distinct
from missing configuration keys.

An existing null value cannot be retrieved using
a non-null typed getter.

## Immutability

Configuration values may contain:

- Strings.
- Integers.
- Floating-point numbers.
- Booleans.
- Null values.
- Nested arrays containing supported values.

Objects, resources, and PHP references are not supported
as stored configuration values.

Configuration snapshots cannot be modified after construction.

Arrays returned by `all()` and `getArray()` do not expose
mutable references to stored configuration values.

## Environment Variables

The `Environment` class implements `EnvironmentInterface`
and provides a snapshot of environment variables.

```php
use Everfrost\Silverweave\Config\Environment\Environment;

$environment = Environment::fromGlobals();

$port = $environment->getInt('DB_PORT', 5432);
$debug = $environment->getBool('APP_DEBUG', false);
```

`fromGlobals()` reads process environment variables and
`$_ENV`, with `$_ENV` taking precedence.

Environment snapshots do not automatically reflect subsequent
changes to the process environment.

### Explicit environment sources

Environment variables can also be supplied directly.

```php
$environment = Environment::fromArray([
    'APP_ENV' => 'production',
    'DB_PORT' => '5432',
]);
```

Non-string keys and values are ignored by `fromArray()`.

### Environment API

| Method | Description |
|---|---|
| `has()` | Checks whether a variable exists |
| `get()` | Retrieves a raw string or a default value |
| `getString()` | Retrieves a string |
| `getInt()` | Converts a variable to an integer |
| `getFloat()` | Converts a variable to a float |
| `getBool()` | Converts a variable to a boolean |

Boolean conversion supports the following case-insensitive
values:

| True | False |
|---|---|
| `true` | `false` |
| `1` | `0` |
| `yes` | `no` |
| `on` | `off` |

Invalid values produce explicit exceptions.

Environment variables are not automatically inserted into
application configuration.

## Configuration Loaders

Configuration loaders implement `ConfigLoaderInterface`.

### PHP files

The `PhpConfigLoader` loads readable PHP files returning
arrays with string root keys.

```php
use Everfrost\Silverweave\Config\Loader\PhpConfigLoader;

$values = (new PhpConfigLoader())->load(
    __DIR__ . '/config.php'
);
```

### Configuration directories

The `ConfigDirectoryLoader` loads PHP files from a directory.

Each filename becomes a configuration section.

```text
config/
├── app.php
└── database.php
```

```php
use Everfrost\Silverweave\Config\Loader\ConfigDirectoryLoader;

$values = (new ConfigDirectoryLoader())->load(
    __DIR__ . '/config'
);
```

For example, values returned by `database.php` become
available under the `database` configuration section.

Directory loading is not recursive.

Non-PHP files are ignored.

Configuration section names must start with an ASCII letter
or underscore and may contain letters, digits, underscores,
and hyphens.

## Configuration Merging

The `ConfigMerger` combines multiple configuration sources.

```php
use Everfrost\Silverweave\Config\ConfigMerger;

$values = (new ConfigMerger())->merge(
    [
        'app' => [
            'name' => 'Silverweave',
            'debug' => false,
        ],
    ],
    [
        'app' => [
            'debug' => true,
        ],
    ]
);
```

### Merge rules

- Later sources take precedence.
- Two non-list arrays are merged recursively.
- Lists are replaced rather than concatenated.
- Empty arrays replace existing values.
- Scalars replace existing arrays.
- Arrays replace existing scalars.
- Explicit null values replace previous values.

Original configuration sources remain unchanged.

## Configuration Builder

The `ConfigBuilder` assembles configuration from multiple
sources and produces immutable configuration snapshots.

```php
use Everfrost\Silverweave\Config\ConfigBuilder;

$config = (new ConfigBuilder())
    ->loadDirectory(__DIR__ . '/config')
    ->add([
        'app' => [
            'debug' => false,
        ],
    ])
    ->build();
```

### Builder API

| Method | Description |
|---|---|
| `add()` | Registers an array source |
| `addConfig()` | Registers an existing configuration |
| `load()` | Uses a custom configuration loader |
| `loadFile()` | Loads a PHP configuration file |
| `loadDirectory()` | Loads a configuration directory |
| `build()` | Returns an immutable configuration snapshot |

The builder is mutable, but previously built configurations
remain unchanged when new sources are registered.

## Runtime Environment

The `RuntimeEnvironment` enumeration defines supported
application execution environments.

| Environment | Value | Debug |
|---|---|---|
| Development | `development` | Yes |
| Testing | `testing` | Yes |
| Production | `production` | No |

The runtime environment is explicitly resolved from the
`APP_ENV` environment variable.

```php
use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironmentResolver;

$environment = Environment::fromGlobals();

$runtime = (new RuntimeEnvironmentResolver())
    ->resolve($environment);
```

The following methods are available:

- `isDevelopment()`
- `isTesting()`
- `isProduction()`
- `isDebug()`

Missing, empty, or unsupported runtime environment values
are rejected.

## Application Bootstrap Example

```php
use Everfrost\Silverweave\Config\ConfigBuilder;
use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironmentResolver;

$environment = Environment::fromGlobals();

$runtime = (new RuntimeEnvironmentResolver())
    ->resolve($environment);

$config = (new ConfigBuilder())
    ->loadDirectory(__DIR__ . '/config')
    ->add([
        'app' => [
            'environment' => $runtime->value,
            'debug' => $runtime->isDebug(),
        ],
        'database' => [
            'port' => $environment->getInt('DB_PORT', 5432),
        ],
    ])
    ->build();
```

Applications remain responsible for selecting configuration
sources and defining their priority.

## Exceptions

Configuration exceptions are located in the
`Everfrost\Silverweave\Config\Exception` namespace.

| Exception | Description |
|---|---|
| `ConfigKeyNotFoundException` | Missing required configuration key |
| `InvalidConfigKeyException` | Invalid configuration key |
| `InvalidConfigTypeException` | Unexpected configuration type |
| `InvalidConfigValueException` | Unsupported configuration value |
| `ConfigLoadingException` | Configuration loading failure |
| `EnvironmentVariableNotFoundException` | Missing required environment variable |
| `InvalidEnvironmentValueException` | Invalid environment variable value |
| `InvalidRuntimeEnvironmentException` | Unsupported runtime environment |

## Security Considerations

PHP configuration files execute PHP code when loaded.

Only trusted configuration files and directories should
be loaded.

Sensitive configuration values must not be committed to
version control or exposed through application responses
and logs.

The module does not automatically encrypt sensitive values
or manage application secrets.

## Current Limitations

The Configuration module does not currently provide:

- Automatic `.env` file parsing.
- JSON, YAML, or INI configuration loaders.
- Configuration caching.
- Configuration schema validation.
- Automatic environment variable interpolation.
- Dynamic configuration reloading.
- Remote configuration providers.
- Secret management.

Additional loaders can be implemented through
`ConfigLoaderInterface`.

## Testing

The module is covered by unit and integration tests.

Run the complete quality checks:

```shell
composer check
```

Run the configuration integration tests:

```shell
vendor/bin/phpunit --filter ConfigIntegrationTest
```