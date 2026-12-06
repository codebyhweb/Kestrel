<?php

namespace Kestrel\Support;

use Kestrel\App\Theme as AppTheme;

/**
 * VSL: Theme — theme token facade.
 * 
 *   Theme::primary()
 *   Theme::danger()
 *   Theme::get('background')
 *   Theme::isDark()
 * 
 * Reads from the active Theme (vexo.yaml defaults).
 */
class Theme
{
    public static function get(string $key): string
    {
        return AppTheme::get($key);
    }

    public static function primary(): string
    {
        return AppTheme::get('primary');
    }

    public static function danger(): string
    {
        return AppTheme::get('danger');
    }

    public static function success(): string
    {
        return AppTheme::get('success');
    }

    public static function background(): string
    {
        return AppTheme::get('background');
    }

    public static function text(): string
    {
        return AppTheme::get('text');
    }

    public static function isDark(): bool
    {
        try {
            return \Kestrel\App\App::currentTheme()->mode() === 'dark';
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function token(string $name): mixed
    {
        return match ($name) {
            'color.primary' => self::primary(),
            'color.danger' => self::danger(),
            'color.success' => self::success(),
            'color.background' => self::background(),
            'color.text' => self::text(),
            default => AppTheme::get($name),
        };
    }
}
