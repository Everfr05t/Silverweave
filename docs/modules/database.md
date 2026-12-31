# Database Module

The Database module provides a reusable foundation for
PDO-based database access, connection management and
transaction execution.

It remains independent of application-specific business logic.

## Features

- Immutable database configuration.
- PDO driver identification and validation.
- PDO connection factory.
- Lazy named database connections.
- Shared connection instances.
- Transaction management.
- Explicit database exceptions.
- Optional Configuration and Container integration.
- Password file support.

## Supported Database Engines

| Engine | PDO driver | PHP extension |
|---|---|---|
| MySQL | `mysql` | `pdo_mysql` |
| MariaDB | `mysql` | `pdo_mysql` |
| PostgreSQL | `pgsql` | `pdo_pgsql` |
| SQLite | `sqlite` | `pdo_sqlite` |

PDO and the appropriate driver extension are required when
using the Database module.

Applications that do not use Database are not required
to install these extensions.

## Database Configuration

The `DatabaseConfig` class represents an immutable database
connection configuration.

```php
use Everfrost\Silverweave\Database\DatabaseConfig;

$config = new DatabaseConfig(
    'pgsql:host=localhost;port=5432;dbname=application',
    $username,
    $password
);
```

### Supported DSN examples

```text
mysql:host=localhost;port=3306;dbname=application;charset=utf8mb4
pgsql:host=localhost;port=5432;dbname=application
sqlite::memory:
sqlite:/var/data/application.sqlite
```

The database driver is derived from the DSN.

### Configuration API

| Method | Description |
|---|---|
| `driver()` | Returns the database driver |
| `dsn()` | Returns the connection DSN |
| `username()` | Returns the optional username |
| `password()` | Returns the optional password |

Sensitive connection properties are masked in
`DatabaseConfig` debug output.

Configuration objects do not establish database connections.

## Connection Factory

The `ConnectionFactoryInterface` defines the contract for
creating PDO connections.

```php
use Everfrost\Silverweave\Database\ConnectionFactory;

$factory = new ConnectionFactory();

$connection = $factory->create($config);
```

The default factory configures:

- Exception-based PDO error handling.
- Associative fetch mode.
- Non-persistent connections.
- Disabled emulated prepares for MySQL and PostgreSQL.
- Enabled SQLite foreign key enforcement.

The factory verifies driver availability before
attempting to establish a connection.

## Connection Manager

The `ConnectionManagerInterface` defines access to
named database connections.

```php
use Everfrost\Silverweave\Database\ConnectionManager;

$manager = new ConnectionManager([
    'default' => $config,
    'local' => new DatabaseConfig('sqlite::memory:'),
]);

$connection = $manager->get();

$local = $manager->get('local');
```

Connections are created only when requested.

Each successfully resolved connection is retained
for the lifetime of the manager.

Failed connection attempts are not cached.

### Manager API

| Method | Description |
|---|---|
| `get()` | Resolves a named or default connection |
| `has()` | Checks whether a connection is configured |
| `defaultName()` | Returns the default connection name |
| `names()` | Returns configured connection names |
| `isResolved()` | Checks whether a connection instance is cached |

Connection names are case-sensitive.

A valid name starts with an ASCII letter or underscore,
followed by letters, digits, underscores or hyphens.

The default connection must be configured.

`isResolved()` does not perform a connection health check.

## Transaction Management

The `TransactionManagerInterface` defines a reusable
transaction execution contract.

```php
use Everfrost\Silverweave\Database\TransactionManager;

$transactions = new TransactionManager();

$result = $transactions->run(
    $connection,
    static function (PDO $pdo): int|false {
        return $pdo->exec(
            "UPDATE projects SET active = 1"
        );
    }
);
```

Successful operations are committed automatically.

When an operation fails, the transaction manager attempts
to roll back the transaction and propagates the original
exception if rollback succeeds.

The operation result is returned to the caller.

Operations must not manage transaction boundaries directly.

Nested transactions are not currently supported.
An already active transaction is rejected without being
committed or rolled back by the manager.

When rollback cannot be confirmed, a
`TransactionRollbackException` preserves the original
failure and the rollback failure.

Some database engines implicitly commit DDL statements.
Transaction management cannot guarantee rollback of
operations that are not transactional.

## Configuration Integration

The optional `DatabaseServiceProvider` reads connection
settings through `ConfigInterface`.

Example application configuration in `config/database.php`:

```php
<?php

declare(strict_types=1);

return [
    'default' => 'primary',

    'connections' => [
        'primary' => [
            'dsn' => 'pgsql:host=localhost;dbname=application',
            'username' => 'application',
            'password_file' => '/run/secrets/database_password',
        ],
        'local' => [
            'dsn' => 'sqlite::memory:',
        ],
    ],
];
```

| Configuration key | Type | Default |
|---|---|---|
| `database.default` | string | `default` |
| `database.connections` | array | Required |
| `dsn` | string | Required |
| `username` | string or null | null |
| `password` | string or null | null |
| `password_file` | string or null | null |

The `password` and `password_file` fields are mutually
exclusive when both are non-null.

Password files must be readable and non-empty after
removing trailing carriage return and newline characters.

Applications remain responsible for loading environment
variables and selecting configuration sources.

## Container Integration

```php
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Integration\Database\DatabaseServiceProvider;

$registry = new ServiceRegistry();

$registry->register(
    ServiceDefinition::forInstance(
        ConfigInterface::class,
        $config
    )
);

(new DatabaseServiceProvider())->register($registry);

$container = new Container($registry);
```

### Registered Services

| Service identifier | Lifetime |
|---|---|
| `DatabaseConfigResolver` | Shared |
| `ConnectionFactoryInterface` | Shared |
| `ConnectionManagerInterface` | Shared |
| `TransactionManagerInterface` | Shared |
| `PDO` | Shared |

Service registration is idempotent and preserves
previously registered definitions.

With the standard definitions, the PDO service returns
the default connection from the connection manager.

Applications should customize the connection factory
or manager when they need repositories and the manager
to share custom connections consistently.

### Repository Integration

Repositories can receive the default connection through
constructor-based dependency injection.

```php
final readonly class ProjectRepository
{
    public function __construct(
        private PDO $connection
    ) {
    }
}
```

Services that require named connections should depend
on `ConnectionManagerInterface`.

## Exceptions

Database exceptions are located in the
`Everfrost\Silverweave\Database\Exception` namespace.

| Exception | Description |
|---|---|
| `DatabaseException` | Base database exception |
| `InvalidDatabaseConfigException` | Invalid database configuration |
| `UnsupportedDatabaseDriverException` | Unsupported configured driver |
| `DatabaseDriverUnavailableException` | Missing PDO extension or driver |
| `DatabaseConnectionException` | Connection establishment failure |
| `ConnectionNotFoundException` | Unknown connection name |
| `TransactionException` | Transaction lifecycle failure |
| `TransactionRollbackException` | Rollback failure or unconfirmed rollback |

Exceptions raised during container service construction
may be wrapped in `ServiceResolutionException`.

## Security Considerations

Database credentials must not be committed to version
control or exposed in public responses.

Only trusted application configuration and password
file paths should be used.

Database configuration snapshots and chained
exceptions may contain sensitive information.

Applications should use parameterized SQL statements
for untrusted input.

## Current Limitations

The Database module does not currently provide:

- Object-relational mapping.
- Query builders.
- Automatic reconnection.
- Connection pooling.
- Nested transactions and savepoints.
- Automatic transaction retries.
- Distributed transactions.
- Schema management.

Schema evolution is handled separately by the
[Migration module](migration.md).

## Testing

Run the complete quality checks:

```shell
composer check
```

Run the database integration tests:

```shell
vendor/bin/phpunit tests/Integration/Database
```

SQLite integration tests require `pdo_sqlite`.

Optional server connection tests use the following
environment variable prefixes:

- `SILVERWEAVE_TEST_MYSQL`
- `SILVERWEAVE_TEST_MARIADB`
- `SILVERWEAVE_TEST_PGSQL`

Each prefix supports the `_DSN`, `_USER` and `_PASSWORD`
suffixes.

Server tests are skipped when the corresponding
DSN is not configured.

Use dedicated test database credentials.