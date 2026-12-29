<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Migration;

use Everfrost\Silverweave\Migration\Exception\DuplicateMigrationVersionException;
use Everfrost\Silverweave\Migration\Exception\InvalidMigrationException;
use Everfrost\Silverweave\Migration\Exception\MigrationNotFoundException;
use Everfrost\Silverweave\Migration\MigrationCatalog;
use Everfrost\Silverweave\Migration\MigrationInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MigrationCatalogTest extends TestCase
{
    public function testItOrdersMigrationsByVersion(): void
    {
        $first = $this->migration('202612290001');
        $second = $this->migration('202612290002');
        $third = $this->migration('202612300001');

        $catalog = new MigrationCatalog($third, $first, $second);

        self::assertSame(
            [
                '202612290001',
                '202612290002',
                '202612300001',
            ],
            $catalog->versions()
        );
        self::assertCount(3, $catalog->all());
    }

    public function testItRetrievesMigrationDefinitions(): void
    {
        $migration = $this->migration('202612290001');

        $catalog = new MigrationCatalog($migration);

        $definition = $catalog->get('202612290001');

        self::assertSame('202612290001', $definition->version());
        self::assertSame($migration, $definition->migration());
        self::assertTrue($catalog->has('202612290001'));
        self::assertFalse($catalog->has('202612300001'));
    }

    public function testItSupportsEmptyCatalog(): void
    {
        $catalog = new MigrationCatalog();

        self::assertTrue($catalog->isEmpty());
        self::assertSame([], $catalog->versions());
        self::assertCount(0, $catalog->all());
    }

    public function testItPreservesLeadingZeros(): void
    {
        $catalog = new MigrationCatalog($this->migration('1'), $this->migration('0001'));

        self::assertSame(['0001', '1'], $catalog->versions());
    }

    public function testItRejectsDuplicateVersions(): void
    {
        $this->expectException(DuplicateMigrationVersionException::class);

        new MigrationCatalog($this->migration('202612290001'), $this->migration('202612290001'));
    }

    public function testItRejectsUnknownVersions(): void
    {
        $catalog = new MigrationCatalog();

        $this->expectException(MigrationNotFoundException::class);

        $catalog->get('202612290001');
    }

    #[DataProvider('invalidVersions')]
    public function testItRejectsInvalidVersions(string $version): void
    {
        $this->expectException(InvalidMigrationException::class);

        new MigrationCatalog($this->migration($version));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidVersions(): iterable
    {
        yield 'empty version' => [''];
        yield 'alphabetic version' => ['migration'];
        yield 'mixed version' => ['20261229a001'];
        yield 'leading space' => [' 202612290001'];
        yield 'trailing space' => ['202612290001 '];
        yield 'negative version' => ['-123'];
        yield 'decimal version' => ['1.2'];
        yield 'too long' => [str_repeat('1', 192)];
    }

    private function migration(string $version): MigrationInterface
    {
        $migration = $this->createStub(MigrationInterface::class);
        $migration->method('version')->willReturn($version);

        return $migration;
    }
}
