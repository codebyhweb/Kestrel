<?php

namespace Kestrel\Support;

use Kestrel\Native\Bridge\PlatformDetector;

/**
 * VSL: Platform — platform detection facade.
 * 
 *   Platform::current()      // "android" | "ios" | "windows" | ...
 *   Platform::is('android')
 *   Platform::isMobile()
 */
class Platform
{
    public static function current(): string
    {
        return PlatformDetector::current();
    }

    public static function is(string $platform): bool
    {
        return self::current() === $platform;
    }

    public static function isAndroid(): bool
    {
        return self::is('android');
    }

    public static function isIos(): bool
    {
        return self::is('ios');
    }

    public static function isWindows(): bool
    {
        return self::is('windows');
    }

    public static function isLinux(): bool
    {
        return self::is('linux');
    }

    public static function isMacos(): bool
    {
        return self::is('macos');
    }

    public static function isWeb(): bool
    {
        return self::is('web');
    }

    public static function isMobile(): bool
    {
        return in_array(self::current(), ['android', 'ios'], true);
    }

    public static function isDesktop(): bool
    {
        return in_array(self::current(), ['windows', 'linux', 'macos'], true);
    }

    public static function all(): array
    {
        return PlatformDetector::all();
    }
}
