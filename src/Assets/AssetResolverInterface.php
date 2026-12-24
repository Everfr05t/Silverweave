<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets;

interface AssetResolverInterface
{
    public function resolve(string $entry): AssetCollection;

    public function url(string $key): string;
}
