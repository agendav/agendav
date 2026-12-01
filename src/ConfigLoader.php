<?php

namespace AgenDAV;

/**
 * Loads default.settings.php and settings.php and merges them into one
 * configuration array.
 *
 * Nested associative arrays are merged key by key, so settings.php only
 * needs the keys it changes. Lists (and empty arrays) are replaced.
 */
class ConfigLoader
{
    public function __construct(private string $configDirectory)
    {
    }

    public function load(): array
    {
        $defaults = require $this->configDirectory . '/default.settings.php';
        $settings = require $this->configDirectory . '/settings.php';

        return $this->merge($defaults, $settings);
    }

    public function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if ($this->isMap($value) && isset($base[$key]) && $this->isMap($base[$key])) {
                $value = $this->merge($base[$key], $value);
            }
            $base[$key] = $value;
        }

        return $base;
    }

    private function isMap(mixed $value): bool
    {
        return is_array($value) && !array_is_list($value);
    }
}
