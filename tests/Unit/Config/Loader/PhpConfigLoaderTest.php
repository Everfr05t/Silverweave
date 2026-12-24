<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config\Loader;

use Everfrost\Silverweave\Config\Exception\ConfigLoadingException;
use Everfrost\Silverweave\Config\Loader\PhpConfigLoader;
use PHPUnit\Framework\TestCase;

final class PhpConfigLoaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'silverweave-config-' . bin2hex(random_bytes(8));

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

    public function testItLoadsPhpConfiguration(): void
    {
        $file = $this->createFile('app.php', '<?php return ["name" => "Silverweave", "debug" => false];');

        self::assertSame(
            [
                'name' => 'Silverweave',
                'debug' => false,
            ],
            (new PhpConfigLoader())->load($file)
        );
    }


    public function testItLoadsEmptyConfiguration(): void
    {
        $file = $this->createFile('empty.php', '<?php return [];');

        self::assertSame([], (new PhpConfigLoader())->load($file));
    }

    public function testItRejectsMissingFiles(): void
    {
        $this->expectException(ConfigLoadingException::class);

        (new PhpConfigLoader())->load($this->directory . DIRECTORY_SEPARATOR . 'missing.php');
    }

    public function testItRejectsUnsupportedExtensions(): void
    {
        $file = $this->createFile('app.json', '{}');

        $this->expectException(ConfigLoadingException::class);

        (new PhpConfigLoader())->load($file);
    }


    public function testItRejectsNonArrayValues(): void
    {
        $file = $this->createFile('invalid.php', '<?php return "invalid";');

        $this->expectException(ConfigLoadingException::class);

        (new PhpConfigLoader())->load($file);
    }


    public function testItRejectsNumericRootKeys(): void
    {
        $file = $this->createFile('invalid.php', '<?php return ["value"];');

        $this->expectException(ConfigLoadingException::class);

        (new PhpConfigLoader())->load($file);
    }


    public function testItWrapsLoadingErrors(): void
    {
        $file = $this->createFile('invalid.php', '<?php throw new \RuntimeException("Failure");');

        $this->expectException(ConfigLoadingException::class);

        (new PhpConfigLoader())->load($file);
    }


    public function testItWrapsSyntaxErrors(): void
    {
        $file = $this->createFile('invalid.php', '<?php return [;');

        $this->expectException(ConfigLoadingException::class);

        (new PhpConfigLoader())->load($file);
    }


    private function createFile(string $name, string $content): string
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . $name;

        self::assertNotFalse(file_put_contents($path, $content));

        return $path;
    }
}
