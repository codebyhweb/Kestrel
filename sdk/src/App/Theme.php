<?php

namespace Kestrel\App;

/**
 * Kestrel Theme System.
 * 
 * Define colors and styles in one place.
 * Dark mode? One line.
 * 
 *   Theme::light([
 *       "primary" => "#2563EB",
 *       "danger" => "#EF4444",
 *   ]);
 * 
 *   Theme::dark([
 *       "primary" => "#60A5FA",
 *       "background" => "#1E1E2E",
 *   ]);
 * 
 * Then in templates:
 *   <button style="background: {{ Theme::get('primary') }}">
 * 
 * Or via CSS classes the compiler generates:
 *   bg-primary  →  background: #2563EB
 *   text-danger →  color: #EF4444
 */
class Theme
{
    /** Light mode colors */
    private array $light = [
        'primary' => '#2563EB',
        'secondary' => '#6B7280',
        'success' => '#10B981',
        'danger' => '#EF4444',
        'warning' => '#F59E0B',
        'info' => '#3B82F6',
        'background' => '#FFFFFF',
        'surface' => '#F9FAFB',
        'text' => '#111827',
        'text-secondary' => '#6B7280',
        'border' => '#E5E7EB',
    ];

    /** Dark mode colors */
    private array $dark = [
        'primary' => '#60A5FA',
        'secondary' => '#9CA3AF',
        'success' => '#34D399',
        'danger' => '#F87171',
        'warning' => '#FBBF24',
        'info' => '#60A5FA',
        'background' => '#0F172A',
        'surface' => '#1E293B',
        'text' => '#F1F5F9',
        'text-secondary' => '#94A3B8',
        'border' => '#334155',
    ];

    /** Current mode */
    private string $mode = 'light';

    /**
     * Configure light theme colors.
     */
    public static function light(array $colors): void
    {
        $instance = App::currentTheme();
        $instance->light = array_merge($instance->light, $colors);
    }

    /**
     * Configure dark theme colors.
     */
    public static function dark(array $colors): void
    {
        $instance = App::currentTheme();
        $instance->dark = array_merge($instance->dark, $colors);
    }

    /**
     * Switch to dark mode.
     */
    public static function setDark(): void
    {
        App::currentTheme()->mode = 'dark';
    }

    /**
     * Switch to light mode.
     */
    public static function setLight(): void
    {
        App::currentTheme()->mode = 'light';
    }

    /**
     * Get a theme color for the current mode.
     * 
     *   Theme::get('primary') → "#2563EB"
     */
    public static function get(string $key): string
    {
        $instance = App::currentTheme();
        $palette = $instance->mode === 'dark' ? $instance->dark : $instance->light;
        return $palette[$key] ?? '#000000';
    }

    /**
     * Get the current mode.
     */
    public function mode(): string
    {
        return $this->mode;
    }

    /**
     * Generate CSS custom properties for the current theme.
     */
    public static function toCss(): string
    {
        $instance = App::currentTheme();
        $lightCss = '';
        $darkCss = '';

        foreach ($instance->light as $key => $value) {
            $var = '--vx-' . str_replace('_', '-', $key);
            $lightCss .= "  {$var}: {$value};\n";
        }

        foreach ($instance->dark as $key => $value) {
            $var = '--vx-' . str_replace('_', '-', $key);
            $darkCss .= "  {$var}: {$value};\n";
        }

        return <<<CSS
:root {
{$lightCss}
}

[data-kestrel-theme="dark"] {
{$darkCss}
}
CSS;
    }

    /**
     * Generate utility classes for the theme.
     */
    public static function toUtilityClasses(): string
    {
        $css = '';
        $instance = App::currentTheme();

        foreach (['light', 'dark'] as $mode) {
            $palette = $mode === 'light' ? $instance->light : $instance->dark;
            $prefix = $mode === 'dark' ? '[data-kestrel-theme="dark"] ' : '';

            foreach ($palette as $key => $value) {
                $css .= "{$prefix}.bg-{$key} { background: {$value}; }\n";
                $css .= "{$prefix}.text-{$key} { color: {$value}; }\n";
                $css .= "{$prefix}.border-{$key} { border-color: {$value}; }\n";
            }
        }

        return $css;
    }
}
