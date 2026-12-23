<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Loader;

use Everfrost\Silverweave\Config\Exception\ConfigLoadingException;

final readonly class ConfigDirectoryLoader implements ConfigLoaderInterface
{
    public function __construct(private ConfigLoaderInterface $loader = new PhpConfigLoader())
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function load(string $path): array
    {
        if (!is_dir($path) || !is_readable($path)) {
            throw new ConfigLoadingException(sprintf('Configuration directory "%s" is not readable.', $path));
        }

        $entries = scandir($path);
        if ($entries === false) {
            throw new ConfigLoadingException(sprintf('Unable to read configuration directory "%s".', $path));
        }

        $configuration = [];

        foreach ($entries as $entry) {
            if (pathinfo($entry, PATHINFO_EXTENSION) !== 'php') {
                continue;
            }

            $file = $path . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($file)) {
                continue;
            }

            $name = pathinfo($entry, PATHINFO_FILENAME);
            if (preg_match('/\A[A-Za-z_][A-Za-z0-9_-]*\z/', $name) !== 1) {
                throw new ConfigLoadingException(sprintf('Invalid configuration section "%s".', $name));
            }

            $configuration[$name] = $this->loader->load($file);
        }

        return $configuration;
    }
}
