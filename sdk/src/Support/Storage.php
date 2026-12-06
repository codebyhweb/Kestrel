<?php

namespace Vexo\Support;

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
        \Vexo\Native\Storage::put($key, $value);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return \Vexo\Native\Storage::get($key, $default);
    }

    public static function has(string $key): bool
    {
        return \Vexo\Native\Storage::has($key);
    }

    public static function remove(string $key): void
    {
        \Vexo\Native\Storage::remove($key);
    }

    public static function clear(): void
    {
        \Vexo\Native\Storage::clear();
    }

    /**
     * Store file content at a path, returns the path.
     */
    public static function putFile(string $path, string $content): string
    {
        return \Vexo\Native\Storage::putFile($path, $content);
    }

    public static function getFile(string $path): ?string
    {
        return \Vexo\Native\Storage::getFile($path);
    }
}
