<?php

namespace Kestrel\Kernel;

use Kestrel\Component;

/**
 * Kestrel Kernel — EventSystem.
 * 
 * All user interactions flow through the Kernel's EventSystem.
 * No component talks directly to another.
 * 
 * Flow:
 *   Button click
 *       ↓
 *   Platform Adapter (native touch/click)
 *       ↓
 *   Kernel EventSystem
 *       ↓
 *   Component handler (onClick, @click)
 *       ↓
 *   State mutation → re-render affected nodes
 * 
 * Usage:
 *   $events = $kernel->eventSystem();
 *   $events->emit('click', ['component' => 'Button', 'x' => 100, 'y' => 50]);
 *   $events->on('user:login', fn($data) => ...);
 */
class EventSystem
{
    private Kernel $kernel;

    /** Registered global listeners: [eventName => [callable, ...]] */
    private array $globalListeners = [];

    /** Component event handlers: [componentName => [eventName => callable]] */
    private array $componentHandlers = [];

    /** Pending events queue (for batching) */
    private array $queue = [];

    /** Whether events are being processed */
    private bool $processing = false;

    public function __construct(Kernel $kernel)
    {
        $this->kernel = $kernel;
    }

    /**
     * Register a component with the event system.
     * Makes the component's event handlers available.
     */
    public function registerComponent(string $name, Component $component): void
    {
        // Discover @click, @input, etc. handlers from component metadata
        $events = $component->getEvents() ?? [];

        foreach ($events as $event => $handler) {
            $this->componentHandlers[$name][$event] = function (array $data) use ($component, $handler) {
                if (method_exists($component, $handler)) {
                    $component->$handler($data);
                }
            };
        }
    }

    /**
     * Unregister a component's event handlers.
     */
    public function unregisterComponent(string $name): void
    {
        unset($this->componentHandlers[$name]);
    }

    /**
     * Listen for a global event.
     * 
     *   $events->on('user:login', function($data) { ... });
     * 
     * Returns a listener ID for removal.
     */
    public function on(string $event, callable $handler): string
    {
        $id = spl_object_hash($handler) . '_' . microtime(true);
        $this->globalListeners[$event][$id] = $handler;
        return $id;
    }

    /**
     * Remove a global event listener.
     */
    public function off(string $event, string $listenerId): void
    {
        unset($this->globalListeners[$event][$listenerId]);
    }

    /**
     * Listen for an event once.
     */
    public function once(string $event, callable $handler): string
    {
        $id = spl_object_hash($handler) . '_' . microtime(true);
        $wrapper = function (array $data) use ($event, $id, $handler) {
            $handler($data);
            $this->off($event, $id);
        };
        return $this->on($event, $wrapper);
    }

    /**
     * Emit an event through the system.
     * 
     *   $events->emit('click', ['component' => 'Button', 'x' => 100]);
     *   $events->emit('user:login', ['userId' => 42]);
     */
    public function emit(string $event, array $data = []): void
    {
        // Queue the event
        $this->queue[] = ['event' => $event, 'data' => $data];

        // Process if not already processing
        if (!$this->processing) {
            $this->processQueue();
        }
    }

    /**
     * Process the event queue.
     */
    private function processQueue(): void
    {
        $this->processing = true;

        while (!empty($this->queue)) {
            $entry = array_shift($this->queue);
            $event = $entry['event'];
            $data = $entry['data'];

            // 1. Dispatch to component handlers
            foreach ($this->componentHandlers as $name => $handlers) {
                if (isset($handlers[$event])) {
                    ($handlers[$event])($data);
                }
            }

            // 2. Dispatch to global listeners
            if (isset($this->globalListeners[$event])) {
                foreach ($this->globalListeners[$event] as $handler) {
                    $handler($data);
                }
            }

            // 3. Support wildcard listeners ('*')
            if (isset($this->globalListeners['*'])) {
                foreach ($this->globalListeners['*'] as $handler) {
                    $handler($entry);
                }
            }
        }

        $this->processing = false;
    }

    /**
     * Emit an event immediately (bypass queue).
     */
    public function emitNow(string $event, array $data = []): void
    {
        array_unshift($this->queue, ['event' => $event, 'data' => $data]);

        if (!$this->processing) {
            $this->processQueue();
        }
    }

    /**
     * Flush all pending events without processing.
     */
    public function flush(): void
    {
        $this->queue = [];
    }

    /**
     * Get the number of pending events.
     */
    public function pending(): int
    {
        return count($this->queue);
    }

    /**
     * Get all registered event names.
     */
    public function events(): array
    {
        return array_unique(array_merge(
            array_keys($this->globalListeners),
            ...array_map('array_keys', $this->componentHandlers)
        ));
    }

    /**
     * Check if an event has listeners.
     */
    public function hasListeners(string $event): bool
    {
        if (isset($this->globalListeners[$event]) && !empty($this->globalListeners[$event])) {
            return true;
        }

        foreach ($this->componentHandlers as $handlers) {
            if (isset($handlers[$event])) {
                return true;
            }
        }

        return false;
    }
}
