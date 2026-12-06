<?php

namespace Kestrel\Native\Bridge;

/**
 * Base Module — every Kestrel module extends this.
 * 
 * A module provides a consistent PHP API across all platforms.
 * 
 *   class Camera extends Module
 *   {
 *       public static function capture(): string { ... }
 *   }
 * 
 * Module levels:
 *   - Core:     Maintained by the Kestrel team
 *   - Partner:  Maintained with trusted companies
 *   - Community: Built by anyone
 */
abstract class Module
{
    /**
     * Module level.
     */
    const LEVEL_CORE     = 'core';
    const LEVEL_PARTNER  = 'partner';
    const LEVEL_COMMUNITY = 'community';

    /**
     * Get the module name.
     */
    abstract public static function name(): string;

    /**
     * Get the module level (core, partner, community).
     */
    public static function level(): string
    {
        return self::LEVEL_CORE;
    }

    /**
     * Get the module description.
     */
    public static function description(): string
    {
        return '';
    }

    /**
     * Get the required permissions for this module.
     * 
     * These are automatically added to AndroidManifest.xml,
     * Info.plist, etc. by the compiler.
     * 
     * @return array [['android' => '...', 'ios' => '...', ...]]
     */
    public static function permissions(): array
    {
        return [];
    }

    /**
     * Get platform-specific implementation classes.
     * 
     * @return array ['android' => 'App\Native\AndroidCamera', ...]
     */
    public static function implementations(): array
    {
        return [];
    }

    /**
     * Check if this module is available on the current platform.
     */
    public static function available(): bool
    {
        return NativeBridge::available(static::name());
    }

    /**
     * Register this module's implementations with the bridge.
     * Called automatically on first access.
     */
    public static function register(): void
    {
        $name = static::name();
        foreach (static::implementations() as $platform => $class) {
            NativeBridge::register($name, $platform, $class);
        }
    }

    /**
     * Get the module's package name (for kestrel add).
     */
    public static function package(): string
    {
        return 'kestrel/' . static::name();
    }
}
