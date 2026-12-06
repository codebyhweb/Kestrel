<?php

namespace Kestrel\Support;

/**
 * VSL: Device — device information facade.
 * 
 *   Device::platform()       // "android"
 *   Device::isMobile()
 *   Device::screenWidth()
 *   Device::os()
 */
class Device
{
    public static function platform(): string
    {
        return Platform::current();
    }

    public static function isMobile(): bool
    {
        return Platform::isMobile();
    }

    public static function isDesktop(): bool
    {
        return Platform::isDesktop();
    }

    public static function isWeb(): bool
    {
        return Platform::isWeb();
    }

    /**
     * The operating system name (PHP_OS).
     */
    public static function os(): string
    {
        return PHP_OS;
    }

    /**
     * The device model (best-effort; web returns the user agent).
     */
    public static function model(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    }

    /**
     * Whether the device reports a touch interface (web).
     */
    public static function isTouch(): bool
    {
        return self::isMobile() || str_contains(self::model(), 'Touch');
    }

    /**
     * Screen width (platform-typical default; native adapters override).
     */
    public static function screenWidth(): int
    {
        return match (self::platform()) {
            'android' => 1080,
            'ios' => 1170,
            'web' => (int)($_SERVER['HTTP_X_VIEWPORT_WIDTH'] ?? 1920),
            default => 1920,
        };
    }

    public static function screenHeight(): int
    {
        return match (self::platform()) {
            'android' => 2340,
            'ios' => 2532,
            default => 1080,
        };
    }

    public static function isOnline(): bool
    {
        return Network::isOnline();
    }
}
