<?php

namespace Kestrel\Native\Bridge;

/**
 * Platform Detector — detects the current runtime platform.
 * 
 * Kestrel automatically determines which platform it's running on
 * and routes native calls to the correct implementation.
 * 
 *   PlatformDetector::current() → 'android'
 *   PlatformDetector::current() → 'web'
 *   PlatformDetector::current() → 'ios'
 */
class PlatformDetector
{
    const PLATFORM_WEB     = 'web';
    const PLATFORM_ANDROID = 'android';
    const PLATFORM_IOS     = 'ios';
    const PLATFORM_WINDOWS = 'windows';
    const PLATFORM_LINUX   = 'linux';
    const PLATFORM_MACOS   = 'macos';

    private static ?string $cached = null;

    /**
     * Detect the current platform.
     * 
     * Priority:
     *   1. VEXO_PLATFORM environment variable (for testing/override)
     *   2. User-Agent detection (web context)
     *   3. PHP_OS detection (native context)
     */
    public static function current(): string
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        // 1. Environment override
        $env = getenv('VEXO_PLATFORM');
        if ($env && in_array($env, self::all(), true)) {
            self::$cached = $env;
            return $env;
        }

        // 2. User-Agent detection (web context via JS bridge)
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $ua = $_SERVER['HTTP_USER_AGENT'];
            if (str_contains($ua, 'Android')) {
                self::$cached = self::PLATFORM_ANDROID;
                return self::$cached;
            }
            if (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'Darwin')) {
                self::$cached = self::PLATFORM_IOS;
                return self::$cached;
            }
            if (str_contains($ua, 'Windows')) {
                self::$cached = self::PLATFORM_WINDOWS;
                return self::$cached;
            }
            if (str_contains($ua, 'Linux') && !str_contains($ua, 'Android')) {
                self::$cached = self::PLATFORM_LINUX;
                return self::$cached;
            }
            if (str_contains($ua, 'Mac')) {
                self::$cached = self::PLATFORM_MACOS;
                return self::$cached;
            }
        }

        // 3. PHP_OS detection (CLI / native context)
        $os = PHP_OS_FAMILY;
        self::$cached = match ($os) {
            'Windows' => self::PLATFORM_WINDOWS,
            'Darwin' => self::PLATFORM_MACOS,
            'Linux' => self::PLATFORM_LINUX,
            default => self::PLATFORM_WEB,
        };

        return self::$cached;
    }

    /**
     * Override the detected platform (for testing).
     */
    public static function set(string $platform): void
    {
        self::$cached = $platform;
    }

    /**
     * Reset the cached platform detection.
     */
    public static function reset(): void
    {
        self::$cached = null;
    }

    /**
     * Check if running on a mobile platform.
     */
    public static function isMobile(): bool
    {
        return in_array(self::current(), [self::PLATFORM_ANDROID, self::PLATFORM_IOS], true);
    }

    /**
     * Check if running on a desktop platform.
     */
    public static function isDesktop(): bool
    {
        return in_array(self::current(), [self::PLATFORM_WINDOWS, self::PLATFORM_LINUX, self::PLATFORM_MACOS], true);
    }

    /**
     * Check if running on web.
     */
    public static function isWeb(): bool
    {
        return self::current() === self::PLATFORM_WEB;
    }

    /**
     * Get all supported platforms.
     */
    public static function all(): array
    {
        return [
            self::PLATFORM_WEB,
            self::PLATFORM_ANDROID,
            self::PLATFORM_IOS,
            self::PLATFORM_WINDOWS,
            self::PLATFORM_LINUX,
            self::PLATFORM_MACOS,
        ];
    }
}
