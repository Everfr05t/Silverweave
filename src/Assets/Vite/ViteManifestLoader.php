<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Assets\Vite;

use Everfrost\Silverweave\Assets\Exception\InvalidManifestException;
use Everfrost\Silverweave\Assets\Exception\ManifestLoadingException;
use JsonException;
use stdClass;

final class ViteManifestLoader
{
    public function load(string $path): ViteManifest
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ManifestLoadingException(sprintf('Manifest file "%s" is not readable.', $path));
        }

        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new ManifestLoadingException(sprintf('Unable to read manifest file "%s".', $path));
        }

        try {
            $decoded = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidManifestException(
                sprintf('Manifest file "%s" contains invalid JSON.', $path),
                previous: $exception
            );
        }

        if (!$decoded instanceof stdClass) {
            throw new InvalidManifestException('The manifest root must be a JSON object.');
        }

        $entries = [];

        foreach (get_object_vars($decoded) as $key => $data) {
            if (!$data instanceof stdClass) {
                throw new InvalidManifestException(sprintf('Manifest entry "%s" must be a JSON object.', $key));
            }

            $entries[$key] = ViteManifestEntry::fromArray((string) $key, get_object_vars($data));
        }

        return new ViteManifest(array_values($entries));
    }
}
