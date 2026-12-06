<?php

namespace Kestrel\Runtime;

use Kestrel\Component;

/**
 * Change Detector — processes property changes and produces DOM patches.
 * 
 * When a property changes:
 *   1. Looks up the dependency graph
 *   2. Finds all affected elements
 *   3. Marks them as dirty
 *   4. On request, produces targeted patches
 * 
 * Only the changed elements are updated — nothing else.
 * No polling. No full page refreshes. No manual refresh() calls.
 */
class ChangeDetector
{
    private DependencyGraph $graph;

    /**
     * Dirty elements: [elementId => ['property' => ..., 'oldValue' => ..., 'newValue' => ...]]
     */
    private array $dirtyElements = [];

    /**
     * Property change log: [propertyName => ['old' => ..., 'new' => ...]]
     */
    private array $changes = [];

    public function __construct(DependencyGraph $graph)
    {
        $this->graph = $graph;
    }

    /**
     * Notify that a property changed.
     * Marks all dependent elements as dirty.
     */
    public function propertyChanged(string $property, mixed $oldValue, mixed $newValue): void
    {
        $this->changes[$property] = [
            'old' => $oldValue,
            'new' => $newValue,
        ];

        // Find all elements that depend on this property
        $affected = $this->graph->getAffectedElements($property);

        foreach ($affected as $elementId => $hash) {
            $this->dirtyElements[$elementId] = [
                'property' => $property,
                'oldValue' => $oldValue,
                'newValue' => $newValue,
            ];
        }
    }

    /**
     * Get DOM patches for all dirty elements.
     * 
     * Returns [['elementId' => ..., 'html' => ..., 'property' => ..., 'oldValue' => ..., 'newValue' => ...], ...]
     * or [] if nothing changed.
     */
    public function getPatches(Component $component): array
    {
        if (empty($this->dirtyElements)) {
            return [];
        }

        $patches = [];

        foreach ($this->dirtyElements as $elementId => $info) {
            // Re-render only this element's HTML
            $html = $this->renderElement($component, $elementId);

            $patches[] = [
                'elementId' => $elementId,
                'html' => $html,
                'property' => $info['property'],
                'oldValue' => $info['oldValue'],
                'newValue' => $info['newValue'],
            ];
        }

        return $patches;
    }

    /**
     * Re-render a single element by its ID.
     * This is a simplified version — the full renderer would
     * use the IR tree to render just one subtree.
     */
    private function renderElement(Component $component, string $elementId): string
    {
        // In a full implementation, the compiler generates
        // individual render methods for each tracked element.
        // For now, we re-render the full component and extract
        // the element by ID.
        $full = $component->render();

        // Extract just the element's HTML
        if (preg_match('/<[^>]*data-kestrel-el="' . preg_quote($elementId, '/') . '"[^>]*>.*?<\/[^>]+>/s', $full, $m)) {
            return $m[0];
        }

        // Fallback: return the element ID's marker
        return "<!-- {$elementId} -->";
    }

    /**
     * Check if any changes have been detected.
     */
    public function hasChanges(): bool
    {
        return !empty($this->dirtyElements);
    }

    /**
     * Get the list of changed properties since last clear.
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    /**
     * Clear all pending changes.
     */
    public function clear(): void
    {
        $this->dirtyElements = [];
        $this->changes = [];
    }

    /**
     * Get the number of dirty elements.
     */
    public function dirtyCount(): int
    {
        return count($this->dirtyElements);
    }
}
