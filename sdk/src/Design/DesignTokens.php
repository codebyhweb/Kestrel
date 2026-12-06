<?php

namespace Kestrel\Design;

/**
 * Kestrel Design Tokens — semantic design values that adapt to each platform.
 * 
 * Instead of hardcoding pixel values, use design tokens:
 * 
 *   padding: var(--space-md);
 *   border-radius: var(--radius-lg);
 *   color: var(--color-primary);
 * 
 * The renderer maps tokens to platform-appropriate values.
 */
class DesignTokens
{
    /** Spacing scale (in density-independent pixels) */
    public static array $SPACE = [
        'xs' => 4,
        'sm' => 8,
        'md' => 16,
        'lg' => 24,
        'xl' => 32,
        'xxl' => 48,
    ];

    /** Border radius scale */
    public static array $RADIUS = [
        'none' => 0,
        'sm' => 4,
        'md' => 8,
        'lg' => 12,
        'xl' => 16,
        'full' => 9999,
    ];

    /** Font size scale (in scalable pixels) */
    public static array $FONT_SIZE = [
        'xs' => 12,
        'sm' => 14,
        'md' => 16,
        'lg' => 18,
        'xl' => 24,
        'xxl' => 32,
    ];

    /** Shadow/elevation levels */
    public static array $SHADOW = [
        'sm' => ['web' => '0 1px 2px rgba(0,0,0,0.1)', 'android' => 1, 'ios' => 0.1],
        'md' => ['web' => '0 4px 6px rgba(0,0,0,0.15)', 'android' => 3, 'ios' => 0.15],
        'lg' => ['web' => '0 10px 15px rgba(0,0,0,0.2)', 'android' => 6, 'ios' => 0.2],
        'xl' => ['web' => '0 20px 25px rgba(0,0,0,0.25)', 'android' => 12, 'ios' => 0.25],
    ];

    /** Opacity levels */
    public static array $OPACITY = [
        'disabled' => 0.38,
        'hint' => 0.6,
        'medium' => 0.74,
        'high' => 0.87,
    ];

    /**
     * Resolve a design token to its value.
     * 
     *   DesignTokens::resolve('space-md') → 16
     *   DesignTokens::resolve('radius-lg') → 12
     */
    public static function resolve(string $token): mixed
    {
        $parts = explode('-', $token, 2);
        if (count($parts) !== 2) return null;

        $category = $parts[0];
        $name = $parts[1];

        return match ($category) {
            'space' => self::$SPACE[$name] ?? null,
            'radius' => self::$RADIUS[$name] ?? null,
            'font-size' => self::$FONT_SIZE[$name] ?? null,
            'shadow' => self::$SHADOW[$name] ?? null,
            'opacity' => self::$OPACITY[$name] ?? null,
            default => null,
        };
    }

    /**
     * Generate CSS custom properties for all tokens.
     */
    public static function toCss(): string
    {
        $css = ":root {\n";

        foreach (self::$SPACE as $name => $value) {
            $css .= "  --space-{$name}: {$value}px;\n";
        }
        foreach (self::$RADIUS as $name => $value) {
            $css .= "  --radius-{$name}: {$value}px;\n";
        }
        foreach (self::$FONT_SIZE as $name => $value) {
            $css .= "  --font-size-{$name}: {$value}px;\n";
        }

        // Platform-adaptive shadows for web target
        foreach (self::$SHADOW as $name => $value) {
            $css .= "  --shadow-{$name}: {$value['web']};\n";
        }

        foreach (self::$OPACITY as $name => $value) {
            $css .= "  --opacity-{$name}: {$value};\n";
        }

        $css .= "}\n";
        return $css;
    }

    /**
     * Register custom tokens.
     */
    public static function register(string $category, string $name, mixed $value): void
    {
        match ($category) {
            'space' => self::$SPACE[$name] = $value,
            'radius' => self::$RADIUS[$name] = $value,
            'font-size' => self::$FONT_SIZE[$name] = $value,
            'shadow' => self::$SHADOW[$name] = $value,
            'opacity' => self::$OPACITY[$name] = $value,
            default => null,
        };
    }
}
