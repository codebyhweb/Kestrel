<?php

namespace Kestrel\Runtime;

use Kestrel\Component;

/**
 * Property Tracker — intercepts property reads and writes.
 * 
 * On read:   Records which element is reading which property (dependency tracking)
 * On write:  Notifies the ChangeDetector
 * 
 * This is what makes the magic work:
 *   $this->count++;  →  Tracker detects write  →  ChangeDetector finds dependents
 *                      →  Only those elements are marked dirty  →  Targeted update
 * 
 * The developer never calls refresh() or render().
 * The runtime just knows.
 */
class PropertyTracker
{
    private DependencyGraph $graph;
    private ChangeDetector $changeDetector;

    /**
     * Current values of all tracked properties.
     * [propertyName => value]
     */
    private array $values = [];

    /**
     * Computed property getters.
     * [propertyName => callable]
     */
    private array $computeds = [];

    /**
     * Currently active element context (set during rendering).
     * When the template is rendering, this tells us which element
     * is reading which property.
     */
    private ?string $activeElementId = null;

    public function __construct(DependencyGraph $graph, ChangeDetector $changeDetector)
    {
        $this->graph = $graph;
        $this->changeDetector = $changeDetector;
    }

    /**
     * Register all public properties of a component.
     */
    public function registerProperties(Component $component): void
    {
        $ref = new \ReflectionClass($component);

        foreach ($ref->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            if ($prop->isStatic()) continue;
            $name = $prop->getName();
            if (str_starts_with($name, '_')) continue;

            $this->values[$name] = $prop->getValue($component);
        }
    }

    /**
     * Register a computed property.
     * 
     *   computed fullName() → tracked like a regular property
     */
    public function registerComputed(string $name, callable $getter): void
    {
        $this->computeds[$name] = $getter;
        $this->values[$name] = $getter();
    }

    /**
     * Called when a property is read.
     * Tracks which element is accessing it (if during render).
     */
    public function read(string $name, mixed $currentValue): mixed
    {
        // If this is a computed, compute and return
        if (isset($this->computeds[$name])) {
            $value = ($this->computeds[$name])();
            $this->values[$name] = $value;

            // If we're in an element context, track the dependency
            if ($this->activeElementId) {
                $this->graph->addDependency($name, $this->activeElementId);
            }

            return $value;
        }

        // Track dependency during render
        if ($this->activeElementId) {
            $this->graph->addDependency($name, $this->activeElementId);
        }

        return $this->values[$name] ?? $currentValue;
    }

    /**
     * Called when a property is written.
     * Notifies the change detector.
     */
    public function written(string $name, mixed $oldValue, mixed $newValue): void
    {
        $this->values[$name] = $newValue;

        // Invalidate computed properties that depend on this
        foreach ($this->computeds as $compName => $getter) {
            // Simple heuristic: if the computed's source mentions this property
            // In a full implementation, the compiler tracks these relationships
        }

        // Notify the change detector
        $this->changeDetector->propertyChanged($name, $oldValue, $newValue);
    }

    /**
     * Get the current value of a tracked property.
     */
    public function getValue(string $name): mixed
    {
        if (isset($this->computeds[$name])) {
            return ($this->computeds[$name])();
        }
        return $this->values[$name] ?? null;
    }

    /**
     * Set the active element context.
     * Called by the renderer when entering an element.
     */
    public function setActiveElement(?string $elementId): void
    {
        $this->activeElementId = $elementId;
    }

    /**
     * Get the active element ID.
     */
    public function getActiveElement(): ?string
    {
        return $this->activeElementId;
    }

    /**
     * Get all tracked property values.
     */
    public function getAllValues(): array
    {
        $values = $this->values;
        foreach ($this->computeds as $name => $getter) {
            $values[$name] = $getter();
        }
        return $values;
    }

    /**
     * Clear all tracking data.
     */
    public function clear(): void
    {
        $this->values = [];
        $this->computeds = [];
        $this->activeElementId = null;
    }
}
