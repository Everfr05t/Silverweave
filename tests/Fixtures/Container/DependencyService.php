<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

final class DependencyService implements DependencyInterface
{
    public function name(): string
    {
        return 'dependency';
    }
}
