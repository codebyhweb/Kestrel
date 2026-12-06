<?php

namespace Kestrel\Kernel;

use Kestrel\Component;

/**
 * Kestrel Kernel — ComponentManager.
 * 
 * Manages the full lifecycle of every component instance:
 * 
 *   create  →  Instantiate from the bundle
 *   mount   →  Attach to the render tree
 *   update  →  Re-render after state change
 *   destroy →  Remove and clean up
 * 
 * Every live component instance is tracked here.
 * No component is created outside the ComponentManager.
 * 
 * Usage:
 *   $cm = $kernel->componentManager();
 *   $home = $cm->create('Home');
 *   $cm->destroy('Home');
 */
class ComponentManager
{
    private Kernel $kernel;

    /** Live component instances: [name => Component] */
    private array $instances = [];

    /** Component metadata from the bundle: [name => [path, deps, ...]] */
    private array $definitions = [];

    /** Creation timestamps: [name => float] */
    private array $createdAt = [];

    /** Mount order stack */
    private array $mountStack = [];

    public function __construct(Kernel $kernel)
    {
        $this->kernel = $kernel;
    }

    /**
     * Load component definitions from the bundle loader.
     */
    public function loadDefinitions(array $definitions): void
    {
        $this->definitions = $definitions;
    }

    /**
     * Create a component instance by name.
     * 
     * Returns the live Component instance.
     */
    public function create(string $name): Component
    {
        // Check if already alive — return existing instance
        if (isset($this->instances[$name])) {
            return $this->instances[$name];
        }

        // Resolve from bundle definitions
        $definition = $this->definitions[$name] ?? null;

        if ($definition && isset($definition['code'])) {
            // Compile-time generated class — eval and instantiate
            if (!class_exists($definition['className'], false)) {
                eval($definition['code']);
            }
            $className = $definition['className'];
            $instance = new $className();
        } else {
            // Runtime fallback — try autoloaded class
            $className = "Kestrel\\Components\\{$name}";
            if (!class_exists($className)) {
                throw new \RuntimeException("Component '{$name}' not found in bundle or autoloader");
            }
            $instance = new $className();
        }

        // Track the instance
        $this->instances[$name] = $instance;
        $this->createdAt[$name] = microtime(true);

        // Wire up the Kernel's reactive systems
        if ($instance instanceof Component) {
            $runtime = $instance->getRuntime();
            if ($runtime) {
                // Register with the EventSystem for cross-component events
                $this->kernel->eventSystem()?->registerComponent($name, $instance);
            }
        }

        return $instance;
    }

    /**
     * Mount a component — attach it to the render tree.
     * 
     * Returns the mount index.
     */
    public function mount(string $name): int
    {
        if (!isset($this->instances[$name])) {
            throw new \RuntimeException("Cannot mount '{$name}': not created");
        }

        $this->mountStack[] = $name;

        $instance = $this->instances[$name];
        if (method_exists($instance, 'mount')) {
            $instance->mount();
        }

        return count($this->mountStack) - 1;
    }

    /**
     * Update a component — trigger re-render after state change.
     */
    public function update(string $name): void
    {
        $instance = $this->instances[$name] ?? null;
        if (!$instance) return;
    }

    /**
     * Destroy a component — remove from render tree and clean up.
     */
    public function destroy(string $name): void
    {
        $instance = $this->instances[$name] ?? null;
        if (!$instance) return;

        // Call lifecycle hook
        if (method_exists($instance, 'destroy')) {
            $instance->destroy();
        }

        // Unregister from EventSystem
        $this->kernel->eventSystem()?->unregisterComponent($name);

        // Remove from mount stack
        $key = array_search($name, $this->mountStack, true);
        if ($key !== false) {
            unset($this->mountStack[$key]);
        }

        // Remove from tracking
        unset($this->instances[$name]);
        unset($this->createdAt[$name]);
    }

    /**
     * Destroy all live components.
     */
    public function destroyAll(): void
    {
        foreach (array_keys($this->instances) as $name) {
            $this->destroy($name);
        }
    }

    /**
     * Get a live component instance by name.
     */
    public function get(string $name): ?Component
    {
        return $this->instances[$name] ?? null;
    }

    /**
     * Check if a component is alive.
     */
    public function isAlive(string $name): bool
    {
        return isset($this->instances[$name]);
    }

    /**
     * Get all live component names.
     */
    public function all(): array
    {
        return array_keys($this->instances);
    }

    /**
     * Get the number of live components.
     */
    public function count(): int
    {
        return count($this->instances);
    }

    /**
     * Get the mount order stack.
     */
    public function mountStack(): array
    {
        return $this->mountStack;
    }

    /**
     * Get component creation timestamps.
     */
    public function createdAt(): array
    {
        return $this->createdAt;
    }

    /**
     * Find a component instance by its spl_object_hash.
     */
    public function findByHash(string $hash): ?string
    {
        foreach ($this->instances as $name => $instance) {
            if (spl_object_hash($instance) === $hash) {
                return $name;
            }
        }
        return null;
    }
}
