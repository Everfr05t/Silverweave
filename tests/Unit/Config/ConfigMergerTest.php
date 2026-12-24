<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config;

use Everfrost\Silverweave\Config\ConfigMerger;
use PHPUnit\Framework\TestCase;

final class ConfigMergerTest extends TestCase
{
    public function testItMergesEmptySources(): void
    {
        self::assertSame([], (new ConfigMerger())->merge());
    }

    public function testItMergesDistinctKeys(): void
    {
        self::assertSame(
            [
                'name' => 'Silverweave',
                'debug' => false,
            ],
            (new ConfigMerger())->merge(
                ['name' => 'Silverweave'],
                ['debug' => false]
            )
        );
    }

    public function testItOverridesExistingValues(): void
    {
        self::assertSame(
            ['debug' => true],
            (new ConfigMerger())->merge(
                ['debug' => false],
                ['debug' => true]
            )
        );
    }

    public function testItMergesNestedAssociativeArrays(): void
    {
        self::assertSame(
            [
                'app' => [
                    'name' => 'Silverweave',
                    'debug' => true,
                ],
            ],
            (new ConfigMerger())->merge(
                [
                    'app' => [
                        'name' => 'Silverweave',
                        'debug' => false,
                    ],
                ],
                ['app' => ['debug' => true]]
            )
        );
    }

    public function testItReplacesLists(): void
    {
        self::assertSame(
            ['drivers' => ['pgsql']],
            (new ConfigMerger())->merge(
                ['drivers' => ['mysql', 'sqlite']],
                ['drivers' => ['pgsql']]
            )
        );
    }

    public function testItPreservesExplicitNull(): void
    {
        self::assertSame(
            ['name' => null],
            (new ConfigMerger())->merge(
                ['name' => 'Silverweave'],
                ['name' => null]
            )
        );
    }

    public function testItReplacesArraysWithScalars(): void
    {
        self::assertSame(
            ['database' => 'disabled'],
            (new ConfigMerger())->merge(
                ['database' => ['port' => 5432]],
                ['database' => 'disabled']
            )
        );
    }


    public function testItReplacesScalarsWithArrays(): void
    {
        self::assertSame(
            ['database' => ['port' => 5432]],
            (new ConfigMerger())->merge(
                ['database' => 'disabled'],
                ['database' => ['port' => 5432]]
            )
        );
    }

    public function testItReplacesArraysWithEmptyArrays(): void
    {
        self::assertSame(
            ['database' => []],
            (new ConfigMerger())->merge(
                ['database' => ['port' => 5432]],
                ['database' => []]
            )
        );
    }

    public function testItRespectsSourcePriority(): void
    {
        self::assertSame(
            ['name' => 'third'],
            (new ConfigMerger())->merge(
                ['name' => 'first'],
                ['name' => 'second'],
                ['name' => 'third']
            )
        );
    }

    public function testItPreservesOriginalSources(): void
    {
        $source = ['app' => ['debug' => false]];

        (new ConfigMerger())->merge($source, ['app' => ['debug' => true]]);

        self::assertSame(['app' => ['debug' => false]], $source);
    }
}
