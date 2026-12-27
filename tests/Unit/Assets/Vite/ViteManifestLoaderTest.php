<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Assets\Vite;

use Everfrost\Silverweave\Assets\Exception\AssetNotFoundException;
use Everfrost\Silverweave\Assets\Exception\InvalidManifestException;
use Everfrost\Silverweave\Assets\Exception\ManifestLoadingException;
use Everfrost\Silverweave\Assets\Vite\ViteManifest;
use Everfrost\Silverweave\Assets\Vite\ViteManifestEntry;
use Everfrost\Silverweave\Assets\Vite\ViteManifestLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ViteManifestLoaderTest extends TestCase
{
    public function testItLoadsManifestEntries(): void
    {
        $manifest = (new ViteManifestLoader())->load(dirname(__DIR__, 3) . '/Fixtures/Assets/Vite/manifest.json');

        $entry = $manifest->get('src/main.ts');

        self::assertCount(6, $manifest->all());
        self::assertTrue($manifest->has('_shared.js'));
        self::assertSame('src/main.ts', $entry->key());
        self::assertSame('assets/main-a123.js', $entry->file());
        self::assertSame(['assets/main-b456.css'], $entry->css());
        self::assertSame(['assets/logo-c789.webp'], $entry->assets());
        self::assertSame(['_shared.js'], $entry->imports());
        self::assertSame(['src/modal.ts'], $entry->dynamicImports());
        self::assertTrue($entry->isEntry());
        self::assertFalse($entry->isDynamicEntry());
    }

    public function testItLoadsDynamicEntries(): void
    {
        $manifest = (new ViteManifestLoader())->load(dirname(__DIR__, 3) . '/Fixtures/Assets/Vite/manifest.json');

        $entry = $manifest->get('src/modal.ts');

        self::assertTrue($entry->isDynamicEntry());
        self::assertFalse($entry->isEntry());
    }

    public function testItAcceptsEmptyManifest(): void
    {
        $manifest = $this->loadManifest('{}');

        self::assertCount(0, $manifest->all());
    }

    public function testItRejectsUnknownEntries(): void
    {
        $manifest = $this->loadManifest('{}');

        self::assertFalse($manifest->has('missing.ts'));
        $this->expectException(AssetNotFoundException::class);

        $manifest->get('missing.ts');
    }

    public function testItRejectsMissingManifest(): void
    {
        $this->expectException(ManifestLoadingException::class);

        (new ViteManifestLoader())->load(
            sys_get_temp_dir()
            . '/silverweave-missing-'
            . bin2hex(random_bytes(8))
            . '.json'
        );
    }

    #[DataProvider('invalidManifests')]
    public function testItRejectsInvalidManifest(string $json): void
    {
        $this->expectException(InvalidManifestException::class);

        $this->loadManifest($json);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidManifests(): iterable
    {
        yield 'malformed JSON' => ['{'];
        yield 'invalid root' => ['[]'];
        yield 'invalid entry' => ['{"main.ts": []}'];
        yield 'invalid key' => [
            '{"": {"file": "main.js"}}',
        ];
        yield 'missing file' => [
            '{"main.ts": {}}',
        ];
        yield 'empty file' => [
            '{"main.ts": {"file": ""}}',
        ];
        yield 'invalid file type' => [
            '{"main.ts": {"file": 123}}',
        ];
        yield 'invalid CSS list' => [
            '{"main.ts": {"file": "main.js", "css": "main.css"}}',
        ];
        yield 'invalid CSS object' => [
            '{"main.ts": {"file": "main.js", "css": {}}}',
        ];
        yield 'invalid CSS value' => [
            '{"main.ts": {"file": "main.js", "css": [123]}}',
        ];
        yield 'null assets' => [
            '{"main.ts": {"file": "main.js", "assets": null}}',
        ];
        yield 'invalid entry flag' => [
            '{"main.ts": {"file": "main.js", "isEntry": "true"}}',
        ];
        yield 'invalid dynamic entry flag' => [
            '{"main.ts": {"file": "main.js", "isDynamicEntry": null}}',
        ];
        yield 'missing static dependency' => [
            '{"main.ts": {"file": "main.js", "imports": ["missing.js"]}}',
        ];
        yield 'missing dynamic dependency' => [
            '{"main.ts": {"file": "main.js", "dynamicImports": ["missing.js"]}}',
        ];
    }

    public function testItAllowsCircularImports(): void
    {
        $manifest = $this->loadManifest(
            '{
                "a.js": {
                    "file": "a.js",
                    "imports": ["b.js"]
                },
                "b.js": {
                    "file": "b.js",
                    "imports": ["a.js"]
                }
            }'
        );

        self::assertCount(2, $manifest->all());
    }

    public function testItRejectsDuplicateEntries(): void
    {
        $entry = ViteManifestEntry::fromArray('main.ts', ['file' => 'main.js']);

        $this->expectException(InvalidManifestException::class);

        new ViteManifest([$entry, $entry]);
    }

    private function loadManifest(string $json): ViteManifest
    {
        $path = tempnam(sys_get_temp_dir(), 'silverweave-vite-');

        if ($path === false) {
            throw new RuntimeException('Unable to create temporary manifest file.');
        }

        try {
            if (file_put_contents($path, $json) === false) {
                throw new RuntimeException('Unable to write temporary manifest file.');
            }

            return (new ViteManifestLoader())->load($path);
        } finally {
            unlink($path);
        }
    }
}
