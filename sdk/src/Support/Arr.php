<?php

namespace Kestrel\Support;

/**
 * VSL: Arr — array helpers.
 * 
 *   Arr::get($config, 'server.port', 2727)
 *   Arr::dot($nested)
 *   Arr::only($data, ['name', 'email'])
 */
class Arr
{
    /**
     * Get a value using dot notation.
     */
    public static function get(array $array, string $key, mixed $default = null): mixed
    {
        if ($key === '') return $array;
        $keys = explode('.', $key);
        $current = $array;

        foreach ($keys as $k) {
            if (!is_array($current) || !array_key_exists($k, $current)) {
                return $default;
            }
            $current = $current[$k];
        }

        return $current;
    }

    /**
     * Set a value using dot notation (by reference).
     */
    public static function set(array &$array, string $key, mixed $value): void
    {
        $keys = explode('.', $key);
        $ref = &$array;
        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                $ref[$k] = $value;
            } else {
                if (!isset($ref[$k]) || !is_array($ref[$k])) {
                    $ref[$k] = [];
                }
                $ref = &$ref[$k];
            }
        }
    }

    public static function has(array $array, string $key): bool
    {
        return self::get($array, $key, new \stdClass()) !== new \stdClass();
    }

    /**
     * Remove a key (by reference).
     */
    public static function forget(array &$array, string $key): void
    {
        $keys = explode('.', $key);
        $ref = &$array;
        while (count($keys) > 1) {
            $k = array_shift($keys);
            if (!isset($ref[$k]) || !is_array($ref[$k])) return;
            $ref = &$ref[$k];
        }
        unset($ref[array_shift($keys)]);
    }

    /**
     * Flatten a nested array into dot notation: ['a' => ['b' => 1]] → ['a.b' => 1].
     */
    public static function dot(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $name = $prefix === '' ? (string)$key : "{$prefix}.{$key}";
            if (is_array($value) && !empty($value)) {
                $result = array_merge($result, self::dot($value, $name));
            } else {
                $result[$name] = $value;
            }
        }
        return $result;
    }

    /**
     * Expand dot notation back into a nested array.
     */
    public static function undot(array $array): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            self::set($result, $key, $value);
        }
        return $result;
    }

    /**
     * Return only the given keys.
     */
    public static function only(array $array, array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $array)) {
                $result[$key] = $array[$key];
            }
        }
        return $result;
    }

    /**
     * Return all keys except the given ones.
     */
    public static function except(array $array, array $keys): array
    {
        return array_diff_key($array, array_flip($keys));
    }

    public static function first(array $array, callable $callback = null, mixed $default = null): mixed
    {
        foreach ($array as $item) {
            if ($callback === null || $callback($item)) {
                return $item;
            }
        }
        return $default;
    }

    public static function last(array $array, callable $callback = null, mixed $default = null): mixed
    {
        return self::first(array_reverse($array), $callback, $default);
    }

    /**
     * Whether the array uses string keys.
     */
    public static function isAssoc(array $array): bool
    {
        if ($array === []) return false;
        return array_keys($array) !== range(0, count($array) - 1);
    }

    /**
     * Wrap a value in an array if it isn't already.
     */
    public static function wrap(mixed $value): array
    {
        if (is_array($value)) return $value;
        return [$value];
    }

    /**
     * Collapse an array of arrays into one.
     */
    public static function collapse(array $array): array
    {
        $result = [];
        foreach ($array as $items) {
            if (is_array($items)) {
                $result = array_merge($result, $items);
            } else {
                $result[] = $items;
            }
        }
        return $result;
    }

    /**
     * Pluck a key from an array of arrays.
     */
    public static function pluck(array $array, string $key): array
    {
        $result = [];
        foreach ($array as $item) {
            if (is_array($item)) {
                $result[] = $item[$key] ?? null;
            } elseif (is_object($item)) {
                $result[] = $item->{$key} ?? null;
            }
        }
        return $result;
    }
}
