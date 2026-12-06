<?php

namespace Kestrel\Engine\Animation;

/**
 * Kestrel Animation Engine.
 * 
 * Translates declarative animation attributes into
 * platform-native animation APIs.
 * 
 *   <div animation="fade">
 *   <div animation="slide-up">
 *   <div animation="scale" duration="300">
 */
class AnimationEngine
{
    /**
     * Animation definitions: name → mapping per platform.
     */
    public static array $ANIMATIONS = [
        'fade' => [
            'web' => 'opacity: 0; transition: opacity 0.3s ease; .kestrel-enter { opacity: 1; }',
            'android' => 'AnimationUtils.loadAnimation(context, android.R.anim.fade_in)',
            'ios' => 'withAnimation(.easeInOut(duration: 0.3)) { self.opacity = 1 }',
            'windows' => 'FadeInThemeAnimation',
            'linux' => 'gtk_widget_set_opacity(widget, 0); gtk_widget_set_opacity(widget, 1);',
        ],
        'slide-up' => [
            'web' => 'transform: translateY(20px); transition: transform 0.3s ease; .kestrel-enter { transform: translateY(0); }',
            'android' => 'AnimationUtils.loadAnimation(context, android.R.anim.slide_in_top)',
            'ios' => 'withAnimation(.easeInOut(duration: 0.3)) { self.offset.y = 0 }',
            'windows' => 'SlideUpThemeAnimation',
            'linux' => 'gtk_widget_set_margin_top(widget, 20); /* animated via GTK timeline */',
        ],
        'slide-down' => [
            'web' => 'transform: translateY(-20px); transition: transform 0.3s ease;',
            'android' => 'AnimationUtils.loadAnimation(context, android.R.anim.slide_in_bottom)',
            'ios' => 'withAnimation(.easeInOut(duration: 0.3)) { self.offset.y = 0 }',
            'windows' => 'SlideDownThemeAnimation',
            'linux' => '',
        ],
        'scale' => [
            'web' => 'transform: scale(0); transition: transform 0.3s ease; .kestrel-enter { transform: scale(1); }',
            'android' => 'AnimationUtils.loadAnimation(context, android.R.anim.scale_in)',
            'ios' => 'withAnimation(.spring(response: 0.4)) { self.scale = 1 }',
            'windows' => 'ScaleThemeAnimation',
            'linux' => '',
        ],
        'flip' => [
            'web' => 'transform: perspective(400px) rotateY(90deg); transition: transform 0.4s ease;',
            'android' => 'ObjectAnimator.ofFloat(view, "rotationY", 90f, 0f)',
            'ios' => 'withAnimation(.easeInOut(duration: 0.4)) { self.rotation3D = .zero }',
            'windows' => '',
            'linux' => '',
        ],
        'bounce' => [
            'web' => 'animation: kestrel-bounce 0.5s ease; @keyframes kestrel-bounce { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }',
            'android' => 'AnimationUtils.loadAnimation(context, android.R.anim.bounce_interpolator)',
            'ios' => 'withAnimation(.interpolatingSpring(stiffness: 100, damping: 5)) { }',
            'windows' => '',
            'linux' => '',
        ],
        'spin' => [
            'web' => 'animation: kestrel-spin 1s linear infinite; @keyframes kestrel-spin { to { transform: rotate(360deg); } }',
            'android' => 'ObjectAnimator.ofFloat(view, "rotation", 0f, 360f)',
            'ios' => 'withAnimation(.linear(duration: 1).repeatForever()) { self.rotation = 360 }',
            'windows' => '',
            'linux' => '',
        ],
    ];

    /**
     * Get the animation code for a given animation name and platform.
     */
    public static function get(string $animation, string $platform = 'web'): string
    {
        $anim = self::$ANIMATIONS[$animation] ?? null;
        if ($anim === null) return '';
        return $anim[$platform] ?? $anim['web'] ?? '';
    }

    /**
     * Check if an animation name is supported.
     */
    public static function has(string $animation): bool
    {
        return isset(self::$ANIMATIONS[$animation]);
    }

    /**
     * Get all supported animation names.
     */
    public static function all(): array
    {
        return array_keys(self::$ANIMATIONS);
    }

    /**
     * Register a custom animation.
     */
    public static function register(string $name, array $platforms): void
    {
        self::$ANIMATIONS[$name] = $platforms;
    }
}
