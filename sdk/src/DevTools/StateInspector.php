<?php

namespace Kestrel\DevTools;

use Kestrel\Component;

/**
 * State Inspector — view and edit component state in real-time.
 * 
 *   state.get    → Get all component states
 *   state.set    → Set a property value (app updates instantly)
 *   state.history → Get state change history (time travel)
 *   state.reset  → Clear state history
 */
class StateInspector implements InspectorInterface
{
    /** State change history for time travel: [timestamp => [componentHash => [prop => value]]] */
    private static array $history = [];

    /** Maximum history entries */
    private static int $maxHistory = 100;

    public function name(): string { return 'State'; }

    public function actions(): array
    {
        return ['get', 'set', 'history', 'snapshot', 'reset'];
    }

    /**
     * Record a state change for time travel debugging.
     */
    public static function recordChange(string $componentHash, string $property, mixed $oldValue, mixed $newValue): void
    {
        $time = microtime(true);
        self::$history[$time] = [
            'component' => $componentHash,
            'property' => $property,
            'old' => $oldValue,
            'new' => $newValue,
        ];

        // Trim history
        if (count(self::$history) > self::$maxHistory) {
            array_shift(self::$history);
        }

        InspectorProtocol::emit('state.changed', [
            'component' => $componentHash,
            'property' => $property,
            'oldValue' => $oldValue,
            'newValue' => $newValue,
            'timestamp' => $time,
        ]);
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'get' => $this->getAllStates(),
            'set' => $this->setState($params['component'] ?? '', $params['property'] ?? '', $params['value'] ?? null),
            'history' => self::$history,
            'snapshot' => $this->getSnapshot($params['timestamp'] ?? null),
            'reset' => self::$history = [],
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function getAllStates(): array
    {
        $states = [];
        foreach (ComponentInspector::getAll() as $hash => $info) {
            $states[$hash] = [
                'class' => $info['class'],
                'properties' => $info['component']->getProperties(),
            ];
        }
        return $states;
    }

    /**
     * Set a property value on a component.
     * The app updates instantly via the runtime.
     */
    private function setState(string $componentHash, string $property, mixed $value): array
    {
        // Look up the component via ComponentInspector
        $components = ComponentInspector::getAll();
        if (!isset($components[$componentHash])) {
            return ['error' => 'Component not found'];
        }

        $component = $components[$componentHash]['component'];
        $component->$property = $value;

        return ['success' => true, 'component' => $componentHash, 'property' => $property, 'value' => $value];
    }

    /**
     * Get a state snapshot at a specific timestamp.
     */
    private function getSnapshot(?float $timestamp): array
    {
        if ($timestamp === null) {
            return end(self::$history) ?: [];
        }

        // Find the closest snapshot
        $closest = null;
        $closestDiff = INF;

        foreach (self::$history as $time => $entry) {
            $diff = abs($time - $timestamp);
            if ($diff < $closestDiff) {
                $closestDiff = $diff;
                $closest = $entry;
            }
        }

        return $closest ?: [];
    }
}
