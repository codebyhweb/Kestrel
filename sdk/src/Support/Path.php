<?php

namespace Kestrel\Support;

/**
 * VSL: Path — cross-platform path helpers.
 * 
 *   Path::join('pages', 'Home.vx')        // "pages/Home.vx" (platform separator)
 *   Path::extension('photo.jpg')          // "jpg"
 *   Path::filename('/a/b/c.txt')          // "c"
 */
class Path
{
    /**
     * Join path segments with the platform directory separator.
     */
    public static function join(...$parts): string
    {
        $parts = array_filter($parts, fn($p) => $p !== '' && $p !== null);
        $joined = implode(DIRECTORY_SEPARATOR, $parts);
        return self::normalize($joined);
    }

    /**
     * Normalize slashes and collapse redundant separators.
     */
    public static function normalize(string $path): string
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $path = preg_replace('#' . preg_quote(DIRECTORY_SEPARATOR, '#') . '{2,}#', DIRECTORY_SEPARATOR, $path);
        return $path;
    }

    public static function basename(string $path): string
    {
        return basename($path);
    }

    public static function dirname(string $path): string
    {
        return dirname($path);
    }

    /**
     * File extension without the dot.
     */
    public static function extension(string $path): string
    {
        return pathinfo($path, PATHINFO_EXTENSION);
    }

    /**
     * Filename without the extension.
     */
    public static function filename(string $path): string
    {
        return pathinfo($path, PATHINFO_FILENAME);
    }

    public static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }

    public static function isRelative(string $path): bool
    {
        return !self::isAbsolute($path);
    }

    /**
     * The Kestrel project root (containing kestrel.yaml).
     */
    public static function project(?string $path = null): string
    {
        $base = getcwd(); // the app/working directory
        return $path === null ? $base : self::join($base, $path);
    }
}
