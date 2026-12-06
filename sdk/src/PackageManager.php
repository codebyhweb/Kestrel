<?php

namespace Kestrel;

/**
 * Kestrel Package Manager — Principle #9.
 * 
 * "Packages should also be Components."
 * 
 *   composer require kestrel/charts
 * 
 * Then in any .vx file:
 * 
 *   <Chart :data="$sales" />
 * 
 * Packages register component namespaces that the compiler discovers.
 */
class PackageManager
{
    /**
     * Registered package component paths.
     * ['Vendor\\Package' => '/path/to/vendor/package/components']
     */
    private static array $packages = [];

    /**
     * Registered component namespace aliases.
     * ['Chart' => 'Kestrel\\Packages\\Charts\\Chart']
     */
    private static array $aliases = [];

    /**
     * Register a package's components.
     * Called by the package's composer.json autoload or installer.
     * 
     * @param string $vendor   Vendor name (e.g., 'kestrel/charts')
     * @param string $namespace PHP namespace for components
     * @param string $path     Path to the package's components directory
     */
    public static function register(string $vendor, string $namespace, string $path): void
    {
        self::$packages[$vendor] = [
            'namespace' => $namespace,
            'path' => $path,
        ];

        // Register individual component aliases
        if (is_dir($path)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->getExtension() === 'vx' || $file->getExtension() === 'kestrel') {
                    $name = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                    $subPath = $iterator->getSubPathname();
                    $subPath = pathinfo($subPath, PATHINFO_FILENAME);

                    // Build the full namespace path
                    $relative = str_replace('/', '\\', dirname($subPath));
                    $fullClass = $namespace . ($relative ? '\\' . $relative : '') . '\\' . $name;

                    self::$aliases[$name] = $fullClass;
                }
            }
        }
    }

    /**
     * Resolve a component name to its fully qualified class name.
     * Checks registered packages first, then falls back to app components.
     * 
     * @param string $name          Component name (e.g., 'Chart')
     * @param string $appNamespace  App component namespace (e.g., 'Kestrel\\Components')
     * @return string|null          Fully qualified class name or null
     */
    public static function resolve(string $name, string $appNamespace = 'Kestrel\\Components'): ?string
    {
        // Check package aliases first
        if (isset(self::$aliases[$name])) {
            return self::$aliases[$name];
        }

        // Check app namespace
        $appClass = $appNamespace . '\\' . $name;
        if (class_exists($appClass)) {
            return $appClass;
        }

        return null;
    }

    /**
     * Scan all registered packages and return their component manifests.
     */
    public static function scanPackages(): array
    {
        $manifest = [];

        foreach (self::$packages as $vendor => $info) {
            $manifest[$vendor] = [
                'namespace' => $info['namespace'],
                'components' => [],
            ];

            if (!is_dir($info['path'])) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($info['path'], \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->getExtension() === 'vx' || $file->getExtension() === 'kestrel') {
                    $name = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                    $manifest[$vendor]['components'][] = $name;
                }
            }
        }

        return $manifest;
    }

    /**
     * Get all registered package names.
     */
    public static function packages(): array
    {
        return array_keys(self::$packages);
    }

    /**
     * Check if a component name is provided by a package.
     */
    public static function isPackageComponent(string $name): bool
    {
        return isset(self::$aliases[$name]);
    }

    /**
     * Get all registered aliases.
     */
    public static function aliases(): array
    {
        return self::$aliases;
    }
}
