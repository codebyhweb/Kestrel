<?php

namespace Kestrel\Language;

use Kestrel\App\Router;
use Kestrel\App\Theme;
use Kestrel\Native\Bridge\PlatformDetector;

/**
 * Built-in Variables — available in every .vx template automatically.
 * 
 *   {{ $app }}        → App config and info
 *   {{ $route }}      → Current route info
 *   {{ $device }}     → Device info
 *   {{ $theme }}      → Theme mode ('light'/'dark')
 *   {{ $platform }}   → Platform name
 *   {{ $errors }}     → Validation errors
 *   {{ $locale }}     → Current locale
 * 
 * No imports needed. Always available.
 */
class BuiltinVariables
{
    /**
     * Get all built-in variables.
     */
    public static function all(): array
    {
        return [
            'app' => self::getApp(),
            'route' => self::getRoute(),
            'device' => self::getDevice(),
            'theme' => Theme::currentMode(),
            'platform' => PlatformDetector::current(),
            'errors' => null, // Set by Validation during request
            'locale' => 'en',
        ];
    }

    /**
     * Get a specific built-in variable.
     */
    public static function get(string $name): mixed
    {
        return match ($name) {
            'app' => self::getApp(),
            'route' => self::getRoute(),
            'device' => self::getDevice(),
            'theme' => Theme::currentMode(),
            'platform' => PlatformDetector::current(),
            'locale' => 'en',
            default => null,
        };
    }

    private static function getApp(): array
    {
        return [
            'name' => 'My App',
            'version' => '1.0.0',
        ];
    }

    private static function getRoute(): array
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        return [
            'uri' => $uri,
            'name' => basename(parse_url($uri, PHP_URL_PATH)),
            'params' => Router::params(),
        ];
    }

    private static function getDevice(): array
    {
        return [
            'platform' => PlatformDetector::current(),
            'isMobile' => PlatformDetector::isMobile(),
            'isDesktop' => PlatformDetector::isDesktop(),
            'isWeb' => PlatformDetector::isWeb(),
        ];
    }
}
