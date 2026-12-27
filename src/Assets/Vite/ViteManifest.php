<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets\Vite;

use Everfrost\Silverweave\Assets\Exception\AssetNotFoundException;
use Everfrost\Silverweave\Assets\Exception\InvalidManifestException;

final readonly class ViteManifest
{
    /**
     * @var array<string, ViteManifestEntry>
     */
    private array $entries;

    /**
     * @param list<ViteManifestEntry> $entries
     */
    public function __construct(array $entries)
    {
        $map = [];

        foreach ($entries as $entry) {
            $key = ':' . $entry->key();

            if (isset($map[$key])) {
                throw new InvalidManifestException(sprintf('Duplicate manifest entry "%s".', $entry->key()));
            }

            $map[$key] = $entry;
        }

        $this->entries = $map;

        $this->validateReferences();
    }

    public function has(string $key): bool
    {
        return isset($this->entries[':' . $key]);
    }

    public function get(string $key): ViteManifestEntry
    {
        return $this->entries[':' . $key]
            ?? throw new AssetNotFoundException(sprintf('Manifest entry "%s" was not found.', $key));
    }

    /**
     * @return list<ViteManifestEntry>
     */
    public function all(): array
    {
        return array_values($this->entries);
    }

    private function validateReferences(): void
    {
        foreach ($this->entries as $entry) {
            $dependencies = array_merge($entry->imports(), $entry->dynamicImports());

            foreach ($dependencies as $dependency) {
                if (!$this->has($dependency)) {
                    throw new InvalidManifestException(sprintf('Manifest entry "%s" references missing entry "%s".', $entry->key(), $dependency));
                }
            }
        }
    }
}
