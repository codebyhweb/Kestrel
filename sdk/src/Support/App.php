<?php

namespace Kestrel\Support;

use Kestrel\Manifest;

/**
 * VSL: App — application metadata facade.
 * 
 *   App::name()
 *   App::version()
 *   App::id()
 *   App::environment()
 * 
 * Reads from the Application Manifest (vexo.yaml).
 */
class App
{
    public static function name(): string
    {
        return self::manifest()->name();
    }

    public static function version(): string
    {
        return self::manifest()->version();
    }

    public static function id(): string
    {
        return self::manifest()->id();
    }

    public static function build(): int
    {
        return self::manifest()->build();
    }

    public static function displayVersion(): string
    {
        return self::manifest()->displayVersion();
    }

    /**
     * The current environment mode (development/production/...).
     */
    public static function environment(): string
    {
        return self::manifest()->mode();
    }

    public static function isProduction(): bool
    {
        return self::manifest()->isProduction();
    }

    public static function isDebug(): bool
    {
        return self::manifest()->isDebug();
    }

    public static function manifest(): Manifest
    {
        return Manifest::load(getcwd());
    }
}
