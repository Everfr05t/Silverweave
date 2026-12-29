<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\InvalidMigrationException;
use Everfrost\Silverweave\Migration\Exception\MigrationLoadingException;
use Throwable;

final class MigrationLoader implements MigrationLoaderInterface
{
    public function load(string $directory): MigrationCatalog
    {
        if (!is_dir($directory) || !is_readable($directory)) {
            throw new MigrationLoadingException(sprintf('Migration directory "%s" is not readable.', $directory));
        }

        $entries = @scandir($directory);
        if ($entries === false) {
            throw new MigrationLoadingException(sprintf('Unable to read migration directory "%s".', $directory));
        }

        $migrations = [];

        foreach ($entries as $entry) {
            if (pathinfo($entry, PATHINFO_EXTENSION) !== 'php') {
                continue;
            }

            $file = $directory . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($file)) {
                continue;
            }
            if (!is_file($file) || !is_readable($file)) {
                throw new MigrationLoadingException(sprintf('Migration file "%s" is not readable.', $file));
            }

            if (preg_match('/\A([0-9]{1,191})_[A-Za-z][A-Za-z0-9_-]*\.php\z/', $entry, $matches) !== 1) {
                throw new InvalidMigrationException(sprintf('Invalid migration filename "%s".', $entry));
            }

            $migrations[] = $this->loadFile($file, $matches[1]);
        }

        return new MigrationCatalog(...$migrations);
    }

    private function loadFile(string $file, string $expectedVersion): MigrationInterface
    {
        try {
            $migration = (static function (string $path): mixed {
                return require $path;
            })($file);

            if (!$migration instanceof MigrationInterface) {
                throw new InvalidMigrationException(sprintf('Migration file "%s" must return a MigrationInterface instance.', $file));
            }

            if ($migration->version() !== $expectedVersion) {
                throw new InvalidMigrationException(sprintf('Migration file "%s" must declare version "%s".', $file, $expectedVersion));
            }

            return $migration;
        } catch (InvalidMigrationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new MigrationLoadingException(sprintf('Unable to load migration file "%s".', $file), previous: $exception);
        }
    }
}
