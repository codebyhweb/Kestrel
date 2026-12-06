<?php

namespace Kestrel\Protocol;

/**
 * State Protocol — reactive state as events, never direct cross-boundary access.
 * 
 * VXS Part III:
 * 
 *   count ──changed──▶ Runtime ──notify──▶ Renderer ──patch──▶ Node updated
 * 
 * Everything is an event. Subscribers know exactly which UI nodes depend on
 * which properties, and only those nodes are updated.
 */
interface StateProtocol
{
    /**
     * Set a property value and notify subscribers.
     */
    public function set(string $property, mixed $value): void;

    /**
     * Get a property value.
     */
    public function get(string $property): mixed;

    /**
     * Check if a property exists.
     */
    public function has(string $property): bool;

    /**
     * Subscribe to changes on a property.
     * Returns a listener id for unsubscribing.
     */
    public function subscribe(string $property, callable $listener): string;

    /**
     * Unsubscribe a listener.
     */
    public function unsubscribe(string $listenerId): void;

    /**
     * Notify subscribers that a property changed.
     */
    public function notify(string $property, mixed $oldValue, mixed $newValue): void;
}
