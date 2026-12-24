<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config\Loader;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\Exception\ConfigLoadingException;
use Everfrost\Silverweave\Config\Loader\ConfigDirectoryLoader;
use PHPUnit\Framework\TestCase;

final class ConfigDirectoryLoaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'silverweave-directory-' . bin2hex(random_bytes(8));

        self::assertTrue(mkdir($this->directory));
    }

    protected function tearDown(): void
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*');

        foreach ($files ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function testItLoadsConfigurationSections(): void
    {
        $this->createFile('database.php', '<?php return ["port" => 5432];');
        $this->createFile('app.php', '<?php return ["name" => "Silverweave"];');

        self::assertSame(
            [
                'app' => ['name' => 'Silverweave'],
                'database' => ['port' => 5432]
            ],
            (new ConfigDirectoryLoader())->load($this->directory)
        );
    }

    public function testItIgnoresUnsupportedFiles(): void
    {
        $this->createFile('README.md', '# Configuration');
        $this->createFile('app.json', '{}');

        self::assertSame([], (new ConfigDirectoryLoader())->load($this->directory));
    }

    public function testItLoadsEmptyDirectories(): void
    {
        self::assertSame([], (new ConfigDirectoryLoader())->load($this->directory));
    }

    public function testItRejectsMissingDirectories(): void
    {
        $this->expectException(ConfigLoadingException::class);

        (new ConfigDirectoryLoader())->load($this->directory . DIRECTORY_SEPARATOR . 'missing');
    }

    public function testItRejectsInvalidSectionNames(): void
    {
        $this->createFile('app.local.php', '<?php return [];');

        $this->expectException(ConfigLoadingException::class);

        (new ConfigDirectoryLoader())->load($this->directory);
    }


    public function testItPropagatesLoadingErrors(): void
    {
        $this->createFile('invalid.php', '<?php return false;');

        $this->expectException(ConfigLoadingException::class);

        (new ConfigDirectoryLoader())->load($this->directory);
    }


    public function testItIntegratesWithConfig(): void
    {
        $this->createFile('app.php', '<?php return ["name" => "Silverweave", "debug" => false];');

        $config = new Config((new ConfigDirectoryLoader())->load($this->directory));

        self::assertSame('Silverweave', $config->getString('app.name'));
        self::assertFalse($config->getBool('app.debug'));
    }


    private function createFile(string $name, string $content): void
    {
        self::assertNotFalse(
            file_put_contents(
                $this->directory . DIRECTORY_SEPARATOR . $name,
                $content
            )
        );
    }
}
