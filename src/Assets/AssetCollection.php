<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets;

use Everfrost\Silverweave\Assets\Exception\InvalidAssetCollectionException;

final readonly class AssetCollection
{
    /**
     * @var list<string>
     */
    private array $scripts;

    /**
     * @var list<string>
     */
    private array $stylesheets;

    /**
     * @var list<string>
     */
    private array $modulePreloads;

    /**
     * @var list<string>
     */
    private array $assets;

    /**
     * @param list<string> $scripts
     * @param list<string> $stylesheets
     * @param list<string> $modulePreloads
     * @param list<string> $assets
     */
    public function __construct(
        array $scripts = [],
        array $stylesheets = [],
        array $modulePreloads = [],
        array $assets = []
    ) {
        $this->scripts = self::normalize($scripts);
        $this->stylesheets = self::normalize($stylesheets);
        $this->modulePreloads = self::normalize($modulePreloads);
        $this->assets = self::normalize($assets);
    }

    /**
     * @return list<string>
     */
    public function scripts(): array
    {
        return $this->scripts;
    }

    /**
     * @return list<string>
     */
    public function stylesheets(): array
    {
        return $this->stylesheets;
    }

    /**
     * @return list<string>
     */
    public function modulePreloads(): array
    {
        return $this->modulePreloads;
    }

    /**
     * @return list<string>
     */
    public function assets(): array
    {
        return $this->assets;
    }

    public function isEmpty(): bool
    {
        return $this->scripts === []
            && $this->stylesheets === []
            && $this->modulePreloads === []
            && $this->assets === [];
    }

    /**
     * @param array<array-key, mixed> $urls
     *
     * @return list<string>
     */
    public static function normalize(array $urls): array
    {
        if (!array_is_list($urls)) {
            throw new InvalidAssetCollectionException('Asset ressources must be provided as a list');
        }

        $result = [];

        foreach ($urls as $url) {
            if (!is_string($url) || $url === '' || trim($url) !== $url) {
                throw new InvalidAssetCollectionException('Asset ressources must be non-empty strings.');
            }

            if (!in_array($url, $result, true)) {
                $result[] = $url;
            }
        }

        return $result;
    }
}
