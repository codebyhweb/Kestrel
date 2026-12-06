<?php

namespace Kestrel\DevTools;

use Kestrel\CompiledComponent;

/**
 * Kestrel Hot Swap — component-level live patching (RFC-014).
 * 
 * Better than hot reload: instead of the device re-downloading the whole
 * bundle, the compiler recompiles ONLY the changed .vx file and sends a
 * patch containing just that component. The Kestrel Live runtime swaps the
 * single live component instance — nothing else changes. No reload.
 * 
 *   $patch = HotSwap::patch($component, $revision);
 *   // → { type: "hot-swap", component: "Home", revision: 42, compiled: {...} }
 */
class HotSwap
{
    /** Bundle revision counter — every hot swap increments the app revision */
    private static int $revision = 0;

    /**
     * Produce a hot-swap patch for a recompiled component.
     */
    public static function patch(CompiledComponent $component, int $revision = null): array
    {
        $revision = $revision ?? self::nextRevision();

        return [
            'type' => 'hot-swap',
            'component' => $component->getClassName(),
            'revision' => $revision,
            'compiled' => [
                'className' => $component->getClassName(),
                'namespace' => $component->getNamespace(),
                'code' => $component->getCode(),
                'template' => $component->getTemplate(),
                'styles' => $component->getStyles(),
                'sourcePath' => $component->getSourcePath(),
            ],
            'timestamp' => microtime(true),
        ];
    }

    /**
     * A minimal "removed" patch for a deleted component.
     */
    public static function remove(string $componentName, int $revision = null): array
    {
        return [
            'type' => 'hot-swap-remove',
            'component' => $componentName,
            'revision' => $revision ?? self::nextRevision(),
            'timestamp' => microtime(true),
        ];
    }

    /**
     * Build the SSE frame for a patch (for the Live Server event stream).
     */
    public static function toEvent(array $patch): string
    {
        $json = json_encode($patch, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return "event: hot-swap\ndata: {$json}\n\n";
    }

    /**
     * Apply a patch to an in-memory component map.
     * Returns the updated map (old map is immutable).
     * 
     * @param array $components  [name => CompiledComponent|array]
     */
    public static function apply(array $components, array $patch): array
    {
        $result = $components;

        if (($patch['type'] ?? '') === 'hot-swap') {
            $name = $patch['component'];
            $compiled = $patch['compiled'];
            $result[$name] = $compiled;
        } elseif (($patch['type'] ?? '') === 'hot-swap-remove') {
            unset($result[$patch['component']]);
        }

        return $result;
    }

    /**
     * Diff two compiled versions of the same component.
     * Returns the fields that actually changed (for minimal transfer).
     */
    public static function diff(CompiledComponent $before, CompiledComponent $after): array
    {
        $changed = [];
        foreach (['code', 'template', 'styles'] as $field) {
            $getter = 'get' . ucfirst($field);
            if ($before->$getter() !== $after->$getter()) {
                $changed[$field] = $after->$getter();
            }
        }
        return $changed;
    }

    public static function nextRevision(): int
    {
        return ++self::$revision;
    }

    public static function revision(): int
    {
        return self::$revision;
    }
}
