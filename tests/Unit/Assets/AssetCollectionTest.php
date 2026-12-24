<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Assets;

use Everfrost\Silverweave\Assets\AssetCollection;
use Everfrost\Silverweave\Assets\Exception\InvalidAssetCollectionException;
use PHPUnit\Framework\TestCase;

final class AssetCollectionTest extends TestCase
{
    public function testItCreatesEmptyCollections(): void
    {
        $collection = new AssetCollection();

        self::assertSame([], $collection->scripts());
        self::assertSame([], $collection->stylesheets());
        self::assertSame([], $collection->modulePreloads());
        self::assertSame([], $collection->assets());
        self::assertTrue($collection->isEmpty());
    }

    public function testItStoresResourceCategories(): void
    {
        $collection = new AssetCollection(
            scripts: ['/build/main.js'],
            stylesheets: ['/build/main.css'],
            modulePreloads: ['/build/shared.js'],
            assets: ['/build/logo.webp']
        );

        self::assertSame(['/build/main.js'], $collection->scripts());
        self::assertSame(['/build/main.css'], $collection->stylesheets());
        self::assertSame(['/build/shared.js'], $collection->modulePreloads());
        self::assertSame(['/build/logo.webp'], $collection->assets());
        self::assertFalse($collection->isEmpty());
    }

    public function testItRemovesDuplicateResources(): void
    {
        $collection = new AssetCollection(
            scripts: [
                '/build/main.js',
                '/build/shared.js',
                '/build/main.js',
            ],
            stylesheets: [
                '/build/main.css',
                '/build/main.css',
            ],
            modulePreloads: [
                '/build/shared.js',
                '/build/shared.js',
            ],
            assets: [
                '/build/logo.webp',
                '/build/logo.webp',
            ]
        );

        self::assertSame(
            [
                '/build/main.js',
                '/build/shared.js',
            ],
            $collection->scripts()
        );
        self::assertSame(['/build/main.css'], $collection->stylesheets());
        self::assertSame(['/build/shared.js'], $collection->modulePreloads());
        self::assertSame(['/build/logo.webp'], $collection->assets());
    }

    public function testItPreservesResourceOrder(): void
    {
        $collection = new AssetCollection(
            stylesheets: [
                '/build/reset.css',
                '/build/layout.css',
                '/build/theme.css',
            ]
        );

        self::assertSame(
            [
                '/build/reset.css',
                '/build/layout.css',
                '/build/theme.css',
            ],
            $collection->stylesheets()
        );
    }

    public function testItIsolatesOriginalArrays(): void
    {
        $scripts = ['/build/main.js'];

        $collection = new AssetCollection(scripts: $scripts);

        $scripts[0] = '/build/modified.js';

        self::assertSame(
            ['/build/main.js'],
            $collection->scripts()
        );
    }

    public function testItIsolatesExportedArrays(): void
    {
        $collection = new AssetCollection(scripts: ['/build/main.js']);

        $scripts = $collection->scripts();
        $scripts[] = '/build/modified.js';

        self::assertSame(
            ['/build/main.js', '/build/modified.js'],
            $scripts
        );
        self::assertSame(['/build/main.js'], $collection->scripts());
    }

    public function testItIsolatesReferencedValues(): void
    {
        $url = '/build/main.js';

        $collection = new AssetCollection(scripts: [&$url]);

        $url = '/build/modified.js';

        self::assertSame(['/build/main.js'], $collection->scripts());
    }

    public function testItRejectsEmptyResources(): void
    {
        $this->expectException(InvalidAssetCollectionException::class);

        new AssetCollection(scripts: ['']);
    }

    public function testItRejectsWhitespaceResources(): void
    {
        $this->expectException(InvalidAssetCollectionException::class);

        new AssetCollection(stylesheets: [' ']);
    }
}
