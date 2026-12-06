<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Share Module — share content to other apps.
 * 
 *   Share::text('Hello World');
 *   Share::file('/path/to/photo.jpg');
 *   Share::url('https://kestrel.dev');
 *   Share::multiple(['text' => 'Check this out', 'url' => 'https://...']);
 */
class Share extends Module
{
    const DESCRIPTION = 'Share content to other apps.';

    public static function name(): string { return 'share'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function text(string $text): bool { return self::bridge('text', ['text' => $text]); }
    public static function file(string $path): bool { return self::bridge('file', ['path' => $path]); }
    public static function url(string $url): bool { return self::bridge('url', ['url' => $url]); }
    public static function multiple(array $items): bool { return self::bridge('multiple', ['items' => $items]); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('share', $method, $params);
    }
}
