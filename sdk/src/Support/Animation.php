<?php

namespace Kestrel\Support;

use Kestrel\Design\MotionSystem;
use Kestrel\Engine\Animation\AnimationEngine;

/**
 * VSL: Animation — animation facade (platform-adaptive).
 * 
 *   Animation::get('fade', 'android')   // native animation code
 *   Animation::getCss('fade')           // web CSS class
 *   Animation::duration()
 *   Animation::all()
 */
class Animation
{
    /**
     * Get the platform-native animation definition for a named animation.
     */
    public static function get(string $name, ?string $platform = null): string
    {
        return MotionSystem::get($name, $platform);
    }

    /**
     * Get the engine-level animation code (legacy engine).
     */
    public static function engine(string $name, ?string $platform = null): string
    {
        return AnimationEngine::get($name, $platform ?? Platform::current());
    }

    public static function has(string $name): bool
    {
        return AnimationEngine::has($name);
    }

    public static function all(): array
    {
        return AnimationEngine::all();
    }

    public static function duration(?string $platform = null): int
    {
        return MotionSystem::duration($platform);
    }

    /**
     * Web CSS for the given animation (e.g. "fade" → ".kestrel-fade" rules).
     */
    public static function getCss(string $name): string
    {
        $css = MotionSystem::toCss();
        return str_contains($css, ".kestrel-{$name}") ? $css : '';
    }
}
