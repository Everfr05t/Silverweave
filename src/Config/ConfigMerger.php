<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

final class ConfigMerger
{
    /**
     * @param array<string, mixed> ...$sources
     *
     * @return array <string, mixed>
     */
    public function merge(array ...$sources): array
    {
        $result = [];

        foreach ($sources as $source) {

            ConfigValues::validate($source);

            foreach ($source as $key => $value) {
                $result[$key] = $this->mergeValue($result[$key] ?? null, $value);
            }
        }

        return $result;
    }

    private function mergeValue(mixed $current, mixed $incoming): mixed
    {
        if (!is_array($current) || !is_array($incoming) || array_is_list($current) || array_is_list($incoming)) {
            return $incoming;
        }

        foreach ($incoming as $key => $value) {
            $current[$key] = $this->mergeValue($current[$key] ?? null, $value);
        }

        return $current;
    }
}
