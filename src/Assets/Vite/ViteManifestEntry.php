<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets\Vite;

use Everfrost\Silverweave\Assets\Exception\InvalidManifestException;

final readonly class ViteManifestEntry
{
    /**
     * @param list<string> $css
     * @param list<string> $assets
     * @param list<string> $imports
     * @param list<string> $dynamicImports
     */
    private function __construct(
        private string $key,
        private string $file,
        private array $css,
        private array $assets,
        private array $imports,
        private array $dynamicImports,
        private bool $isEntry,
        private bool $isDynamicEntry
    ) {
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(string $key, array $data): self
    {
        if ($key === '' || trim($key) !== $key) {
            throw new InvalidManifestException('Manifest entry keys must be non-empty strings.');
        }

        $file = $data['file'] ?? null;
        if (!is_string($file) || $file === '' || trim($file) !== $file) {
            throw new InvalidManifestException(sprintf('Manifest entry "%s" must define a valid file.', $key));
        }

        return new self(
            $key,
            $file,
            self::readList($data, 'css', $key),
            self::readList($data, 'assets', $key),
            self::readList($data, 'imports', $key),
            self::readList($data, 'dynamicImports', $key),
            self::readFlag($data, 'isEntry', $key),
            self::readFlag($data, 'isDynamicEntry', $key),
        );
    }

    public function key(): string
    {
        return $this->key;
    }

    public function file(): string
    {
        return $this->file;
    }

    /**
     * @return list<string>
     */
    public function css(): array
    {
        return $this->css;
    }

    /**
     * @return list<string>
     */
    public function assets(): array
    {
        return $this->assets;
    }

    /**
     * @return list<string>
     */
    public function imports(): array
    {
        return $this->imports;
    }

    /**
     * @return list<string>
     */
    public function dynamicImports(): array
    {
        return $this->dynamicImports;
    }

    public function isEntry(): bool
    {
        return $this->isEntry;
    }

    public function isDynamicEntry(): bool
    {
        return $this->isDynamicEntry;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<string>
     */
    private static function readList(array $data, string $field, string $key): array
    {
        if (!array_key_exists($field, $data)) {
            return [];
        }

        $values = $data[$field];
        if (!is_array($values) || !array_is_list($values)) {
            throw new InvalidManifestException(sprintf('Field "%s" of manifest entry "%s" must be a list.', $field, $key));
        }

        $result = [];

        foreach ($values as $value) {
            if (!is_string($value) || $value === '' || trim($value) !== $value) {
                throw new InvalidManifestException(sprintf('Field "%s" of manifest entry "%s" must contain non-empty strings.', $field, $key));
            }

            $result[] = $value;
        }

        return $result;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function readFlag(array $data, string $field, string $key): bool
    {
        if (!array_key_exists($field, $data)) {
            return false;
        }

        $value = $data[$field];
        if (!is_bool($value)) {
            throw new InvalidManifestException(sprintf('Field "%s" of manifest entry "%s" must be a boolean.', $field, $key));
        }

        return $value;
    }
}
