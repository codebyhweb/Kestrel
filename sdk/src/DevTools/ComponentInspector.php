<?php

namespace Kestrel\DevTools;

use Kestrel\Component;

/**
 * Component Inspector — inspect the component tree and properties.
 * 
 *   components.tree       → Full component hierarchy
 *   components.inspect    → Inspect a specific component
 *   components.properties → Get live property values
 *   components.select     → Select a component by element selector
 */
class ComponentInspector implements InspectorInterface
{
    /** All live component instances */
    private static array $instances = [];

    public function name(): string { return 'Components'; }

    public function actions(): array
    {
        return ['tree', 'inspect', 'properties', 'select', 'count'];
    }

    /**
     * Register a live component instance.
     */
    public static function register(Component $component): void
    {
        $hash = spl_object_hash($component);
        self::$instances[$hash] = [
            'component' => $component,
            'class' => get_class($component),
            'time' => microtime(true),
        ];
    }

    /**
     * Unregister a component (on destroy).
     */
    public static function unregister(Component $component): void
    {
        $hash = spl_object_hash($component);
        unset(self::$instances[$hash]);
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'tree' => $this->buildComponentTree(),
            'inspect' => $this->inspectComponent($params['hash'] ?? ''),
            'properties' => $this->getProperties($params['hash'] ?? ''),
            'select' => $this->selectByElement($params['selector'] ?? ''),
            'count' => count(self::$instances),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    /**
     * Build the full component tree.
     */
    private function buildComponentTree(): array
    {
        $tree = [];
        foreach (self::$instances as $hash => $info) {
            $tree[] = [
                'hash' => $hash,
                'class' => $info['class'],
                'alive' => true,
                'age' => round((microtime(true) - $info['time']) * 1000) . 'ms',
            ];
        }
        return $tree;
    }

    /**
     * Inspect a specific component.
     */
    private function inspectComponent(string $hash): ?array
    {
        if (!isset(self::$instances[$hash])) return null;

        $info = self::$instances[$hash];
        $component = $info['component'];

        return [
            'hash' => $hash,
            'class' => $info['class'],
            'alive' => true,
            'properties' => $this->getLiveProperties($component),
            'age' => round((microtime(true) - $info['time']) * 1000) . 'ms',
        ];
    }

    /**
     * Get live property values from a component.
     */
    private function getProperties(string $hash): ?array
    {
        if (!isset(self::$instances[$hash])) return null;
        return $this->getLiveProperties(self::$instances[$hash]['component']);
    }

    /**
     * Select a component by CSS selector (for click-to-inspect).
     */
    private function selectByElement(string $selector): ?array
    {
        // In a full implementation, this finds the component
        // that rendered the matching element
        return null;
    }

    /**
     * Get all public properties from a component.
     */
    private function getLiveProperties(Component $component): array
    {
        $props = [];
        $ref = new \ReflectionClass($component);

        foreach ($ref->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            if ($prop->isStatic() || str_starts_with($prop->getName(), '_')) continue;
            $name = $prop->getName();
            $value = $prop->getValue($component);

            $props[$name] = [
                'value' => $value,
                'type' => get_debug_type($value),
                'writable' => true,
            ];
        }

        return $props;
    }
}
