<?php

namespace Kestrel\Support;

/**
 * VSL: Storage — persistent key/value storage facade.
 * 
 *   Storage::put('token', $token)
 *   $token = Storage::get('token')
 *   Storage::remove('token')
 * 
 * Delegates to the platform-native Storage module.
 */
class Storage
{
    public static function put(string $key, mixed $value): void
    {
        \Kestrel\Native\Storage::put($key, $value);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return \Kestrel\Native\Storage::get($key, $default);
    }

    public static function has(string $key): bool
    {
        return \Kestrel\Native\Storage::has($key);
    }

    public static function remove(string $key): void
    {
        \Kestrel\Native\Storage::remove($key);
    }

    public static function clear(): void
    {
        \Kestrel\Native\Storage::clear();
    }

    /**
     * Store file content at a path, returns the path.
     */
    public static function putFile(string $path, string $content): string
    {
        return \Kestrel\Native\Storage::putFile($path, $content);
    }

    public static function getFile(string $path): ?string
    {
        return \Kestrel\Native\Storage::getFile($path);
    }
}
