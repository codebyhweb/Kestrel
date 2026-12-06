<?php

namespace Kestrel\Kernel;

/**
 * Kestrel Kernel — BundleLoader.
 * 
 * Reads a .vxb bundle and builds the in-memory representation:
 *   - Component tree (compiled IR)
 *   - Asset registry (images, fonts, icons)
 *   - Route table
 *   - Module dependencies
 *   - Metadata (version, permissions, etc.)
 * 
 * The BundleLoader is the first thing the Kernel uses.
 * Without a bundle, the Kernel has nothing to execute.
 * 
 * Usage:
 *   $loader = new BundleLoader('/path/to/app.vxb');
 *   $loader->load();
 *   $routes = $loader->routes();
 *   $components = $loader->components();
 */
class BundleLoader
{
    private string $path;
    private array $data = [];
    private bool $loaded = false;

    /** Magic bytes for .vxb format */
    private const MAGIC = 'VXBB';
    private const VERSION = 1;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    /**
     * Load and parse the .vxb bundle.
     */
    public function load(): void
    {
        if (!file_exists($this->path)) {
            throw new \RuntimeException("Bundle not found: {$this->path}");
        }

        // .vxb uses PHP serialization (fast, native, no deps)
        // Header: 4 bytes magic + 1 byte version
        $raw = file_get_contents($this->path);

        if (strlen($raw) < 5) {
            throw new \RuntimeException("Invalid bundle: too small");
        }

        $magic = substr($raw, 0, 4);
        $version = ord(substr($raw, 4, 1));

        if ($magic !== self::MAGIC) {
            throw new \RuntimeException("Invalid bundle: bad magic bytes");
        }

        if ($version > self::VERSION) {
            throw new \RuntimeException("Bundle version {$version} is newer than Kernel version " . self::VERSION);
        }

        $payload = substr($raw, 5);
        $this->data = unserialize($payload);

        if (!is_array($this->data)) {
            throw new \RuntimeException("Invalid bundle: corrupt payload");
        }

        $this->loaded = true;
    }

    /**
     * Check if the bundle is loaded.
     */
    public function isLoaded(): bool
    {
        return $this->loaded;
    }

    /**
     * Get the bundle path.
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Get bundle metadata.
     */
    public function metadata(): array
    {
        return $this->data['metadata'] ?? [];
    }

    /**
     * Get the app version from the bundle.
     */
    public function version(): string
    {
        return $this->data['metadata']['version'] ?? '0.0.0';
    }

    /**
     * Get registered routes from the bundle.
     * 
     * Returns: ['/' => 'Home', '/profile' => 'Profile', ...]
     */
    public function routes(): array
    {
        return $this->data['routes'] ?? [];
    }

    /**
     * Get all compiled components from the bundle.
     * 
     * Returns: ['Home' => CompiledComponentData, ...]
     */
    public function components(): array
    {
        return $this->data['components'] ?? [];
    }

    /**
     * Get a specific compiled component by name.
     */
    public function component(string $name): ?array
    {
        return $this->data['components'][$name] ?? null;
    }

    /**
     * Get the asset registry.
     * 
     * Returns: ['images/logo.png' => '...', ...]
     */
    public function assets(): array
    {
        return $this->data['assets'] ?? [];
    }

    /**
     * Get module dependencies.
     * 
     * Returns: ['camera', 'http', ...]
     */
    public function modules(): array
    {
        return $this->data['modules'] ?? [];
    }

    /**
     * Get the dependency graph (property → element mappings).
     */
    public function dependencyGraph(): array
    {
        return $this->data['dependencies'] ?? [];
    }

    /**
     * Get the style tree (global styles).
     */
    public function styles(): array
    {
        return $this->data['styles'] ?? [];
    }

    /**
     * Get the permissions declared by the app.
     */
    public function permissions(): array
    {
        return $this->data['permissions'] ?? [];
    }

    /**
     * Get the raw bundle data.
     */
    public function raw(): array
    {
        return $this->data;
    }

    /**
     * Get the number of components in the bundle.
     */
    public function componentCount(): int
    {
        return count($this->data['components'] ?? []);
    }

    /**
     * Get the bundle size in bytes.
     */
    public function size(): int
    {
        return filesize($this->path);
    }
}
