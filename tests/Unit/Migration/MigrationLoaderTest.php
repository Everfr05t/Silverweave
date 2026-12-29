<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Migration;

use Everfrost\Silverweave\Migration\Exception\DuplicateMigrationVersionException;
use Everfrost\Silverweave\Migration\Exception\InvalidMigrationException;
use Everfrost\Silverweave\Migration\Exception\MigrationLoadingException;
use Everfrost\Silverweave\Migration\MigrationLoader;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigrationLoaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'silverweave-migrations-'
            . bin2hex(random_bytes(8));

        if (!mkdir($this->directory)) {
            throw new RuntimeException('Unable to create temporary migration directory.');
        }
    }

    protected function tearDown(): void
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*');

        if ($files !== false) {
            foreach ($files as $file) {
                unlink($file);
            }
        }

        rmdir($this->directory);
    }

    public function testItLoadsMigrationFiles(): void
    {
        $catalog = (new MigrationLoader())->load($this->fixturePath());

        self::assertSame(
            [
                '202612290001',
                '202612290002',
            ],
            $catalog->versions()
        );
        self::assertCount(2, $catalog->all());
    }

    public function testItSupportsEmptyDirectories(): void
    {
        $catalog = (new MigrationLoader())->load($this->directory);

        self::assertTrue($catalog->isEmpty());
    }


    public function testItIgnoresNonPhpFiles(): void
    {
        $this->writeFile('README.txt', 'Migration documentation.');

        $catalog = (new MigrationLoader())->load($this->directory);

        self::assertTrue($catalog->isEmpty());
    }

    public function testItRejectsMissingDirectories(): void
    {
        $this->expectException(MigrationLoadingException::class);

        (new MigrationLoader())->load($this->directory . '/missing');
    }

    public function testItRejectsInvalidFilenames(): void
    {
        $this->writeFile('CreateProjects.php', $this->fixtureContents());

        $this->expectException(InvalidMigrationException::class);

        (new MigrationLoader())->load($this->directory);
    }

    public function testItRejectsInvalidMigrationObjects(): void
    {
        $this->writeFile('202612290001_InvalidMigration.php', '<?php return [];');

        $this->expectException(InvalidMigrationException::class);

        (new MigrationLoader())->load($this->directory);
    }

    public function testItRejectsMismatchedVersions(): void
    {
        $this->writeFile('202612300001_CreateProjects.php', $this->fixtureContents());

        $this->expectException(InvalidMigrationException::class);

        (new MigrationLoader())->load($this->directory);
    }

    public function testItRejectsDuplicateVersions(): void
    {
        $contents = $this->fixtureContents();

        $this->writeFile('202612290001_FirstMigration.php', $contents);
        $this->writeFile('202612290001_SecondMigration.php', $contents);

        $this->expectException(DuplicateMigrationVersionException::class);

        (new MigrationLoader())->load($this->directory);
    }

    public function testItWrapsMigrationLoadingFailures(): void
    {
        $this->writeFile('202612290001_FailedMigration.php', '<?php throw new \RuntimeException("Loading failed.");');

        try {
            (new MigrationLoader())->load($this->directory);

            self::fail('Expected migration loading to fail.');
        } catch (MigrationLoadingException $exception) {
            self::assertInstanceOf(RuntimeException::class, $exception->getPrevious());
        }
    }

    private function fixturePath(): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/Migration/Valid';
    }

    private function fixtureContents(): string
    {
        $contents = file_get_contents($this->fixturePath() . '/202612290001_CreateProjects.php');
        if ($contents === false) {
            throw new RuntimeException('Unable to read migration fixture.');
        }

        return $contents;
    }

    private function writeFile(string $name, string $contents): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . $name;

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('Unable to write temporary migration file.');
        }
    }
}
