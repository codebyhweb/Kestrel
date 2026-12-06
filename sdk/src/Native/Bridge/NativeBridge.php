<?php

namespace Kestrel\Native\Bridge;

/**
 * Kestrel Native Bridge — the single gateway to all platform features.
 * 
 * Every native call flows through this bridge:
 * 
 *   Camera::capture()
 *     → NativeBridge::call('camera', 'capture', [])
 *       → PlatformDetector::current() → 'android'
 *       → AndroidCamera::capture()
 * 
 * The developer writes ONE API.
 * The bridge handles platform routing.
 */
class NativeBridge
{
    /**
     * Registered module implementations: [moduleName => [platform => className]]
     */
    private static array $implementations = [];

    /**
     * Call a native module method.
     * 
     * @param string $module  Module name (e.g., 'camera', 'storage')
     * @param string $method  Method name (e.g., 'capture', 'put')
     * @param array  $params  Method parameters
     * @return mixed
     */
    public static function call(string $module, string $method, array $params = []): mixed
    {
        $platform = PlatformDetector::current();
        $impl = self::resolve($module, $platform);

        if ($impl === null) {
            // Fallback: try the module class directly (for static calls)
            $className = self::moduleClassName($module);
            if (class_exists($className) && method_exists($className, $method)) {
                return $className::$method(...$params);
            }

            throw new \RuntimeException(
                "[Kestrel] Module '{$module}' has no implementation for platform '{$platform}'. " .
                "Install it: kestrel add {$module}"
            );
        }

        return $impl::$method(...$params);
    }

    /**
     * Resolve the implementation class for a module on a given platform.
     */
    private static function resolve(string $module, string $platform): ?string
    {
        // Check registered implementations
        if (isset(self::$implementations[$module][$platform])) {
            $class = self::$implementations[$module][$platform];
            if (class_exists($class)) {
                return $class;
            }
        }

        // Check for a module-specific implementation
        $baseClass = self::moduleClassName($module);
        if ($baseClass && class_exists($baseClass)) {
            // Check for a getImplementation method
            if (method_exists($baseClass, 'getImplementation')) {
                return $baseClass::getImplementation($platform);
            }
        }

        return null;
    }

    /**
     * Register a module implementation for a platform.
     * 
     * Called by modules during initialization.
     * 
     * @param string $module    Module name (e.g., 'camera')
     * @param string $platform  Platform name (e.g., 'android')
     * @param string $class     Fully qualified class name
     */
    public static function register(string $module, string $platform, string $class): void
    {
        self::$implementations[$module][$platform] = $class;
    }

    /**
     * Check if a module is available for the current platform.
     */
    public static function available(string $module): bool
    {
        $platform = PlatformDetector::current();
        return self::resolve($module, $platform) !== null;
    }

    /**
     * Get all registered modules.
     */
    public static function getModules(): array
    {
        return array_keys(self::$implementations);
    }

    /**
     * Get the base module class name from a module name.
     */
    private static function moduleClassName(string $module): string
    {
        $class = ucfirst($module);
        $full = "Kestrel\\Native\\{$class}";
        return class_exists($full) ? $full : "Kestrel\\Native\\Modules\\{$class}";
    }
}
