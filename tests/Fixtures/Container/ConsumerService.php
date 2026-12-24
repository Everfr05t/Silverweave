<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

use stdClass;

final readonly class ConsumerService
{
    public function __construct(
        public DependencyInterface $dependency,
        public string $label = 'default',
        public ?stdClass $context = null
    ) {
    }
}
