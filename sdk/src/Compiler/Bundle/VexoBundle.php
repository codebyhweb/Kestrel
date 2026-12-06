<?php

namespace Kestrel\Compiler\Bundle;

/**
 * Kestrel Bundle (.vxb) — the portable compilation target.
 * 
 * Every .vx component is compiled into a .vxb bundle.
 * Platform renderers consume .vxb files to produce native UI.
 * 
 *   .vx  →  Compiler  →  .vxb  →  Platform Renderer  →  Native App
 * 
 * The bundle contains:
 *   - Compiled component graph
 *   - Assets (images, fonts, icons)
 *   - Styles
 *   - Metadata
 *   - Dependency map
 *   - Kestrel IR (Intermediate Representation)
 * 
 * Build once, deploy to any platform.
 */
class KestrelBundle
{
    const MAGIC = 'VXBB';
    const VERSION = 1;

    /** Bundle metadata */
    public array $metadata = [];

    /** Compiled components: [name => CompiledData] */
    public array $components = [];

    /** Asset manifest: [path => hash] */
    public array $assets = [];

    /** Global styles */
    public string $styles = '';

    /** Dependency graph: [componentName => [dependencyName, ...]] */
    public array $dependencyGraph = [];

    /** Kestrel IR tree */
    public array $irTree = [];

    /** Bundle creation time */
    public int $createdAt;

    /** Source hashes for incremental compilation */
    public array $sourceHashes = [];

    public function __construct()
    {
        $this->createdAt = time();
    }

    /**
     * Add a compiled component to the bundle.
     */
    public function addComponent(string $name, array $data): void
    {
        $this->components[$name] = $data;
    }

    /**
     * Add an asset to the bundle.
     */
    public function addAsset(string $path, string $content): void
    {
        $this->assets[$path] = md5($content);
    }

    /**
     * Add a dependency relationship.
     */
    public function addDependency(string $component, string $dependsOn): void
    {
        $this->dependencyGraph[$component][] = $dependsOn;
    }

    /**
     * Serialize the bundle to a string.
     */
    public function serialize(): string
    {
        $data = [
            'magic' => self::MAGIC,
            'version' => self::VERSION,
            'createdAt' => $this->createdAt,
            'metadata' => $this->metadata,
            'components' => $this->components,
            'assets' => $this->assets,
            'styles' => $this->styles,
            'dependencyGraph' => $this->dependencyGraph,
            'irTree' => $this->irTree,
            'sourceHashes' => $this->sourceHashes,
        ];

        return serialize($data);
    }

    /**
     * Deserialize a bundle from a string.
     */
    public static function deserialize(string $data): ?self
    {
        $unserialized = unserialize($data);
        if (!$unserialized || ($unserialized['magic'] ?? '') !== self::MAGIC) {
            return null;
        }

        $bundle = new self();
        $bundle->createdAt = $unserialized['createdAt'] ?? time();
        $bundle->metadata = $unserialized['metadata'] ?? [];
        $bundle->components = $unserialized['components'] ?? [];
        $bundle->assets = $unserialized['assets'] ?? [];
        $bundle->styles = $unserialized['styles'] ?? '';
        $bundle->dependencyGraph = $unserialized['dependencyGraph'] ?? [];
        $bundle->irTree = $unserialized['irTree'] ?? [];
        $bundle->sourceHashes = $unserialized['sourceHashes'] ?? [];

        return $bundle;
    }

    /**
     * Write the bundle to a .vxb file.
     */
    public function write(string $path): void
    {
        $data = $this->serialize();
        file_put_contents($path, $data);
    }

    /**
     * Load a bundle from a .vxb file.
     */
    public static function read(string $path): ?self
    {
        if (!file_exists($path)) return null;
        $data = file_get_contents($path);
        return self::deserialize($data);
    }

    /**
     * Get the bundle size in bytes.
     */
    public function size(): int
    {
        return strlen($this->serialize());
    }

    /**
     * Get a summary of the bundle.
     */
    public function summary(): array
    {
        return [
            'components' => count($this->components),
            'assets' => count($this->assets),
            'dependencies' => count($this->dependencyGraph),
            'size' => $this->size(),
            'createdAt' => date('Y-m-d H:i:s', $this->createdAt),
        ];
    }
}
