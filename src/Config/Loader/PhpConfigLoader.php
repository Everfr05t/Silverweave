<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Loader;

use Everfrost\Silverweave\Config\Exception\ConfigLoadingException;
use Throwable;

final class PhpConfigLoader implements ConfigLoaderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ConfigLoadingException(sprintf('Configuration file "%s" is not readable.', $path));
        }

        if (pathinfo($path, PATHINFO_EXTENSION) !== 'php') {
            throw new ConfigLoadingException(sprintf('Configuration file "%s" must be a PHP file.', $path));
        }

        try {
            $values = (static function (string $file): mixed {
                return require $file;
            })($path);
        } catch (Throwable $exception) {
            throw new ConfigLoadingException(sprintf('Unable to load configuration file "%s".', $path), previous: $exception);
        }

        if (!is_array($values)) {
            throw new ConfigLoadingException(sprintf('Configuration file "%s" must return an array.', $path));
        }

        $configuration = [];

        foreach ($values as $key => $value) {
            if (!is_string($key)) {
                throw new ConfigLoadingException(sprintf('Configuration file "%s" must contain string keys.', $path));
            }

            $configuration[$key] = $value;
        }

        return $configuration;
    }
}
