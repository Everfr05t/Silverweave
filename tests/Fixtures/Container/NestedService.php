<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

final readonly class NestedService
{
    public function __construct(public ConsumerService $consumer)
    {
    }
}
