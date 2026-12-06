<?php

namespace Kestrel\Support;

/**
 * VSL: Cache — simple key/value cache.
 * 
 *   Cache::put('user', $user, 3600)
 *   $user = Cache::get('user')
 *   Cache::remember('stats', 60, fn() => computeStats())
 * 
 * In-memory by default; falls back to a file store when available.
 */
class Cache
{
    /** In-memory store: [key => ['value' => mixed, 'expires' => ?int]] */
    private static array $store = [];

    /** Optional file-backed store directory */
    private static ?string $fileDir = null;

    /**
     * Enable file persistence in the given directory.
     */
    public static function useFiles(string $dir): void
    {
        self::$fileDir = $dir;
        if (!is_dir($dir)) mkdir($dir, 0777, true);
    }

    public static function put(string $key, mixed $value, int $ttlSeconds = 0): void
    {
        self::$store[$key] = [
            'value' => $value,
            'expires' => $ttlSeconds > 0 ? time() + $ttlSeconds : null,
        ];

        if (self::$fileDir) {
            $entry = self::$store[$key];
            $entry['_expires'] = $entry['expires'];
            unset($entry['expires']);
            @file_put_contents(self::$fileDir . '/' . md5($key) . '.cache', serialize($entry));
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $entry = self::entry($key);
        return $entry === null ? $default : $entry['value'];
    }

    public static function has(string $key): bool
    {
        return self::entry($key) !== null;
    }

    /**
     * Get a value or compute + cache it.
     */
    public static function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $value = self::get($key);
        if ($value !== null) {
            return $value;
        }
        $value = $callback();
        self::put($key, $value, $ttlSeconds);
        return $value;
    }

    public static function forget(string $key): void
    {
        unset(self::$store[$key]);
        if (self::$fileDir) {
            @unlink(self::$fileDir . '/' . md5($key) . '.cache');
        }
    }

    public static function flush(): void
    {
        self::$store = [];
        if (self::$fileDir && is_dir(self::$fileDir)) {
            foreach (glob(self::$fileDir . '/*.cache') ?: [] as $file) {
                @unlink($file);
            }
        }
    }

    public static function increment(string $key, int $by = 1): int
    {
        $value = (int)self::get($key, 0) + $by;
        self::put($key, $value);
        return $value;
    }

    public static function decrement(string $key, int $by = 1): int
    {
        return self::increment($key, -$by);
    }

    private static function entry(string $key): ?array
    {
        if (isset(self::$store[$key])) {
            $entry = self::$store[$key];
            if ($entry['expires'] !== null && $entry['expires'] <= time()) {
                unset(self::$store[$key]);
                return null;
            }
            return $entry;
        }

        // Try file store
        if (self::$fileDir) {
            $path = self::$fileDir . '/' . md5($key) . '.cache';
            if (file_exists($path)) {
                $entry = @unserialize(file_get_contents($path));
                if (is_array($entry)) {
                    if (isset($entry['_expires']) && $entry['_expires'] !== null && $entry['_expires'] <= time()) {
                        @unlink($path);
                        return null;
                    }
                    $entry['expires'] = $entry['_expires'] ?? null;
                    return $entry;
                }
            }
        }

        return null;
    }
}
