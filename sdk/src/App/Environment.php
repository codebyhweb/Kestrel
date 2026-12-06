<?php

namespace Kestrel\App;

/**
 * Kestrel Environment — loads kestrel.env or app.env files.
 * 
 *   kestrel.env:
 *     API_URL=https://api.example.com
 *     APP_DEBUG=true
 * 
 * Then anywhere:
 *   $url = env('API_URL');
 *   $debug = env('APP_DEBUG', false);
 * 
 * No .env package needed. Built in.
 */
class Environment
{
    /** Loaded variables */
    private static array $variables = [];

    /** Whether the env file has been loaded */
    private static bool $loaded = false;

    /**
     * Load environment variables from file.
     * Searches for kestrel.env, app.env, then .env in the project root.
     */
    public static function load(string $projectPath = null): void
    {
        if (self::$loaded) return;

        $projectPath = $projectPath ?? getcwd();

        $candidates = [
            $projectPath . '/kestrel.env',
            $projectPath . '/app.env',
            $projectPath . '/.env',
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                self::parseFile($path);
                self::$loaded = true;
                return;
            }
        }

        self::$loaded = true;
    }

    /**
     * Get an environment variable.
     * 
     *   env('API_URL') → 'https://api.example.com'
     *   env('DEBUG', false) → false (default)
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$loaded) {
            self::load();
        }

        // Check loaded variables first
        if (array_key_exists($key, self::$variables)) {
            return self::$variables[$key];
        }

        // Check actual environment
        $real = getenv($key);
        if ($real !== false) {
            return self::castValue($real);
        }

        return $default;
    }

    /**
     * Parse a .env-style file.
     */
    private static function parseFile(string $path): void
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip comments
            if (str_starts_with($line, '#') || str_starts_with($line, '//')) continue;

            // Skip lines without =
            if (!str_contains($line, '=')) continue;

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Strip quotes
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = substr($value, 1, -1);
            }

            self::$variables[$key] = self::castValue($value);

            // Also set as real environment variable
            putenv("{$key}={$value}");
        }
    }

    /**
     * Cast string values to proper types.
     */
    private static function castValue(string $value): mixed
    {
        return match (strtolower($value)) {
            'true', 'yes', 'on' => true,
            'false', 'no', 'off' => false,
            'null' => null,
            default => is_numeric($value) ? (str_contains($value, '.') ? (float)$value : (int)$value) : $value,
        };
    }

    /**
     * Set a variable at runtime.
     */
    public static function set(string $key, mixed $value): void
    {
        self::$variables[$key] = $value;
        putenv("{$key}={$value}");
    }

    /**
     * Check if a variable exists.
     */
    public static function has(string $key): bool
    {
        if (!self::$loaded) self::load();
        return array_key_exists($key, self::$variables) || getenv($key) !== false;
    }

    /**
     * Get all loaded variables.
     */
    public static function all(): array
    {
        if (!self::$loaded) self::load();
        return self::$variables;
    }
}
