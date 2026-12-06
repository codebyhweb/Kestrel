<?php

namespace Kestrel\App;

use Kestrel\Component;
use Kestrel\App\Theme;
use Kestrel\App\Router;

/**
 * App Component — the root of every Kestrel application.
 * 
 * Every application has exactly one App.
 * It controls theme, navigation, localization, modules, and lifecycle.
 * 
 *   <App>
 *       <Router/>
 *   </App>
 */
class App extends Component
{
    /** Current theme instance */
    private static ?Theme $theme = null;

    /** Registered modules */
    private static array $modules = [];

    /** App config */
    private static array $config = [];

    public function mount(): void
    {
        // Initialize theme
        if (self::$theme === null) {
            self::$theme = new Theme();
        }
    }

    /**
     * Set the application theme.
     */
    public static function theme(Theme $theme): void
    {
        self::$theme = $theme;
    }

    /**
     * Get the current theme.
     */
    public static function currentTheme(): Theme
    {
        return self::$theme ??= new Theme();
    }

    /**
     * Register a module.
     */
    public static function module(string $name, array $config = []): void
    {
        self::$modules[$name] = $config;
    }

    /**
     * Get registered modules.
     */
    public static function modules(): array
    {
        return self::$modules;
    }

    /**
     * Set app config.
     */
    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    /**
     * Get a config value.
     */
    public static function config(string $key, mixed $default = null): mixed
    {
        return self::$config[$key] ?? $default;
    }

    public function render(): string
    {
        $children = '';
        foreach ($this->children as $child) {
            $children .= $child->render();
        }
        return '<div id="kestrel-app" data-kestrel-theme="' . (self::$theme?->mode() ?? 'light') . '">' . $children . '</div>';
    }
}
