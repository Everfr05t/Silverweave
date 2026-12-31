# Changelog

All notable changes to Silverweave will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0-alpha.3] - Firstweave 2026-12-31

### Added

- Generic asset resolution interface and immutable asset collections.
- Vite manifest loading and dependency validation.
- Public asset URL generation and path validation.
- JavaScript, CSS, module preload, and associated asset resolution.
- Recursive static dependency traversal and circular import handling.
- Optional asset service registration and configuration integration.
- Assets unit and integration tests.
- Assets module documentation.
- Optional standard HTTP application service registration.
- Customizable application service definitions through the Container.
- Application service provider unit and integration tests.
- Immutable database configuration and PDO driver validation.
- PDO connection factory for MySQL, MariaDB, PostgreSQL, and SQLite.
- Lazy named database connection management.
- Transaction management with automatic commit and rollback.
- Explicit database and transaction exceptions.
- Optional database service registration and configuration integration.
- Database password file support.
- Database unit and integration tests.
- Optional server connection integration tests.
- Database module documentation.
- Explicit database migration contracts.
- Immutable migration definitions and catalogs.
- PHP migration file discovery and validation.
- Persistent migration history through PDO.
- Deterministic migration planning.
- Migration history consistency validation.
- Driver-aware migration execution.
- Explicit non-transactional migrations.
- Optional migration service registration and configuration integration.
- Migration unit and integration tests.
- Optional server migration integration tests.
- Migration module documentation.

## [0.1.0-alpha.2] - Firstweave 2026-12-24

### Added

- Immutable application configuration and nested key access.
- Strictly typed configuration getters.
- Environment variable abstraction and typed conversion.
- PHP configuration file and directory loaders.
- Recursive configuration merging and source composition.
- Runtime environment resolution.
- Configuration value validation and reference isolation.
- Configuration unit and integration tests.
- Configuration module documentation.
- PSR-11 compatible dependency injection container.
- Immutable class, factory, and instance service definitions.
- Explicit service registration and lazy resolution.
- Shared and transient service lifetimes.
- Constructor autowiring and interface-based dependency injection.
- Circular dependency detection with complete resolution paths.
- Container unit and integration tests.
- Container module documentation.

### Changed

- Separated unit and integration test suites.

## [0.1.0-alpha.1] - Firstweave 2026-12-22

### Added

- Immutable HTTP request and response abstractions.
- Typed HTTP methods and status codes.
- Case-insensitive and multi-valued HTTP headers.
- JSON request body decoding and validation.
- Cookie and uploaded file management.
- Binary, file download, and streamed responses.
- Native HTTP response emission.
- Static and dynamic route matching.
- Named routes and URL generation.
- Optional route parameters and constraints.
- Nested route groups.
- Automatic HEAD and OPTIONS handling.
- Global and route-level middleware pipelines.
- Centralized exception mapping.
- JSON and HTML error renderers.
- Application kernel and HTTP application lifecycle.
- Unit and integration tests.
- Documentation for all implemented modules.

### Changed

- Renamed Everfrost Framework to Silverweave.
- Centralized HTTP method normalization and validation.
- Aligned query parameter access with request body access.

### Fixed

- Case-insensitive HTTP header replacement.
- Preservation of multi-valued headers during request modifications.
- Preservation of explicit null query parameter values.
- Validation of route names.
- Invalid incoming HTTP methods now produce HTTP 400 responses.

[Unreleased]: https://github.com/Everfr05t/Silverweave/compare/v0.1.0-alpha.3...main
[0.1.0-alpha.1]: https://github.com/Everfr05t/Silverweave/releases/tag/v0.1.0-alpha.1
[0.1.0-alpha.2]: https://github.com/Everfr05t/Silverweave/releases/tag/v0.1.0-alpha.2
[0.1.0-alpha.3]: https://github.com/Everfr05t/Silverweave/releases/tag/v0.1.0-alpha.3