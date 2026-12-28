<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets\Vite;

use Everfrost\Silverweave\Assets\AssetCollection;
use Everfrost\Silverweave\Assets\AssetResolverInterface;
use Everfrost\Silverweave\Assets\AssetUrlGenerator;

final readonly class ViteAssetResolver implements AssetResolverInterface
{
    public function __construct(private ViteManifest $manifest, private AssetUrlGenerator $urlGenerator)
    {
    }

    public function url(string $key): string
    {
        return $this->urlGenerator->generate($this->manifest->get($key)->file());
    }

    public function resolve(string $entry): AssetCollection
    {
        $root = $this->manifest->get($entry);
        $rootUrl = $this->urlGenerator->generate($root->file());

        $scripts = [];
        $stylesheets = [];
        $modulePreloads = [];
        $assets = [];

        $entries = [$root, ...$this->importedEntries($root)];

        foreach ($entries as $index => $current) {
            $url = $this->urlGenerator->generate($current->file());
            $extension = strtolower(pathinfo($current->file(), PATHINFO_EXTENSION));

            switch ($extension) {
                case 'js':
                case 'mjs':
                    if ($index === 0) {
                        $scripts[] = $url;
                    } elseif ($url !== $rootUrl) {
                        $modulePreloads[] = $url;
                    }
                    break;
                case 'css':
                    $stylesheets[] = $url;
                    break;
                default:
                    $assets[] = $url;
                    break;
            }

            foreach ($current->css() as $css) {
                $stylesheets[] = $this->urlGenerator->generate($css);
            }
            foreach ($current->assets() as $asset) {
                $assets[] = $this->urlGenerator->generate($asset);
            }
        }

        return new AssetCollection(
            scripts: $scripts,
            stylesheets: $stylesheets,
            modulePreloads: $modulePreloads,
            assets: $assets
        );
    }

    /**
     * @return list<ViteManifestEntry>
     */
    private function importedEntries(ViteManifestEntry $entry): array
    {
        $visited = [':' . $entry->key() => true];
        $ordered = [];

        $this->collectImports($entry, $visited, $ordered);

        return array_values($ordered);
    }

    /**
     * @param array<string, true> $visited
     * @param array<string, ViteManifestEntry> $ordered
     */
    private function collectImports(ViteManifestEntry $entry, array &$visited, array &$ordered): void
    {
        foreach ($entry->imports() as $import) {
            $key = ':' . $import;
            if (isset($visited[$key])) {
                continue;
            }
            $visited[$key] = true;

            $dependency = $this->manifest->get($import);
            $this->collectImports($dependency, $visited, $ordered);

            $ordered[$key] = $dependency;
        }
    }
}
