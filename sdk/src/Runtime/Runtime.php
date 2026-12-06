<?php

namespace Kestrel\Runtime;

use Kestrel\Component;

/**
 * Kestrel Runtime — the living heart of every component.
 * 
 * This is what makes Kestrel feel alive.
 * 
 * Every component gets a Runtime instance that:
 *  - Watches property changes
 *  - Tracks which template elements depend on which properties
 *  - Updates only the affected UI (not the whole screen)
 *  - Manages lifecycle (boot → mount → ready → destroy)
 *  - Runs watchers, computed properties, timers, and events
 * 
 * The developer never touches this directly.
 * They write:
 *   $this->count++;         ← Runtime detects this
 *   <h1>{{ $count }}</h1>   ← Runtime knows this depends on count
 *                           ← Runtime updates only the H1
 */
class Runtime
{
    /**
     * The component this runtime belongs to.
     */
    private Component $component;

    /**
     * Dependency graph: [propertyName => [elementIds]]
     * Built during compilation.
     */
    private DependencyGraph $dependencyGraph;

    /**
     * Change detector — processes property changes.
     */
    private ChangeDetector $changeDetector;

    /**
     * Property tracker — intercepts reads/writes.
     */
    private PropertyTracker $propertyTracker;

    /**
     * Watcher manager.
     */
    private WatcherManager $watcherManager;

    /**
     * Timer manager.
     */
    private TimerManager $timerManager;

    /**
     * Event bus.
     */
    private EventBus $eventBus;

    /**
     * Whether the component is alive.
     */
    private bool $alive = false;

    /**
     * Whether this is the first render.
     */
    private bool $firstRender = true;

    public function __construct(Component $component)
    {
        $this->component = $component;
        $this->dependencyGraph = new DependencyGraph();
        $this->changeDetector = new ChangeDetector($this->dependencyGraph);
        $this->propertyTracker = new PropertyTracker($this->dependencyGraph, $this->changeDetector);
        $this->watcherManager = new WatcherManager($this->changeDetector);
        $this->timerManager = new TimerManager();
        $this->eventBus = new EventBus();
    }

    /**
     * Boot the component — called once when created.
     * 
     * Lifecycle: boot()
     */
    public function boot(): void
    {
        if ($this->alive) return;
        $this->alive = true;

        // Register all public properties with the tracker
        $this->propertyTracker->registerProperties($this->component);

        // Register computed properties
        $this->registerComputed();

        // Wire up watchers
        $this->watcherManager->registerFromComponent($this->component);

        // Call component's boot hook
        if (method_exists($this->component, 'boot')) {
            $this->component->boot();
        }
    }

    /**
     * Mount the component — after template is first rendered.
     * 
     * Lifecycle: mount()
     */
    public function mount(): void
    {
        if (method_exists($this->component, 'mount')) {
            $this->component->mount();
        }
    }

    /**
     * Ready — after mount, when component is interactive.
     * 
     * Lifecycle: ready()
     */
    public function ready(): void
    {
        if (method_exists($this->component, 'ready')) {
            $this->component->ready();
        }
    }

    /**
     * Destroy the component — cleanup.
     * 
     * Lifecycle: destroy()
     */
    public function destroy(): void
    {
        if (!$this->alive) return;
        $this->alive = false;

        $this->timerManager->clearAll();

        if (method_exists($this->component, 'destroy')) {
            $this->component->destroy();
        }

        $this->propertyTracker->clear();
        $this->watcherManager->clear();
        $this->eventBus->clear();
    }

    /**
     * Called when a property is read.
     * Tracks the dependency.
     */
    public function propertyRead(string $name, mixed $value): mixed
    {
        return $this->propertyTracker->read($name, $value);
    }

    /**
     * Called when a property is written.
     * Triggers change detection and targeted updates.
     */
    public function propertyWritten(string $name, mixed $oldValue, mixed $newValue): void
    {
        $this->propertyTracker->written($name, $oldValue, $newValue);

        // Notify watchers
        $this->watcherManager->notify($name, $oldValue, $newValue);
    }

    /**
     * After render, process pending changes and return DOM patches.
     * 
     * Returns array of ['elementId' => 'newHtml', ...] for only changed elements.
     */
    public function processChanges(): array
    {
        $patches = $this->changeDetector->getPatches($this->component);
        $this->changeDetector->clear();
        $this->firstRender = false;
        return $patches;
    }

    /**
     * Register computed properties.
     * Scans component for methods with #[Computed] attribute or "computed" prefix.
     */
    private function registerComputed(): void
    {
        $ref = new \ReflectionClass($this->component);

        foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();

            // Check for computed[] docblock or naming convention
            $doc = $method->getDocComment();
            $isComputed = $doc && str_contains($doc, '@computed');

            // Also support methods prefixed to indicate computed
            // and methods returned by computedProperties()
            if ($isComputed) {
                $propName = lcfirst(str_replace('get', '', $name));
                $this->propertyTracker->registerComputed(
                    $propName,
                    fn() => $method->invoke($this->component)
                );
            }
        }

        // Also check if component has a computedProperties() method
        if (method_exists($this->component, 'computedProperties')) {
            $computeds = $this->component->computedProperties();
            foreach ($computeds as $name => $callback) {
                $this->propertyTracker->registerComputed($name, $callback);
            }
        }
    }

    /**
     * Start a repeating timer.
     * 
     *   every(1000, function() { ... });
     */
    public function every(int $ms, callable $callback): string
    {
        return $this->timerManager->every($ms, $callback);
    }

    /**
     * Start a one-shot timer.
     * 
     *   after(5000, function() { ... });
     */
    public function after(int $ms, callable $callback): string
    {
        return $this->timerManager->after($ms, $callback);
    }

    /**
     * Cancel a timer.
     */
    public function cancelTimer(string $id): void
    {
        $this->timerManager->cancel($id);
    }

    /**
     * Run a task in the background.
     * 
     *   task(function() { ... });
     */
    public function task(callable $callback): void
    {
        // In a CLI/daemon context, dispatches to a worker.
        // In web context, defers to shutdown function or queue.
        register_shutdown_function($callback);
    }

    /**
     * Emit an event.
     * 
     *   emit("logout");
     */
    public function emit(string $event, mixed $data = null): void
    {
        $this->eventBus->emit($event, $data);
    }

    /**
     * Listen to an event.
     * 
     *   listen("logout", function() { ... });
     */
    public function listen(string $event, callable $handler): void
    {
        $this->eventBus->listen($event, $handler);
    }

    /**
     * Get the dependency graph (for debugging).
     */
    public function getDependencyGraph(): DependencyGraph
    {
        return $this->dependencyGraph;
    }

    /**
     * Check if the component is alive.
     */
    public function isAlive(): bool
    {
        return $this->alive;
    }

    /**
     * Check if this is the first render.
     */
    public function isFirstRender(): bool
    {
        return $this->firstRender;
    }
}
