<?php

namespace Kestrel;

/**
 * Kestrel Global State — Principle #6.
 * 
 * Instead of Redux, Provider, or Bloc:
 * 
 *   $app = state("app");
 *   $app->user = $user;
 * 
 * Any component can access the same state:
 * 
 *   $app = state("app");
 *   echo $app->user;
 * 
 * Changes propagate to all subscribed components automatically.
 */
class State
{
    /**
     * All state stores: ['storeName' => ['prop' => value]]
     */
    private static array $stores = [];

    /**
     * Subscribed components: ['storeName' => [componentHash => [props]]]
     */
    private static array $subscribers = [];

    /**
     * Private constructor — all access via state() helper.
     */
    private function __construct() {}

    /**
     * Get or create a named state store.
     */
    public static function get(string $name): StateStore
    {
        if (!isset(self::$stores[$name])) {
            self::$stores[$name] = new StateStore($name);
        }
        return self::$stores[$name];
    }

    /**
     * Subscribe a component to changes in a state store.
     */
    public static function subscribe(string $storeName, Component $component, array $props): void
    {
        $hash = spl_object_hash($component);
        self::$subscribers[$storeName][$hash] = [
            'component' => $component,
            'props' => $props,
        ];
    }

    /**
     * Unsubscribe a component from all state stores.
     */
    public static function unsubscribe(Component $component): void
    {
        $hash = spl_object_hash($component);
        foreach (self::$subscribers as $storeName => &$subs) {
            unset($subs[$hash]);
        }
    }

    /**
     * Notify all subscribers of a state change.
     */
    public static function notify(string $storeName, string $prop, mixed $value): void
    {
        if (!isset(self::$subscribers[$storeName])) return;

        foreach (self::$subscribers[$storeName] as $sub) {
            if (in_array($prop, $sub['props'], true)) {
                // Update the component's reactive property
                $sub['component']->$prop = $value;
            }
        }
    }

    /**
     * Sync a component property change back to the global state.
     * Used when a component bound to state mutates a value locally.
     */
    public static function syncOut(Component $component, string $prop, mixed $value): void
    {
        $hash = spl_object_hash($component);
        foreach (self::$subscribers as $storeName => $subs) {
            if (isset($subs[$hash]) && in_array($prop, $subs[$hash]['props'], true)) {
                // Update the store
                if (isset(self::$stores[$storeName])) {
                    self::$stores[$storeName]->setRaw($prop, $value);
                }
                // Notify other subscribers
                self::notify($storeName, $prop, $value);
            }
        }
    }

    /**
     * Get all state store names.
     */
    public static function stores(): array
    {
        return array_keys(self::$stores);
    }

    /**
     * Clear all state (useful for testing / hot reload).
     */
    public static function clear(): void
    {
        self::$stores = [];
        self::$subscribers = [];
    }
}

/**
 * A single named state store.
 * Access properties via magic getter/setter.
 */
class StateStore
{
    private string $name;
    private array $data = [];

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function __get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
        State::notify($this->name, $name, $value);
    }

    public function __isset(string $name): bool
    {
        return isset($this->data[$name]);
    }

    /**
     * Set a value without notifying subscribers (internal use).
     */
    public function setRaw(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
    }

    /**
     * Get the store name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get all data as array.
     */
    public function all(): array
    {
        return $this->data;
    }
}
