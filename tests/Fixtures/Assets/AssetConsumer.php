<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Assets;

use Everfrost\Silverweave\Assets\AssetResolverInterface;

final readonly class AssetConsumer
{
    public function __construct(public AssetResolverInterface $assets)
    {
    }
}
