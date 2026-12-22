# Silverweave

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

## License

Mozilla Public License 2.0 (MPL-2.0).