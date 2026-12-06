<?php

namespace Kestrel\Reactivity;

/**
 * Kestrel Reactive Store.
 * 
 * Tracks reactive properties and their dependencies
 * so that when a property changes, only the affected
 * parts of the template are re-rendered.
 * 
 * In a full implementation, this connects to the
 * runtime's DOM patching system (similar to a VDOM diff).
 */
class ReactiveStore
{
    /**
     * All tracked reactive values: [componentHash => [prop => value]]
     */
    private static array $store = [];

    /**
     * Dirty flags: [componentHash => true]
     */
    private static array $dirty = [];

    /**
     * Subscriber map: [componentHash => [prop => [callback, ...]]]
     */
    private static array $subscribers = [];

    /**
     * Set a reactive value.
     */
    public static function set(string $componentHash, string $prop, mixed $value): void
    {
        self::$store[$componentHash][$prop] = $value;
        self::$dirty[$componentHash] = true;

        // Notify subscribers
        self::notify($componentHash, $prop, $value);
    }

    /**
     * Get a reactive value.
     */
    public static function get(string $componentHash, string $prop): mixed
    {
        return self::$store[$componentHash][$prop] ?? null;
    }

    /**
     * Check if a component has pending changes.
     */
    public static function isDirty(string $componentHash): bool
    {
        return self::$dirty[$componentHash] ?? false;
    }

    /**
     * Clear dirty flag.
     */
    public static function clearDirty(string $componentHash): void
    {
        unset(self::$dirty[$componentHash]);
    }

    /**
     * Subscribe to changes on a specific property.
     */
    public static function subscribe(string $componentHash, string $prop, callable $callback): void
    {
        self::$subscribers[$componentHash][$prop][] = $callback;
    }

    /**
     * Notify subscribers of a property change.
     */
    private static function notify(string $componentHash, string $prop, mixed $value): void
    {
        if (!isset(self::$subscribers[$componentHash][$prop])) return;

        foreach (self::$subscribers[$componentHash][$prop] as $callback) {
            $callback($value);
        }
    }

    /**
     * Initialize reactive tracking for a component's public properties.
     */
    public static function init(string $componentHash, array $properties): void
    {
        self::$store[$componentHash] = $properties;
        self::$dirty[$componentHash] = false;
    }

    /**
     * Remove a component from the store (cleanup on destroy).
     */
    public static function remove(string $componentHash): void
    {
        unset(self::$store[$componentHash], self::$dirty[$componentHash], self::$subscribers[$componentHash]);
    }
}
