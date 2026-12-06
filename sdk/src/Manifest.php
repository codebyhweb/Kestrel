<?php

namespace Kestrel;

/**
 * Kestrel Manifest — the typed wrapper around kestrel.yaml.
 * 
 * kestrel.yaml is the Application Manifest — the single authoritative description
 * of the entire Kestrel application. This class provides typed access to every
 * section, with sensible defaults and validation.
 * 
 * Usage:
 *   $manifest = Manifest::load(__DIR__);
 *   $manifest->name();              // "My App"
 *   $manifest->version();           // "1.0.0"
 *   $manifest->hasModule('camera'); // true
 *   $manifest->runtime('hot_reload'); // true
 * 
 * All sections are optional — Kestrel works with zero configuration.
 * But when you define it, this is the single source of truth.
 */
class Manifest
{
    private array $data;
    private string $path;
    private array $errors = [];

    private function __construct(array $data, string $path)
    {
        $this->data = $data;
        $this->path = $path;
        $this->validate();
    }

    // ──────────────────────────────────────────────
    // Loading
    // ──────────────────────────────────────────────

    /**
     * Load the manifest from a project directory.
     */
    public static function load(string $projectPath = null): self
    {
        // The framework lives in the SDK/org, not at a fixed distance from the
        // app — resolve the app root from the working directory (set explicitly
        // by entry points like main.vx).
        $projectPath = $projectPath ?? getcwd();
        $path = $projectPath . '/kestrel.yaml';

        if (file_exists($path)) {
            $config = Config::load($projectPath);
            return new self($config->all(), $path);
        }

        return new self([], '');
    }

    /**
     * Create from an in-memory array (for testing).
     */
    public static function fromArray(array $data): self
    {
        return new self($data, '');
    }

    // ──────────────────────────────────────────────
    // Validation
    // ──────────────────────────────────────────────

    /**
     * Validate the manifest structure.
     */
    private function validate(): void
    {
        // Validate app section
        if (isset($this->data['app'])) {
            $app = $this->data['app'];
            if (isset($app['id']) && !preg_match('/^[a-zA-Z][a-zA-Z0-9]*(\.[a-zA-Z][a-zA-Z0-9]*)+$/', $app['id'])) {
                $this->errors[] = "app.id '{$app['id']}' is not a valid reverse-domain identifier";
            }
            if (isset($app['version']) && !preg_match('/^\d+\.\d+\.\d+$/', $app['version'])) {
                $this->errors[] = "app.version '{$app['version']}' is not a valid semver string";
            }
        }

        // Validate platforms
        if (isset($this->data['platforms'])) {
            $valid = ['android', 'ios', 'windows', 'linux', 'macos', 'web'];
            foreach ($this->data['platforms'] as $p) {
                if (!in_array($p, $valid)) {
                    $this->errors[] = "Unknown platform '{$p}'";
                }
            }
        }

        // Validate locales — at least en should be present
        if (isset($this->data['locales']) && empty($this->data['locales'])) {
            $this->errors[] = 'locales must include at least one locale';
        }
    }

    /**
     * Get validation errors.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Check if the manifest is valid.
     */
    public function isValid(): bool
    {
        return empty($this->errors);
    }

    // ──────────────────────────────────────────────
    // Accessors
    // ──────────────────────────────────────────────

    /**
     * Get the path to the manifest file.
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Get all raw data.
     */
    public function all(): array
    {
        return $this->data;
    }

    /**
     * Get a raw value using dot notation (delegates to Config compat).
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $current = $this->data;

        foreach ($keys as $k) {
            if (!is_array($current) || !array_key_exists($k, $current)) {
                return $default;
            }
            $current = $current[$k];
        }

        return $current;
    }

    // ──────────────────────────────────────────────
    // App Identity
    // ──────────────────────────────────────────────

    /**
     * The display name of the application.
     */
    public function name(): string
    {
        return $this->data['app']['name'] ?? 'Kestrel App';
    }

    /**
     * The reverse-domain package identifier.
     */
    public function id(): string
    {
        return $this->data['app']['id'] ?? 'com.kestrel.example';
    }

    /**
     * The semantic version string.
     */
    public function version(): string
    {
        return $this->data['app']['version'] ?? '0.1.0';
    }

    /**
     * The build number (integer).
     */
    public function build(): int
    {
        return $this->data['app']['build'] ?? 1;
    }

    /**
     * The full version string for display (e.g. "1.0.0 (42)").
     */
    public function displayVersion(): string
    {
        return $this->version() . ' (' . $this->build() . ')';
    }

    /**
     * The app description.
     */
    public function description(): string
    {
        return $this->data['app']['description'] ?? '';
    }

    // ──────────────────────────────────────────────
    // Entry Points
    // ──────────────────────────────────────────────

    /**
     * The main entry file.
     */
    public function entryMain(): string
    {
        return $this->data['entry']['main'] ?? 'main.vx';
    }

    /**
     * The routes file.
     */
    public function entryRoutes(): string
    {
        return $this->data['entry']['routes'] ?? 'route.vx';
    }

    // ──────────────────────────────────────────────
    // Platforms
    // ──────────────────────────────────────────────

    /**
     * The list of target platforms.
     */
    public function platforms(): array
    {
        return $this->data['platforms'] ?? ['web'];
    }

    /**
     * Check if a platform is targeted.
     */
    public function hasPlatform(string $platform): bool
    {
        return in_array($platform, $this->platforms(), true);
    }

    // ──────────────────────────────────────────────
    // Runtime
    // ──────────────────────────────────────────────

    /**
     * Get a runtime setting.
     */
    public function runtime(string $key, mixed $default = null): mixed
    {
        return $this->data['runtime'][$key] ?? $default;
    }

    /**
     * Check if hot reload is enabled.
     */
    public function isHotReloadEnabled(): bool
    {
        return $this->data['runtime']['hot_reload'] ?? true;
    }

    /**
     * Check if caching is enabled.
     */
    public function isCacheEnabled(): bool
    {
        return $this->data['runtime']['cache'] ?? true;
    }

    /**
     * Check if the inspector is enabled.
     */
    public function isInspectorEnabled(): bool
    {
        return $this->data['runtime']['inspector'] ?? true;
    }

    /**
     * Check if the app is in production mode.
     */
    public function isProduction(): bool
    {
        return $this->data['runtime']['production'] ?? false;
    }

    // ──────────────────────────────────────────────
    // Theme
    // ──────────────────────────────────────────────

    /**
     * Get the primary theme color.
     */
    public function themePrimary(): string
    {
        return $this->data['theme']['primary'] ?? '#3B82F6';
    }

    /**
     * Get the danger/error theme color.
     */
    public function themeDanger(): string
    {
        return $this->data['theme']['danger'] ?? '#EF4444';
    }

    /**
     * Check if dark mode is enabled by default.
     */
    public function isDarkMode(): bool
    {
        return $this->data['theme']['dark'] ?? false;
    }

    /**
     * Get the default border radius token.
     */
    public function themeRadius(): string
    {
        $valid = ['none', 'sm', 'md', 'lg', 'xl', 'full'];
        $radius = $this->data['theme']['radius'] ?? 'md';
        return in_array($radius, $valid, true) ? $radius : 'md';
    }

    // ──────────────────────────────────────────────
    // Modules
    // ──────────────────────────────────────────────

    /**
     * Get all enabled modules.
     */
    public function enabledModules(): array
    {
        $modules = $this->data['modules'] ?? [];
        return array_keys(array_filter($modules, fn($v) => $v === true));
    }

    /**
     * Check if a module is enabled.
     */
    public function hasModule(string $name): bool
    {
        return ($this->data['modules'][$name] ?? false) === true;
    }

    // ──────────────────────────────────────────────
    // Assets
    // ──────────────────────────────────────────────

    /**
     * Get all asset directories.
     */
    public function assetDirs(): array
    {
        return $this->data['assets'] ?? [];
    }

    // ──────────────────────────────────────────────
    // Permissions
    // ──────────────────────────────────────────────

    /**
     * Get all permission names.
     */
    public function permissions(): array
    {
        return array_keys($this->data['permissions'] ?? []);
    }

    /**
     * Get the description for a permission.
     */
    public function permissionDescription(string $name): string
    {
        return $this->data['permissions'][$name] ?? '';
    }

    /**
     * Check if a permission is declared.
     */
    public function hasPermission(string $name): bool
    {
        return array_key_exists($name, $this->data['permissions'] ?? []);
    }

    // ──────────────────────────────────────────────
    // Environment
    // ──────────────────────────────────────────────

    /**
     * Get an environment variable from the manifest.
     */
    public function environment(string $key, mixed $default = null): mixed
    {
        return $this->data['environment'][$key] ?? $default;
    }

    /**
     * Get all environment variables.
     */
    public function environmentAll(): array
    {
        return $this->data['environment'] ?? [];
    }

    /**
     * Get the app mode.
     */
    public function mode(): string
    {
        return $this->data['environment']['mode'] ?? 'development';
    }

    // ──────────────────────────────────────────────
    // Splash Screen
    // ──────────────────────────────────────────────

    /**
     * Get the splash screen image path.
     */
    public function splashImage(): string
    {
        return $this->data['splash']['image'] ?? '';
    }

    /**
     * Get the splash screen background color.
     */
    public function splashBackground(): string
    {
        return $this->data['splash']['background'] ?? '#ffffff';
    }

    // ──────────────────────────────────────────────
    // Icons
    // ──────────────────────────────────────────────

    /**
     * Get the adaptive icon source path.
     */
    public function iconSource(): string
    {
        return $this->data['icons']['adaptive'] ?? '';
    }

    // ──────────────────────────────────────────────
    // Build Profiles
    // ──────────────────────────────────────────────

    /**
     * Get a build profile configuration.
     */
    public function buildProfile(string $name): array
    {
        return $this->data['build'][$name] ?? [];
    }

    /**
     * Get all build profiles.
     */
    public function buildProfiles(): array
    {
        return $this->data['build'] ?? [];
    }

    /**
     * Get the current build profile (based on environment).
     */
    public function currentBuildProfile(): array
    {
        $mode = $this->mode();
        return $this->buildProfile($mode) ?: $this->buildProfile('development') ?: [];
    }

    /**
     * Check if optimization is enabled for the current build.
     */
    public function isOptimized(): bool
    {
        return $this->currentBuildProfile()['optimize'] ?? false;
    }

    /**
     * Check if minification is enabled for the current build.
     */
    public function isMinified(): bool
    {
        return $this->currentBuildProfile()['minify'] ?? false;
    }

    /**
     * Check if debug mode is enabled for the current build.
     */
    public function isDebug(): bool
    {
        return $this->currentBuildProfile()['debug'] ?? true;
    }

    // ──────────────────────────────────────────────
    // Deep Links
    // ──────────────────────────────────────────────

    /**
     * Get all deep link schemes.
     */
    public function links(): array
    {
        return $this->data['links'] ?? [];
    }

    // ──────────────────────────────────────────────
    // Locales
    // ──────────────────────────────────────────────

    /**
     * Get all supported locales.
     */
    public function locales(): array
    {
        return $this->data['locales'] ?? ['en'];
    }

    /**
     * Get the default locale (first in the list).
     */
    public function defaultLocale(): string
    {
        $locales = $this->locales();
        return $locales[0] ?? 'en';
    }

    /**
     * Check if a locale is supported.
     */
    public function hasLocale(string $locale): bool
    {
        return in_array($locale, $this->locales(), true);
    }

    // ──────────────────────────────────────────────
    // AI
    // ──────────────────────────────────────────────

    /**
     * Check if AI features are enabled.
     */
    public function isAiEnabled(): bool
    {
        return $this->data['ai']['enabled'] ?? false;
    }

    // ──────────────────────────────────────────────
    // Convenience
    // ──────────────────────────────────────────────

    /**
     * Export the manifest as a JSON-serializable array for the DevTools.
     */
    public function export(): array
    {
        return [
            'app' => [
                'name' => $this->name(),
                'id' => $this->id(),
                'version' => $this->version(),
                'build' => $this->build(),
                'displayVersion' => $this->displayVersion(),
            ],
            'platforms' => $this->platforms(),
            'runtime' => [
                'hot_reload' => $this->isHotReloadEnabled(),
                'cache' => $this->isCacheEnabled(),
                'inspector' => $this->isInspectorEnabled(),
                'production' => $this->isProduction(),
            ],
            'theme' => [
                'primary' => $this->themePrimary(),
                'dark' => $this->isDarkMode(),
                'radius' => $this->themeRadius(),
            ],
            'modules' => $this->enabledModules(),
            'permissions' => $this->permissions(),
            'links' => $this->links(),
            'locales' => $this->locales(),
            'ai' => $this->isAiEnabled(),
        ];
    }
}
