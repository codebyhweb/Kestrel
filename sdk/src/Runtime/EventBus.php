<?php

namespace Kestrel\Runtime;

/**
 * Kestrel Event Bus — simple component-level events.
 * 
 *   emit("logout");
 *   // → triggers all listeners
 * 
 *   listen("logout", function() {
 *       $this->user = null;
 *   });
 * 
 * No Event::dispatch() facade. No facades at all.
 * Just emit and listen.
 */
class EventBus
{
    /**
     * Registered listeners: [eventName => [callable, ...]]
     */
    private array $listeners = [];

    /**
     * Emit an event with optional data.
     * 
     *   emit("user.login", $user);
     *   emit("logout");
     */
    public function emit(string $event, mixed $data = null): void
    {
        if (!isset($this->listeners[$event])) return;

        foreach ($this->listeners[$event] as $listener) {
            $listener($data);
        }
    }

    /**
     * Listen for an event.
     * 
     *   listen("logout", function() { ... });
     *   listen("user.login", function($user) { ... });
     * 
     * Returns a listener ID that can be used to remove the listener.
     */
    public function listen(string $event, callable $handler): string
    {
        $id = spl_object_hash($handler);

        $this->listeners[$event][$id] = $handler;

        return $id;
    }

    /**
     * Remove a specific listener.
     * 
     *   $id = listen("logout", ...);
     *   removeListener("logout", $id);
     */
    public function removeListener(string $event, string $listenerId): void
    {
        unset($this->listeners[$event][$listenerId]);
    }

    /**
     * Check if an event has listeners.
     */
    public function hasListeners(string $event): bool
    {
        return !empty($this->listeners[$event]);
    }

    /**
     * Get all registered event names.
     */
    public function getEvents(): array
    {
        return array_keys($this->listeners);
    }

    /**
     * Get the number of listeners for an event.
     */
    public function listenerCount(string $event): int
    {
        return count($this->listeners[$event] ?? []);
    }

    /**
     * Clear all listeners.
     */
    public function clear(): void
    {
        $this->listeners = [];
    }
}
