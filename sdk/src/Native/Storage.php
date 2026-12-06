<?php

namespace Kestrel\Native;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Storage Module — persistent key-value and file storage.
 * 
 *   Storage::put('token', $token);
 *   $token = Storage::get('token');
 *   Storage::has('token');
 *   Storage::remove('token');
 *   Storage::clear();
 *   Storage::putFile('photo.jpg', $data);
 *   $data = Storage::getFile('photo.jpg');
 */
class Storage extends Module
{
    const DESCRIPTION = 'Persistent key-value and file storage.';

    public static function name(): string { return 'storage'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function put(string $key, mixed $value): void
    {
        NativeBridge::call('storage', 'put', ['key' => $key, 'value' => json_encode($value)]);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $result = NativeBridge::call('storage', 'get', ['key' => $key]);
        return $result !== null ? json_decode($result, true) : $default;
    }

    public static function has(string $key): bool
    {
        return NativeBridge::call('storage', 'has', ['key' => $key]);
    }

    public static function remove(string $key): void
    {
        NativeBridge::call('storage', 'remove', ['key' => $key]);
    }

    public static function clear(): void
    {
        NativeBridge::call('storage', 'clear');
    }

    public static function putFile(string $path, string $content): string
    {
        return NativeBridge::call('storage', 'putFile', ['path' => $path, 'content' => $content]);
    }

    public static function getFile(string $path): ?string
    {
        return NativeBridge::call('storage', 'getFile', ['path' => $path]);
    }
}
