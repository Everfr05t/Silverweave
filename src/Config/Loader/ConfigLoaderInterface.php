<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Loader;

interface ConfigLoaderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function load(string $path): array;
}
