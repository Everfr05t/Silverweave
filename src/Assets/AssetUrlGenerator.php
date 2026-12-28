<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets;

use Everfrost\Silverweave\Assets\Exception\InvalidAssetPathException;

final readonly class AssetUrlGenerator
{
    private string $baseUrl;

    public function __construct(string $baseUrl = '/')
    {
        $this->baseUrl = self::normalizeBaseUrl($baseUrl);
    }

    public function generate(string $path): string
    {
        return $this->baseUrl . '/' . self::encodePath($path);
    }

    private static function normalizeBaseUrl(string $baseUrl): string
    {
        if ($baseUrl === '' || strpbrk($baseUrl, "\\?#%") !== false || preg_match('/[\x00-\x20\x7F]/', $baseUrl) === 1) {
            throw new InvalidAssetPathException('Invalid asset base URL.');
        }

        if (str_starts_with($baseUrl, '/')) {
            return self::normalizeBasePath($baseUrl);
        }

        if (filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
            throw new InvalidAssetPathException('Asset base URL must be a root-relative path or an absolute HTTP URL.');
        }

        $parts = parse_url($baseUrl);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidAssetPathException('Invalid absolute asset base URL.');
        }

        $authority = strtolower($parts['scheme']) . '://' . $parts['host'];
        if (isset($parts['port'])) {
            $authority .= ':'. $parts['port'];
        }

        return $authority . self::normalizeBasePath($parts['path'] ?? '');
    }

    private static function normalizeBasePath(string $path): string
    {
        if ($path === '' || $path === '/') {
            return '';
        }

        if (!str_starts_with($path, '/') || str_contains($path, '//')) {
            throw new InvalidAssetPathException('Invalid asset base path.');
        }

        return '/' . self::encodePath(substr(rtrim($path, '/'), 1));
    }

    private static function encodePath(string $path): string
    {
        if ($path === '' || trim($path) !== $path || strpbrk($path, '\\?#%:') !== false || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            throw new InvalidAssetPathException(sprintf('Invalid asset path "%s".', $path));
        }

        $segments = explode('/', $path);
        $encoded = [];

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidAssetPathException(sprintf('Invalid segment in asset path "%s".', $segment));
            }

            $encoded[] = rawurlencode($segment);
        }

        return implode('/', $encoded);
    }
}
