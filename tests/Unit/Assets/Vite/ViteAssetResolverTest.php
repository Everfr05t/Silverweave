<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Assets\Vite;

use Everfrost\Silverweave\Assets\AssetUrlGenerator;
use Everfrost\Silverweave\Assets\Exception\AssetNotFoundException;
use Everfrost\Silverweave\Assets\Exception\InvalidAssetPathException;
use Everfrost\Silverweave\Assets\Vite\ViteAssetResolver;
use Everfrost\Silverweave\Assets\Vite\ViteManifest;
use Everfrost\Silverweave\Assets\Vite\ViteManifestEntry;
use Everfrost\Silverweave\Assets\Vite\ViteManifestLoader;
use PHPUnit\Framework\TestCase;

final class ViteAssetResolverTest extends TestCase
{
    public function testItResolvesJavaScriptEntry(): void
    {
        $collection = $this->createResolver()->resolve('src/main.ts');

        self::assertSame(['/build/assets/main-a123.js'], $collection->scripts());
        self::assertSame(
            [
                '/build/assets/main-b456.css',
                '/build/assets/shared-e456.css',
            ],
            $collection->stylesheets()
        );
        self::assertSame(
            [
                '/build/assets/nested-f789.js',
                '/build/assets/shared-d123.js',
            ],
            $collection->modulePreloads()
        );
        self::assertSame(['/build/assets/logo-c789.webp'], $collection->assets());
    }


    public function testItResolvesStylesheetEntry(): void
    {
        $collection = $this->createResolver()->resolve('src/theme.scss');

        self::assertSame([], $collection->scripts());
        self::assertSame(['/build/assets/theme-i789.css'], $collection->stylesheets());
        self::assertSame([], $collection->modulePreloads());
        self::assertSame([], $collection->assets());
    }


    public function testItResolvesStandaloneAsset(): void
    {
        $collection = $this->createResolver()->resolve('src/images/logo.webp');

        self::assertSame([], $collection->scripts());
        self::assertSame([], $collection->stylesheets());
        self::assertSame([], $collection->modulePreloads());
        self::assertSame(['/build/assets/logo-c789.webp'], $collection->assets());
    }


    public function testItResolvesDynamicEntryExplicitly(): void
    {
        $collection = $this->createResolver()->resolve('src/modal.ts');

        self::assertSame(['/build/assets/modal-g123.js'], $collection->scripts());
        self::assertSame(['/build/assets/modal-h456.css'], $collection->stylesheets());
        self::assertSame([], $collection->modulePreloads());
    }

    public function testItDoesNotPreloadDynamicImports(): void
    {
        $collection = $this->createResolver()->resolve('src/main.ts');

        self::assertNotContains('/build/assets/modal-g123.js', $collection->modulePreloads());
        self::assertNotContains('/build/assets/modal-h456.css', $collection->stylesheets());
    }


    public function testItGeneratesResourceUrl(): void
    {
        $resolver = $this->createResolver();

        self::assertSame('/build/assets/logo-c789.webp', $resolver->url('src/images/logo.webp'));
    }


    public function testItRejectsUnknownEntry(): void
    {
        $resolver = $this->createResolver();

        $this->expectException(AssetNotFoundException::class);

        $resolver->resolve('missing.ts');
    }


    public function testItRejectsUnknownResourceUrl(): void
    {
        $resolver = $this->createResolver();

        $this->expectException(AssetNotFoundException::class);

        $resolver->url('missing.webp');
    }

    public function testItHandlesCircularImports(): void
    {
        $manifest = new ViteManifest([
            ViteManifestEntry::fromArray('a.js', [
                'file' => 'a.js',
                'imports' => ['b.js'],
            ]),
            ViteManifestEntry::fromArray('b.js', [
                'file' => 'b.js',
                'imports' => ['a.js'],
            ]),
        ]);

        $resolver = new ViteAssetResolver($manifest, new AssetUrlGenerator('/build'));

        $collection = $resolver->resolve('a.js');

        self::assertSame(['/build/a.js'], $collection->scripts());
        self::assertSame(['/build/b.js'], $collection->modulePreloads());
    }

    public function testItDeduplicatesSharedDependencies(): void
    {
        $manifest = new ViteManifest([
            ViteManifestEntry::fromArray('main.js', [
                'file' => 'main.js',
                'css' => ['shared.css'],
                'imports' => ['a.js', 'b.js'],
            ]),
            ViteManifestEntry::fromArray('a.js', [
                'file' => 'a.js',
                'imports' => ['shared.js'],
                'assets' => ['logo.webp'],
            ]),
            ViteManifestEntry::fromArray('b.js', [
                'file' => 'b.js',
                'imports' => ['shared.js'],
                'assets' => ['logo.webp'],
            ]),
            ViteManifestEntry::fromArray('shared.js', [
                'file' => 'shared.js',
                'css' => ['shared.css'],
            ]),
        ]);

        $resolver = new ViteAssetResolver($manifest, new AssetUrlGenerator('/build'));

        $collection = $resolver->resolve('main.js');

        self::assertSame(
            [
                '/build/shared.js',
                '/build/a.js',
                '/build/b.js',
            ],
            $collection->modulePreloads()
        );
        self::assertSame(['/build/shared.css'], $collection->stylesheets());
        self::assertSame(['/build/logo.webp'], $collection->assets());
    }

    public function testItRejectsInvalidCompiledPaths(): void
    {
        $manifest = new ViteManifest([
            ViteManifestEntry::fromArray('main.ts', [
                'file' => '../main.js',
            ]),
        ]);

        $resolver = new ViteAssetResolver($manifest, new AssetUrlGenerator('/build'));

        $this->expectException(InvalidAssetPathException::class);

        $resolver->resolve('main.ts');
    }

    private function createResolver(): ViteAssetResolver
    {
        $manifest = (new ViteManifestLoader())->load(dirname(__DIR__, 3) . '/Fixtures/Assets/Vite/manifest.json');

        return new ViteAssetResolver($manifest, new AssetUrlGenerator('/build'));
    }
}
