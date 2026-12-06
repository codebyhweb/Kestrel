<?php

namespace Kestrel\Kernel;

/**
 * Kestrel Kernel — ModuleLoader.
 * 
 * Loads Kestrel modules at runtime. Modules are discoverable in `.vxm`
 * or via the Hub. Module loading is dynamic and does not require a restart
 * during development.
 */
class ModuleLoader
{
    private Kernel $kernel;
    private array $loaded = [];

    public function __construct(Kernel $kernel)
    {
        $this->kernel = $kernel;
    }

    /**
     * Load a module by name.
     */
    public function load(string $name): bool
    {
        if (isset($this->loaded[$name])) return true;

        $modulePath = dirname(__DIR__, 3) . '/modules/' . $name . '.vxm';
        if (!file_exists($modulePath)) {
            // Try hub registry
            // For now, fail gracefully
            return false;
        }

        $payload = unserialize(file_get_contents($modulePath));
        if (!is_array($payload)) return false;

        // Register services or native adapters provided by the module
        // e.g. Camera module may register 'camera' service
        $this->loaded[$name] = $payload;

        return true;
    }

    /**
     * Check if a module is loaded.
     */
    public function isLoaded(string $name): bool
    {
        return isset($this->loaded[$name]);
    }

    /**
     * Get loaded module meta.
     */
    public function get(string $name): ?array
    {
        return $this->loaded[$name] ?? null;
    }

    /**
     * Get all loaded modules.
     */
    public function all(): array
    {
        return $this->loaded;
    }
}
