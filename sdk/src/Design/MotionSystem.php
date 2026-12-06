<?php

namespace Kestrel\Design;

use Kestrel\Native\Bridge\PlatformDetector;

/**
 * Kestrel Motion System — animations that adapt to platform conventions.
 * 
 *   <div animation="fade">
 *   <div animation="slide-up">
 *   <div animation="scale">
 * 
 * Each platform gets native-quality animations:
 *   Android → Material motion
 *   iOS     → UIKit spring animations
 *   Windows → Fluent motion
 *   Web     → CSS transitions
 */
class MotionSystem
{
    /**
     * Animation definitions per platform.
     */
    public static array $ANIMATIONS = [
        'fade' => [
            'android' => 'MaterialSharedAxis(FADE, true)',
            'ios' => 'UIView.animate(withDuration: 0.3) { view.alpha = 1 }',
            'windows' => 'FadeInThemeAnimation',
            'linux' => 'gtk_widget_set_opacity(widget, 1)',
            'web' => 'opacity 0.3s ease',
        ],
        'slide-up' => [
            'android' => 'MaterialSharedAxis(Y, true)',
            'ios' => 'UIView.animate(withDuration: 0.3) { view.transform = .identity }',
            'windows' => 'SlideUpThemeAnimation',
            'linux' => 'gtk_widget_set_margin_top(widget, 0)',
            'web' => 'transform 0.3s ease, opacity 0.3s ease',
        ],
        'slide-down' => [
            'android' => 'MaterialSharedAxis(Y, false)',
            'ios' => 'UIView.animate(withDuration: 0.3) { view.transform = .identity }',
            'windows' => 'SlideDownThemeAnimation',
            'linux' => '',
            'web' => 'transform 0.3s ease',
        ],
        'scale' => [
            'android' => 'MaterialFadeThrough',
            'ios' => 'UIView.animate(withDuration: 0.4) { view.transform = .identity }',
            'windows' => 'ScaleThemeAnimation',
            'linux' => '',
            'web' => 'transform 0.3s ease',
        ],
        'fade-through' => [
            'android' => 'MaterialFadeThrough',
            'ios' => 'UIView.transition(with: duration: 0.3)',
            'windows' => 'FadeInThemeAnimation',
            'linux' => '',
            'web' => 'opacity 0.2s ease',
        ],
    ];

    /**
     * Default duration per platform (in milliseconds).
     */
    const DURATION = [
        'android' => 300,
        'ios' => 350,
        'windows' => 250,
        'linux' => 200,
        'web' => 300,
    ];

    /**
     * Get the animation definition for a given platform.
     * 
     *   MotionSystem::get('fade', 'android')
     *   → 'MaterialSharedAxis(FADE, true)'
     */
    public static function get(string $animation, ?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();

        if (!isset(self::$ANIMATIONS[$animation])) return '';

        return self::$ANIMATIONS[$animation][$platform] ?? self::$ANIMATIONS[$animation]['web'] ?? '';
    }

    /**
     * Get the default animation duration for a platform.
     */
    public static function duration(?string $platform = null): int
    {
        $platform = $platform ?? PlatformDetector::current();
        return self::DURATION[$platform] ?? 300;
    }

    /**
     * Generate CSS for web animations.
     */
    public static function toCss(): string
    {
        return <<<CSS
.kestrel-fade {
    opacity: 0;
    transition: opacity 0.3s ease;
}
.kestrel-fade.kestrel-enter { opacity: 1; }

.kestrel-slide-up {
    transform: translateY(20px);
    opacity: 0;
    transition: transform 0.3s ease, opacity 0.3s ease;
}
.kestrel-slide-up.kestrel-enter { transform: translateY(0); opacity: 1; }

.kestrel-scale {
    transform: scale(0);
    transition: transform 0.3s ease;
}
.kestrel-scale.kestrel-enter { transform: scale(1); }
CSS;
    }

    /**
     * Register a custom animation.
     */
    public static function register(string $name, array $platforms): void
    {
        self::$ANIMATIONS[$name] = $platforms;
    }
}
