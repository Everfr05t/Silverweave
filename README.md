# Silverweave

[![Latest Version](https://img.shields.io/packagist/v/everfrost/silverweave)](https://packagist.org/packages/everfrost/silverweave)
[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B-blue)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MPL--2.0-blue)](LICENSE)

Silverweave is a modular PHP framework designed to provide consistent foundation for applications within the Everfrost ecosystem.

## Objectives

- Provide reusable application components.
- Maintain clear architectural boundaries.
- Minimize external runtime dependencies.
- Support modular and extensible applications.
- Ensure reliability through automated testing and static analysis.
- Support PHP 8.4 and later.

## Requirements

- PHP 8.4+
- Composer

## Documentation

### Modules

- [HTTP](docs/modules/http.md)
- [Routing](docs/modules/routing.md)
- [Middleware](docs/modules/middleware.md)
- [Error handling](docs/modules/error.md)
- [Application](docs/modules/application.md)
- [Configuration](docs/modules/config.md)
- [Container](docs/modules/container.md)
- [Assets](docs/modules/assets.md)
- [Database](docs/modules/database.md)
- [Migration](docs/modules/migration.md)

## Development

```bash
composer install
```

## Quality Assurance

```bash
composer test
composer analyse
composer lint
composer check
```

## Project Status

Silverweave is currently under initial development.

## Installation

Install Silverweave using Composer:

```bash
composer require everfrost/silverweave:0.1.0-alpha.2
```

Silverweave is currently in alpha development.
Public APIs may change before the first stable release.

## License

Mozilla Public License 2.0 (MPL-2.0).