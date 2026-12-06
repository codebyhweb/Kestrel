<?php

namespace Kestrel\Design;

use Kestrel\Native\Bridge\PlatformDetector;

/**
 * Adaptive Theme — applies platform-appropriate design language.
 * 
 * The runtime detects the platform and applies:
 *   Android → Material 3 theme + Roboto
 *   iOS     → Cupertino theme + San Francisco
 *   Windows → Fluent Design + Segoe UI
 *   Linux   → Adwaita + system font
 *   macOS   → Cupertino + San Francisco
 *   Web     → System theme + system font
 * 
 * Without changing your code.
 */
class AdaptiveTheme
{
    /** Platform theme overrides */
    private static array $overrides = [];

    /** Registered custom themes */
    private static array $customThemes = [];

    /**
     * Get the platform-appropriate font stack.
     */
    public static function fontStack(?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();

        return match ($platform) {
            'android' => "'Roboto', system-ui, sans-serif",
            'ios', 'macos' => "-apple-system, 'San Francisco', 'Helvetica Neue', sans-serif",
            'windows' => "'Segoe UI', system-ui, sans-serif",
            'linux' => "'Ubuntu', 'Noto Sans', system-ui, sans-serif",
            default => "system-ui, -apple-system, sans-serif",
        };
    }

    /**
     * Get the platform-appropriate heading font.
     */
    public static function headingFont(?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();
        // On most platforms, headings use the same font with different weight
        return self::fontStack($platform);
    }

    /**
     * Get the platform-appropriate monospace font.
     */
    public static function monoFont(?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();

        return match ($platform) {
            'android' => "'Droid Sans Mono', monospace",
            'ios', 'macos' => "'SF Mono', 'Menlo', monospace",
            'windows' => "'Cascadia Code', 'Consolas', monospace",
            'linux' => "'Ubuntu Mono', 'Noto Sans Mono', monospace",
            default => "'JetBrains Mono', 'Fira Code', monospace",
        };
    }

    /**
     * Get the platform-appropriate border radius for a component type.
     */
    public static function borderRadius(string $component, ?string $platform = null): int
    {
        $platform = $platform ?? PlatformDetector::current();

        return match ($component) {
            'button' => match ($platform) {
                'android' => 20, // Material 3 full-height rounded
                'ios' => 10,     // iOS subtle rounding
                'windows' => 4,  // Fluent subtle
                'linux' => 6,    // GTK standard
                default => 8,
            },
            'card' => match ($platform) {
                'android' => 12,
                'ios' => 10,
                'windows' => 8,
                'linux' => 6,
                default => 12,
            },
            'input' => match ($platform) {
                'android' => 8,  // Material 3 outlined
                'ios' => 6,
                'windows' => 4,
                'linux' => 4,
                default => 8,
            },
            default => 8,
        };
    }

    /**
     * Get platform-appropriate spacing scale.
     */
    public static function spacing(string $level = 'md'): int
    {
        return DesignTokens::$SPACE[$level] ?? 16;
    }

    /**
     * Override platform theme.
     * 
     *   AdaptiveTheme::override('android', 'cupertino'); // Force iOS on Android
     */
    public static function override(string $platform, string $theme): void
    {
        self::$overrides[$platform] = $theme;
    }

    /**
     * Register a custom theme.
     * 
     *   AdaptiveTheme::register('brand', [
     *       'button' => ['border-radius' => 8, 'font-weight' => 600],
     *       'card' => ['border-radius' => 12],
     *   ]);
     */
    public static function register(string $name, array $config): void
    {
        self::$customThemes[$name] = $config;
    }

    /**
     * Generate platform-adaptive CSS.
     */
    public static function toCss(?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();

        // Resolve platform fonts (computed before interpolation — PHP can't
        // parse === or nested ternaries inside {$...} string interpolation)
        $fontSans = match ($platform) {
            'android' => "'Roboto'",
            'ios', 'macos' => "-apple-system, 'San Francisco'",
            'windows' => "'Segoe UI'",
            default => 'system-ui',
        };
        $fontMono = $platform === 'windows' ? "'Cascadia Code'" : "'JetBrains Mono'";

        $buttonRadius = self::borderRadius('button', $platform);
        $cardRadius = self::borderRadius('card', $platform);
        $inputRadius = self::borderRadius('input', $platform);

        return <<<CSS
:root {
    --font-sans: {$fontSans};
    --font-mono: {$fontMono};
    --font-heading: var(--font-sans);
    --button-radius: {$buttonRadius}px;
    --card-radius: {$cardRadius}px;
    --input-radius: {$inputRadius}px;
}
CSS;
    }
}
