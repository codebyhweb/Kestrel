<?php

namespace Kestrel\Support;

/**
 * VSL: File — filesystem helpers.
 * 
 *   File::read($path)
 *   File::write($path, $content)
 *   File::json($path)
 *   File::copy($src, $dest)
 */
class File
{
    public static function get(string $path): ?string
    {
        return file_exists($path) ? file_get_contents($path) : null;
    }

    public static function read(string $path): ?string
    {
        return self::get($path);
    }

    public static function put(string $path, string $content): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return file_put_contents($path, $content) !== false;
    }

    public static function write(string $path, string $content): bool
    {
        return self::put($path, $content);
    }

    public static function append(string $path, string $content): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return file_put_contents($path, $content, FILE_APPEND) !== false;
    }

    public static function copy(string $from, string $to): bool
    {
        $dir = dirname($to);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return copy($from, $to);
    }

    public static function move(string $from, string $to): bool
    {
        return rename($from, $to);
    }

    public static function delete(string $path): bool
    {
        if (is_dir($path)) {
            return self::deleteDirectory($path);
        }
        return file_exists($path) && unlink($path);
    }

    public static function exists(string $path): bool
    {
        return file_exists($path);
    }

    public static function size(string $path): int
    {
        return file_exists($path) ? filesize($path) : 0;
    }

    public static function extension(string $path): string
    {
        return pathinfo($path, PATHINFO_EXTENSION);
    }

    public static function name(string $path): string
    {
        return pathinfo($path, PATHINFO_FILENAME);
    }

    public static function mime(string $path): string
    {
        return function_exists('mime_content_type') ? (mime_content_type($path) ?: 'application/octet-stream') : 'application/octet-stream';
    }

    /**
     * Read a JSON file into an array.
     */
    public static function json(string $path): ?array
    {
        $content = self::get($path);
        if ($content === null) return null;
        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Read a file into an array of lines (trimmed of trailing newline).
     */
    public static function lines(string $path): array
    {
        $content = self::get($path);
        if ($content === null) return [];
        return preg_split('/\r\n|\r|\n/', $content);
    }

    /**
     * Get all files in a directory (recursively).
     */
    public static function all(string $dir, string $extension = null): array
    {
        if (!is_dir($dir)) return [];
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && ($extension === null || $file->getExtension() === $extension)) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);
        return $files;
    }

    public static function makeDirectory(string $path, int $mode = 0777): bool
    {
        return is_dir($path) || mkdir($path, $mode, true);
    }

    public static function deleteDirectory(string $dir): bool
    {
        if (!is_dir($dir)) return false;
        $items = new \FilesystemIterator($dir);
        foreach ($items as $item) {
            if ($item->isDir() && !$item->isLink()) {
                self::deleteDirectory($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        return rmdir($dir);
    }
}
