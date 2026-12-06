<?php

namespace Kestrel\Support;

/**
 * VSL: Env — environment variable helpers.
 * 
 *   Env::get('APP_NAME', 'Kestrel')
 *   Env::set('DEBUG', true)
 *   Env::load(__DIR__ . '/.env')
 */
class Env
{
    /**
     * Get an environment variable (checks env + getenv).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false || $value === null) {
            return $default;
        }
        return self::cast($value);
    }

    /**
     * Get as a boolean (true/false/1/0/yes/no).
     */
    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) return $default;
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function set(string $key, mixed $value): void
    {
        $_ENV[$key] = $value;
        putenv("{$key}=" . (is_bool($value) ? ($value ? '1' : '0') : (string)$value));
    }

    public static function has(string $key): bool
    {
        return isset($_ENV[$key]) || getenv($key) !== false;
    }

    public static function all(): array
    {
        return array_merge(getenv() ?: [], $_ENV);
    }

    /**
     * Parse a .env file into the environment.
     * Lines: KEY=value, comments with #, quotes supported.
     */
    public static function load(string $path): array
    {
        if (!file_exists($path)) return [];
        $loaded = [];

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (!str_contains($line, '=')) continue;

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if ($key === '') continue;

            // Strip surrounding quotes
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Inline comment after value (only for unquoted)
            if (!str_contains($value, '"') && !str_contains($value, "'")) {
                $value = trim(explode('#', $value, 2)[0]);
            }

            self::set($key, $value);
            $loaded[$key] = $value;
        }

        return $loaded;
    }

    /**
     * Cast common string values to native types.
     */
    private static function cast(mixed $value): mixed
    {
        if (!is_string($value)) return $value;

        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => (is_numeric($value) ? $value + 0 : $value),
        };
    }
}
