<?php

namespace Kestrel\Runtime;

/**
 * Dependency Graph — maps component properties to template elements.
 * 
 * Built during compilation, used by the runtime to determine
 * exactly which parts of the UI need to update when a property changes.
 * 
 *   count → [element_h1_count]
 *   username → [element_p_username, element_div_username]
 *   users → [element_ul_users]
 * 
 * The graph is a simple directed graph where:
 *   Property → [Element IDs that depend on it]
 */
class DependencyGraph
{
    /**
     * Property → Element dependencies.
     * [propertyName => [elementId => elementHash]]
     */
    private array $dependencies = [];

    /**
     * Element → Property dependencies (reverse lookup).
     * [elementId => [propertyName => true]]
     */
    private array $reverseDeps = [];

    /**
     * Register that an element depends on a property.
     * 
     * Called by the compiler when it encounters {{ $count }} in an element.
     */
    public function addDependency(string $property, string $elementId, string $elementHash = ''): void
    {
        $this->dependencies[$property][$elementId] = $elementHash;
        $this->reverseDeps[$elementId][$property] = true;
    }

    /**
     * Get all elements that depend on a property.
     * 
     * Returns [elementId => elementHash, ...]
     */
    public function getAffectedElements(string $property): array
    {
        return $this->dependencies[$property] ?? [];
    }

    /**
     * Get all properties that an element depends on.
     */
    public function getElementDependencies(string $elementId): array
    {
        return array_keys($this->reverseDeps[$elementId] ?? []);
    }

    /**
     * Check if a property has any dependent elements.
     */
    public function hasDependents(string $property): bool
    {
        return !empty($this->dependencies[$property]);
    }

    /**
     * Get all tracked properties.
     */
    public function getProperties(): array
    {
        return array_keys($this->dependencies);
    }

    /**
     * Get all tracked element IDs.
     */
    public function getElements(): array
    {
        return array_keys($this->reverseDeps);
    }

    /**
     * Build the graph from a compiled template analysis.
     * 
     * Called by the compiler after parsing:
     *   <h1 data-kestrel-el="h1_count">{{ $count }}</h1>
     * 
     * @param array $analysis [['property' => 'count', 'elementId' => 'h1_count'], ...]
     */
    public function buildFromAnalysis(array $analysis): void
    {
        foreach ($analysis as $entry) {
            $this->addDependency(
                $entry['property'],
                $entry['elementId'],
                $entry['hash'] ?? ''
            );
        }
    }

    /**
     * Merge another dependency graph into this one.
     */
    public function merge(self $other): void
    {
        foreach ($other->dependencies as $prop => $elements) {
            foreach ($elements as $elId => $hash) {
                $this->addDependency($prop, $elId, $hash);
            }
        }
    }

    /**
     * Dump the graph for debugging.
     */
    public function dump(): string
    {
        $out = "DependencyGraph:\n";
        foreach ($this->dependencies as $prop => $elements) {
            $out .= "  {$prop} → [" . implode(', ', array_keys($elements)) . "]\n";
        }
        return $out;
    }

    /**
     * Clear all dependencies.
     */
    public function clear(): void
    {
        $this->dependencies = [];
        $this->reverseDeps = [];
    }
}
