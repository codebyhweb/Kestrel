<?php

namespace Kestrel\Runtime;

/**
 * Computed Property Registry — manages computed/derived values.
 * 
 *   computed fullName()
 *   {
 *       return $this->first . ' ' . $this->last;
 *   }
 * 
 * Then in templates:
 *   {{ $fullName }}
 * 
 * When $first or $last changes, $fullName automatically updates.
 * The runtime tracks which regular properties each computed depends on
 * and invalidates the computed when its sources change.
 */
class ComputedRegistry
{
    /**
     * Registered computed properties: [name => ['getter' => callable, 'deps' => [propNames]]]
     */
    private array $computeds = [];

    /**
     * Cached computed values: [name => value]
     */
    private array $cache = [];

    /**
     * Dirty flags for computed properties: [name => true]
     */
    private array $dirty = [];

    /**
     * Register a computed property.
     * 
     * @param string $name Property name (accessed as $this->name)
     * @param callable $getter Function that computes the value
     * @param array $dependencies Source property names this depends on
     */
    public function register(string $name, callable $getter, array $dependencies = []): void
    {
        $this->computeds[$name] = [
            'getter' => $getter,
            'deps' => $dependencies,
        ];
        $this->dirty[$name] = true;
    }

    /**
     * Get a computed value (recomputes if dirty).
     */
    public function get(string $name): mixed
    {
        if (!isset($this->computeds[$name])) {
            throw new \RuntimeException("Computed property '{$name}' is not registered.");
        }

        // Recompute if dirty
        if ($this->dirty[$name] ?? true) {
            $getter = $this->computeds[$name]['getter'];
            $this->cache[$name] = $getter();
            $this->dirty[$name] = false;
        }

        return $this->cache[$name];
    }

    /**
     * Invalidate computed properties that depend on a source property.
     * Called by the runtime when a regular property changes.
     */
    public function invalidateDependents(string $sourceProperty): void
    {
        foreach ($this->computeds as $name => $info) {
            if (in_array($sourceProperty, $info['deps'], true)) {
                $this->dirty[$name] = true;
            }
        }
    }

    /**
     * Get all computed property names.
     */
    public function getNames(): array
    {
        return array_keys($this->computeds);
    }

    /**
     * Check if a property is computed.
     */
    public function isComputed(string $name): bool
    {
        return isset($this->computeds[$name]);
    }

    /**
     * Get the dependencies of a computed property.
     */
    public function getDependencies(string $name): array
    {
        return $this->computeds[$name]['deps'] ?? [];
    }

    /**
     * Clear all computed properties.
     */
    public function clear(): void
    {
        $this->computeds = [];
        $this->cache = [];
        $this->dirty = [];
    }
}
