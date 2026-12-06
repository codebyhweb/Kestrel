<?php

namespace Vexo\Native\Bridge;

/**
 * Module Manager — discovers, validates, and manages Vexo modules.
 * 
 *   vexo add camera     ← ModuleManager::install('camera')
 *   vexo list           ← ModuleManager::discover()
 * 
 * Modules are organized by level:
 *   - Core:     Built into Vexo (Camera, Storage, HTTP, etc.)
 *   - Partner:  Maintained with partners (Stripe, Firebase, etc.)
 *   - Community: Built by anyone
 */
class ModuleManager
{
    /**
     * Core modules built into Vexo.
     * These are always available — no installation needed.
     */
    const CORE_MODULES = [
        'camera' => 'Vexo\\Native\\Camera',
        'storage' => 'Vexo\\Native\\Storage',
        'http' => 'Vexo\\Native\\Http',
        'location' => 'Vexo\\Native\\Location',
        'notification' => 'Vexo\\Native\\Notification',
        'clipboard' => 'Vexo\\Native\\Clipboard',
        'contacts' => 'Vexo\\Native\\Modules\\Contacts',
        'bluetooth' => 'Vexo\\Native\\Modules\\Bluetooth',
        'wifi' => 'Vexo\\Native\\Modules\\Wifi',
        'nfc' => 'Vexo\\Native\\Modules\\Nfc',
        'biometric' => 'Vexo\\Native\\Modules\\Biometric',
        'scanner' => 'Vexo\\Native\\Modules\\Scanner',
        'filepicker' => 'Vexo\\Native\\Modules\\FilePicker',
        'share' => 'Vexo\\Native\\Modules\\Share',
        'audio' => 'Vexo\\Native\\Modules\\Audio',
        'video' => 'Vexo\\Native\\Modules\\Video',
        'permission' => 'Vexo\\Native\\Modules\\Permission',
    ];

    /**
     * Discover all available modules.
     * 
     * @param bool $includeCore Whether to include core modules
     * @return array [moduleName => ['class' => ..., 'level' => ..., 'description' => ...]]
     */
    public static function discover(bool $includeCore = true): array
    {
        $modules = [];

        if ($includeCore) {
            foreach (self::CORE_MODULES as $name => $class) {
                if (class_exists($class)) {
                    $modules[$name] = [
                        'class' => $class,
                        'level' => Module::LEVEL_CORE,
                        'description' => defined("{$class}::DESCRIPTION") ? $class::DESCRIPTION : '',
                        'installed' => true,
                    ];
                }
            }
        }

        // Discover partner modules from vendor/
        $partnerModules = self::scanVendorModules(Module::LEVEL_PARTNER);
        foreach ($partnerModules as $name => $info) {
            if (!isset($modules[$name])) {
                $modules[$name] = $info;
            }
        }

        // Discover community modules from vendor/
        $communityModules = self::scanVendorModules(Module::LEVEL_COMMUNITY);
        foreach ($communityModules as $name => $info) {
            if (!isset($modules[$name])) {
                $modules[$name] = $info;
            }
        }

        return $modules;
    }

    /**
     * Install a module.
     * 
     *   vexo add camera    → already core, no action needed
     *   vexo add stripe    → composer require vexo/stripe
     *   vexo add firebase  → composer require vexo/firebase
     */
    public static function install(string $moduleName): string
    {
        // Check if it's a core module
        if (isset(self::CORE_MODULES[$moduleName])) {
            return "✓ '{$moduleName}' is a core module — already available.";
        }

        // For partner/community modules, run composer require
        $package = "vexo/{$moduleName}";
        $output = shell_exec("composer require {$package} 2>&1");

        if ($output === null) {
            return "⚠ Could not install '{$moduleName}'. Try: composer require {$package}";
        }

        return "✓ Installed '{$moduleName}'. You can now use \\{$moduleName}::...";
    }

    /**
     * Check if a module is installed.
     */
    public static function isInstalled(string $moduleName): bool
    {
        if (isset(self::CORE_MODULES[$moduleName])) {
            return true;
        }

        $class = self::CORE_MODULES[$moduleName] ?? "Vexo\\Native\\Modules\\" . ucfirst($moduleName);
        return class_exists($class);
    }

    /**
     * Get module info by name.
     */
    public static function info(string $moduleName): ?array
    {
        $modules = self::discover();
        return $modules[$moduleName] ?? null;
    }

    /**
     * Scan vendor directory for installed module packages.
     */
    private static function scanVendorModules(string $level): array
    {
        $modules = [];
        $vendorDir = dirname(__DIR__, 4) . '/vendor/vexo';

        if (!is_dir($vendorDir)) return $modules;

        $items = scandir($vendorDir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;

            $moduleClass = "Vexo\\{$item}\\{$item}";
            if (class_exists($moduleClass)) {
                $modules[$item] = [
                    'class' => $moduleClass,
                    'level' => $level,
                    'description' => defined("{$moduleClass}::DESCRIPTION") ? $moduleClass::DESCRIPTION : '',
                    'installed' => true,
                ];
            }
        }

        return $modules;
    }
}
