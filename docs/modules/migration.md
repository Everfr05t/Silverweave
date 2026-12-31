# Migration Module

The Migration module provides a reusable foundation for
database schema evolution and migration execution.

It builds on the Database module and remains independent
of application-specific business logic.

## Features

- Explicit migration contracts.
- Immutable migration definitions and catalogs.
- Deterministic migration ordering.
- PHP migration file discovery.
- Persistent migration history.
- Migration planning and execution.
- Driver-aware transaction management.
- Explicit non-transactional migrations.
- Optional Configuration and Container integration.
- Explicit migration exceptions.

## Requirements

- PHP 8.4 or later.
- Composer autoloading.
- PDO and the appropriate database driver.
- An existing database connection.

## Supported Database Engines

| Engine | PDO driver | Default execution mode |
|---|---|---|
| MySQL | `mysql` | Non-transactional |
| MariaDB | `mysql` | Non-transactional |
| PostgreSQL | `pgsql` | Transactional |
| SQLite | `sqlite` | Transactional |

## Migration Contract

Every migration implements `MigrationInterface`.

A migration defines a unique version and an `up()` method
receiving a PDO connection.

Example migration file:

`202612310001_CreateProjects.php`

```php
<?php

declare(strict_types=1);

use Everfrost\Silverweave\Migration\MigrationInterface;

return new class implements MigrationInterface {
    public function version(): string
    {
        return '202612310001';
    }

    public function up(PDO $connection): void
    {
        $connection->exec(
            'CREATE TABLE projects (
                id INTEGER PRIMARY KEY,
                name VARCHAR(255) NOT NULL
            )'
        );
    }
};
```

Migrations must not manage transaction boundaries directly.

## Migration Versions

Migration versions must contain between 1 and 191
ASCII digits.

Versions are compared lexicographically rather than
numerically. Leading zeros are preserved.

Applications should use fixed-width version identifiers.

The recommended convention is:

```text
YYYYMMDDNNNN
```

For example:

```text
202612310001
202612310002
202701010001
```

Applied migration versions must remain immutable.
Existing migration files should not be modified after
being executed.

## Migration Catalog

The `MigrationCatalog` class represents an immutable
collection of migration definitions.

```php
use Everfrost\Silverweave\Migration\MigrationCatalog;

$catalog = new MigrationCatalog(
    $firstMigration,
    $secondMigration
);
```

Duplicate migration versions are rejected.

| Method | Description |
|---|---|
| `has()` | Checks whether a version exists |
| `get()` | Retrieves a migration definition |
| `all()` | Returns ordered migration definitions |
| `versions()` | Returns ordered migration versions |
| `isEmpty()` | Checks whether the catalog is empty |

## Migration Loading

The `MigrationLoaderInterface` defines the migration
loading contract.

```php
use Everfrost\Silverweave\Migration\MigrationLoader;

$catalog = (new MigrationLoader())->load(
    __DIR__ . '/migrations'
);
```

The standard loader discovers PHP migration files
in a single directory without recursive traversal.

Migration filenames follow this convention:

```text
<version>_<name>.php
```

The version declared by the migration must match the
version in its filename.

Each file must return a `MigrationInterface` instance.

Anonymous classes are recommended when defining migrations
directly in files. Named migration classes should be
autoloaded separately to avoid redeclaration during
repeated loading.

## Migration Storage

The `MigrationRepositoryInterface` defines the migration
history persistence contract.

The default `PdoMigrationRepository` implementation
uses the `schema_migrations` table.

| Column | Description |
|---|---|
| `version` | Unique migration version |
| `executed_at` | Migration execution timestamp |

```php
use Everfrost\Silverweave\Migration\PdoMigrationRepository;

$repository = new PdoMigrationRepository($connection);

$repository->initialize();

$applied = $repository->appliedVersions();
```

Storage initialization is idempotent and preserves
existing migration records.

Initialization must occur outside an active transaction.

| Method | Description |
|---|---|
| `initialize()` | Initializes migration storage |
| `appliedVersions()` | Returns applied migration versions |
| `record()` | Records a successfully applied migration |

Custom repositories can be provided through
`MigrationRepositoryFactoryInterface`.

Repositories must use the same database connection as
the migration runner to preserve transactional recording.

## Migration Planning

The `MigrationPlanner` determines which migrations
remain to be executed.

```php
use Everfrost\Silverweave\Migration\MigrationPlanner;

$planner = new MigrationPlanner();

$plan = $planner->plan(
    $catalog,
    $repository->appliedVersions()
);
```

Planning does not execute migrations.

| Method | Description |
|---|---|
| `pending()` | Returns pending migration definitions |
| `versions()` | Returns pending migration versions |
| `count()` | Returns the number of pending migrations |
| `isEmpty()` | Checks whether migrations are pending |

The planner rejects:

- Invalid applied migration versions.
- Duplicate applied versions.
- Applied versions missing from the catalog.
- Unapplied migrations preceding already applied versions.

Migration history must be a contiguous prefix of the
ordered catalog.

## Migration Execution

```php
use Everfrost\Silverweave\Migration\MigrationRunner;

$runner = new MigrationRunner();

$executed = $runner->run(
    $connection,
    $catalog
);
```

The runner returns the number of newly executed migrations.

Already applied migrations are skipped.

Execution stops when a migration fails.

Previously completed migrations remain recorded.

The runner requires PDO exception mode and rejects existing
database transactions.

## Transaction Management

PostgreSQL and SQLite migrations use one transaction
per migration by default.

When transactional execution is supported, the migration
and its history record are committed together.

When execution fails, the transaction manager attempts
to roll back both operations.

MySQL and MariaDB migrations run without a surrounding
transaction by default because DDL statements may cause
implicit commits.

Failed non-transactional migrations may leave partial
database changes.

Inspect and repair the database before retrying a failed
non-transactional migration.

When rollback cannot be confirmed, inspect the chained
transaction exceptions and database state.

### Non-Transactional Migrations

A migration can explicitly opt out of transaction
management by implementing
`NonTransactionalMigrationInterface`.

```php
use Everfrost\Silverweave\Migration\NonTransactionalMigrationInterface;

return new class implements NonTransactionalMigrationInterface {
    public function version(): string
    {
        return '202612310002';
    }

    public function up(PDO $connection): void
    {
        $connection->exec('VACUUM');
    }
};
```

This example is specific to SQLite.

Applications remain responsible for selecting SQL
statements compatible with their target database engine.

## Configuration Integration

Example application configuration in `config/migration.php`:

```php
<?php

declare(strict_types=1);

return [
    'directory' => dirname(__DIR__) . '/migrations',
    'connection' => null,
];
```

| Configuration key | Type | Default |
|---|---|---|
| `migration.directory` | string | Required |
| `migration.connection` | string or null | null |

A null or omitted connection selects the default
database connection.

Absolute migration directory paths are recommended.

## Container Integration

The optional `MigrationServiceProvider` integrates
the Migration module with Configuration and Container.

```php
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Integration\Database\DatabaseServiceProvider;
use Everfrost\Silverweave\Integration\Migration\MigrationServiceProvider;

$registry = new ServiceRegistry();

$registry->register(
    ServiceDefinition::forInstance(
        ConfigInterface::class,
        $config
    )
);

(new DatabaseServiceProvider())->register($registry);
(new MigrationServiceProvider())->register($registry);

$container = new Container($registry);
```

### Registered Services

| Service identifier | Lifetime |
|---|---|
| `MigrationConfigResolver` | Shared |
| `MigrationConfig` | Shared |
| `MigrationLoaderInterface` | Shared |
| `MigrationPlanner` | Shared |
| `MigrationRepositoryFactoryInterface` | Shared |
| `MigrationRunner` | Shared |
| `ConfiguredMigrationRunner` | Shared |

Service registration is idempotent and preserves
previously registered definitions.

The provider requires the Database connection manager
and transaction manager services.

### Configured Execution

```php
use Everfrost\Silverweave\Integration\Migration\ConfiguredMigrationRunner;

$runner = $container->get(ConfiguredMigrationRunner::class);

if (!$runner instanceof ConfiguredMigrationRunner) {
    throw new RuntimeException('Invalid migration runner.');
}

$executed = $runner->run();
```

Migration loading and PDO connection establishment are
deferred until execution.

Migrations are never executed automatically during
service registration or resolution.

Applications should execute migrations through explicit
deployment procedures or command-line entry points.

## Exceptions

Migration exceptions are located in the
`Everfrost\Silverweave\Migration\Exception` namespace.

| Exception | Description |
|---|---|
| `MigrationException` | Base migration exception |
| `InvalidMigrationException` | Invalid migration definition |
| `DuplicateMigrationVersionException` | Duplicate migration version |
| `MigrationNotFoundException` | Unknown migration version |
| `MigrationLoadingException` | Migration loading failure |
| `MigrationStorageException` | Migration persistence failure |
| `MigrationHistoryException` | Inconsistent migration history |
| `MigrationExecutionException` | Migration execution failure |
| `InvalidMigrationConfigException` | Invalid migration configuration |

Configuration or service construction failures may
be wrapped in `ServiceResolutionException`.

## Security Considerations

Migration files are executable PHP code.

Only trusted application migration directories and files
must be loaded.

Migration execution must be restricted to authorized
deployment or administration procedures.

Applications must serialize migration executions to
prevent concurrent migration attempts.

Back up important databases before applying migrations.

## Current Limitations

The Migration module does not currently provide:

- Down migrations.
- Automatic rollback of non-transactional DDL.
- Concurrent execution locking.
- Migration content checksums.
- Automatic schema comparison.
- Schema generation.
- Migration squashing or baselining.
- Multiple migration histories within one database.
- A built-in command-line interface.
- Automatic recovery from partially applied migrations.

## Testing

Run the complete quality checks:

```shell
composer check
```

Run the Migration integration tests:

```shell
vendor/bin/phpunit tests/Integration/Migration
```

SQLite integration tests require `pdo_sqlite`.

Optional server migration tests use the following
environment variable prefixes:

- `SILVERWEAVE_TEST_MIGRATION_MYSQL`
- `SILVERWEAVE_TEST_MIGRATION_MARIADB`
- `SILVERWEAVE_TEST_MIGRATION_PGSQL`

Each prefix supports the `_DSN`, `_USER` and `_PASSWORD`
suffixes.

Use dedicated test servers and credentials.

MySQL and MariaDB tests require permission to create
and drop temporary test databases.

PostgreSQL tests require permission to create and drop
temporary test schemas.

The tests create isolated, randomly named namespaces
and attempt to remove them after execution.

Server tests are skipped when the corresponding DSN
is not configured.