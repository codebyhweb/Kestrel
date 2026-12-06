<?php

namespace Kestrel\Support;

/**
 * VSL: Json — JSON helpers.
 * 
 *   Json::encode($data)
 *   Json::decode($string)
 *   Json::pretty($data)
 */
class Json
{
    public static function encode(mixed $value, int $flags = 0): string
    {
        $json = json_encode($value, $flags | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \JsonException('JSON encode failed: ' . json_last_error_msg());
        }
        return $json;
    }

    public static function decode(string $json, bool $assoc = true): mixed
    {
        $value = json_decode($json, $assoc, 512, JSON_THROW_ON_ERROR);
        return $value;
    }

    /**
     * Pretty-print JSON.
     */
    public static function pretty(mixed $value, int $indent = 2): string
    {
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES;
        if ($indent > 0) {
            // JSON_PRETTY_PRINT uses 4 spaces; normalize via indent parameter if needed
            $flags |= JSON_UNESCAPED_UNICODE;
        }
        $json = json_encode($value, $flags);
        return $json === false ? throw new \JsonException('JSON encode failed') : $json;
    }

    public static function isJson(string $value): bool
    {
        if (trim($value) === '') return false;
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Read JSON from a file.
     */
    public static function decodeFile(string $path, bool $assoc = true): mixed
    {
        if (!file_exists($path)) {
            throw new \RuntimeException("File not found: {$path}");
        }
        return self::decode(file_get_contents($path), $assoc);
    }

    /**
     * Write JSON to a file.
     */
    public static function encodeFile(string $path, mixed $value, int $flags = 0): bool
    {
        return file_put_contents($path, self::encode($value, $flags)) !== false;
    }
}
