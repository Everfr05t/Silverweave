<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

final readonly class CircularServiceB
{
    public function __construct(public CircularServiceA $dependency)
    {
    }
}
