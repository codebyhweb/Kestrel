<?php

namespace Kestrel\Runtime;

use Kestrel\Component;

/**
 * Watcher Manager — watches properties and runs callbacks on change.
 * 
 *   watch("email")
 *   function validate() { ... }
 * 
 * Whenever $email changes, validate() runs automatically.
 * No manual calls needed.
 */
class WatcherManager
{
    /**
     * Registered watchers: [propertyName => [['callback' => callable, 'immediate' => bool], ...]]
     */
    private array $watchers = [];

    private ChangeDetector $changeDetector;

    public function __construct(ChangeDetector $changeDetector)
    {
        $this->changeDetector = $changeDetector;
    }

    /**
     * Register a watcher for a property.
     * 
     *   watch("email", function($new, $old) { ... });
     *   watch("email", function($new, $old) { ... }, immediate: true);
     */
    public function watch(string $property, callable $callback, bool $immediate = false): void
    {
        $this->watchers[$property][] = [
            'callback' => $callback,
            'immediate' => $immediate,
        ];
    }

    /**
     * Notify watchers of a property change.
     */
    public function notify(string $property, mixed $oldValue, mixed $newValue): void
    {
        if (!isset($this->watchers[$property])) return;

        foreach ($this->watchers[$property] as $watcher) {
            if ($watcher['immediate'] && $oldValue === null && $newValue === null) {
                // Immediate watch: fire on first registration
                $watcher['callback']($newValue, $oldValue);
            } elseif ($oldValue !== $newValue) {
                // Normal watch: fire on change
                $watcher['callback']($newValue, $oldValue);
            }
        }
    }

    /**
     * Register watchers from a component's watch() method.
     * 
     * The component can define:
     *   public function watch(): array
     *   {
     *       return [
     *           'email' => 'validate',
     *           'count' => fn($new) => $this->onCountChanged($new),
     *       ];
     *   }
     */
    public function registerFromComponent(Component $component): void
    {
        if (!method_exists($component, 'watch')) return;

        $watchers = $component->watch();

        foreach ($watchers as $property => $callback) {
            if (is_string($callback) && method_exists($component, $callback)) {
                $this->watch($property, function($new, $old) use ($component, $callback) {
                    $component->$callback($new, $old);
                });
            } elseif (is_callable($callback)) {
                $this->watch($property, $callback);
            }
        }
    }

    /**
     * Check if a property has watchers.
     */
    public function hasWatchers(string $property): bool
    {
        return !empty($this->watchers[$property]);
    }

    /**
     * Get all registered watchers.
     */
    public function getAll(): array
    {
        $result = [];
        foreach ($this->watchers as $prop => $watchers) {
            $result[$prop] = count($watchers);
        }
        return $result;
    }

    /**
     * Clear all watchers.
     */
    public function clear(): void
    {
        $this->watchers = [];
    }
}
