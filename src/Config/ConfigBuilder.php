<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

use Everfrost\Silverweave\Config\Loader\ConfigDirectoryLoader;
use Everfrost\Silverweave\Config\Loader\ConfigLoaderInterface;
use Everfrost\Silverweave\Config\Loader\PhpConfigLoader;

final class ConfigBuilder
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $sources = [];

    public function __construct(private readonly ConfigMerger $merger = new ConfigMerger())
    {
    }

    /**
     * @param array<string, mixed> $values
     */
    public function add(array $values): self
    {
        ConfigValues::validate($values);

        $this->sources[] = $values;

        return $this;
    }

    public function addConfig(ConfigInterface $config): self
    {
        return $this->add($config->all());
    }

    public function load(string $path, ConfigLoaderInterface $loader): self
    {
        return $this->add($loader->load($path));
    }

    public function loadFile(string $path): self
    {
        return $this->load($path, new PhpConfigLoader());
    }

    public function loadDirectory(string $path): self
    {
        return $this->load($path, new ConfigDirectoryLoader());
    }

    public function build(): Config
    {
        return new Config($this->merger->merge(...$this->sources));
    }
}
