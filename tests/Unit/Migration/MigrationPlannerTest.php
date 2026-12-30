<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Migration;

use Everfrost\Silverweave\Migration\Exception\MigrationHistoryException;
use Everfrost\Silverweave\Migration\MigrationCatalog;
use Everfrost\Silverweave\Migration\MigrationInterface;
use Everfrost\Silverweave\Migration\MigrationPlanner;
use PHPUnit\Framework\TestCase;

final class MigrationPlannerTest extends TestCase
{
    public function testItPlansPendingMigrationsInOrder(): void
    {
        $catalog = new MigrationCatalog(
            $this->migration('003'),
            $this->migration('001'),
            $this->migration('002')
        );

        $plan = (new MigrationPlanner())->plan($catalog, ['001']);

        self::assertSame(['002', '003'], $plan->versions());
        self::assertSame(2, $plan->count());
        self::assertFalse($plan->isEmpty());
    }

    public function testItSupportsEmptyCatalog(): void
    {
        $plan = (new MigrationPlanner())->plan(new MigrationCatalog(), []);

        self::assertTrue($plan->isEmpty());
        self::assertSame(0, $plan->count());
    }

    public function testItSkipsAppliedMigrations(): void
    {
        $catalog = new MigrationCatalog($this->migration('001'), $this->migration('002'));

        $plan = (new MigrationPlanner())->plan($catalog, ['002', '001']);

        self::assertSame([], $plan->pending());
    }

    public function testItPreservesLeadingZeros(): void
    {
        $catalog = new MigrationCatalog($this->migration('0001'), $this->migration('1'));

        $plan = (new MigrationPlanner())->plan($catalog, ['0001']);

        self::assertSame(['1'], $plan->versions());
    }

    public function testItRejectsMissingAppliedMigrations(): void
    {
        $catalog = new MigrationCatalog($this->migration('001'));

        $this->expectException(MigrationHistoryException::class);

        (new MigrationPlanner())->plan($catalog, ['002']);
    }

    public function testItRejectsDuplicateAppliedVersions(): void
    {
        $catalog = new MigrationCatalog($this->migration('001'));

        $this->expectException(MigrationHistoryException::class);

        (new MigrationPlanner())->plan($catalog, ['001', '001']);
    }

    public function testItRejectsInvalidAppliedVersions(): void
    {
        $this->expectException(MigrationHistoryException::class);

        (new MigrationPlanner())->plan(new MigrationCatalog(), ['invalid']);
    }

    public function testItRejectsOutOfOrderMigrations(): void
    {
        $catalog = new MigrationCatalog(
            $this->migration('001'),
            $this->migration('002'),
            $this->migration('003')
        );
        $this->expectException(MigrationHistoryException::class);

        (new MigrationPlanner())->plan($catalog, ['001', '003']);
    }

    private function migration(string $version): MigrationInterface
    {
        $migration = $this->createStub(MigrationInterface::class);
        $migration->method('version')->willReturn($version);

        return $migration;
    }
}
