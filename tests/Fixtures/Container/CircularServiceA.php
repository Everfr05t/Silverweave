<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

final readonly class CircularServiceA
{
    public function __construct(public CircularServiceB $dependency)
    {
    }
}
