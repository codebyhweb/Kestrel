<?php

namespace Kestrel\Kernel;

/**
 * Kestrel Kernel — LayoutEngine.
 * 
 * Flexbox-based layout computation.
 * Given a tree of nodes with style properties, computes:
 *   - Width and height (based on flex, padding, content)
 *   - Position (based on alignment, justify, order)
 *   - Spacing (based on gap, margin)
 * 
 * The Renderer receives pre-computed positions — it only paints.
 * Layout is computed ONCE per frame, then shared across all renderers.
 * 
 * Usage:
 *   $engine = $kernel->layoutEngine();
 *   $result = $engine->computeLayout($nodeTree, 375);  // viewport width
 */
class LayoutEngine
{
    /** Computed layout cache for the current frame */
    private array $frameCache = [];

    /** Frame counter */
    private int $frameCount = 0;

    /**
     * Compute layout for a node tree within a viewport.
     * 
     * @param array $nodeTree The IR node tree
     * @param float $viewportWidth Available width
     * @param float $viewportHeight Available height
     * @return array Layout results keyed by node ID
     */
    public function computeLayout(array $nodeTree, float $viewportWidth, float $viewportHeight = 0): array
    {
        $this->frameCount++;
        $this->frameCache = [];

        $root = $this->normalizeNode($nodeTree);
        $this->layoutNode($root, 0, 0, $viewportWidth, $viewportHeight);

        return $this->frameCache;
    }

    /**
     * Normalize a node — merge defaults with explicit styles.
     */
    private function normalizeNode(array $node): array
    {
        $style = $node['style'] ?? [];

        // Flexbox defaults
        $node['layout'] = [
            'display' => $style['display'] ?? 'flex',
            'flexDirection' => $style['flex-direction'] ?? $style['flexDirection'] ?? 'column',
            'justifyContent' => $style['justify-content'] ?? $style['justifyContent'] ?? 'flex-start',
            'alignItems' => $style['align-items'] ?? $style['alignItems'] ?? 'stretch',
            'alignSelf' => $style['align-self'] ?? $style['alignSelf'] ?? 'auto',
            'flexWrap' => $style['flex-wrap'] ?? $style['flexWrap'] ?? 'nowrap',
            'flexGrow' => (float)($style['flex-grow'] ?? $style['flexGrow'] ?? 0),
            'flexShrink' => (float)($style['flex-shrink'] ?? $style['flexShrink'] ?? 1),
            'flexBasis' => $style['flex-basis'] ?? $style['flexBasis'] ?? 'auto',
            'gap' => $this->resolveLength($style['gap'] ?? 0),
            'padding' => $this->resolveEdge($style, 'padding', 0),
            'margin' => $this->resolveEdge($style, 'margin', 0),
            'width' => $this->resolveLength($style['width'] ?? 'auto'),
            'height' => $this->resolveLength($style['height'] ?? 'auto'),
            'minWidth' => $this->resolveLength($style['min-width'] ?? $style['minWidth'] ?? 0),
            'minHeight' => $this->resolveLength($style['min-height'] ?? $style['minHeight'] ?? 0),
            'maxWidth' => $this->resolveLength($style['max-width'] ?? $style['maxWidth'] ?? PHP_FLOAT_MAX),
            'maxHeight' => $this->resolveLength($style['max-height'] ?? $style['maxHeight'] ?? PHP_FLOAT_MAX),
        ];

        // Process children recursively
        if (isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $i => $child) {
                $node['children'][$i] = $this->normalizeNode($child);
            }
        }

        return $node;
    }

    /**
     * Layout a single node and its children.
     */
    private function layoutNode(array &$node, float $x, float $y, float $maxW, float $maxH): void
    {
        $layout = $node['layout'];
        $id = $node['id'] ?? spl_object_id($node);

        // Resolve fixed dimensions
        $width = is_float($layout['width']) ? $layout['width'] : $maxW;
        $height = is_float($layout['height']) ? $layout['height'] : 0;

        // Clamp to min/max
        $width = max($layout['minWidth'], min($layout['maxWidth'], $width));
        $height = max($layout['minHeight'], min($layout['maxHeight'], $height));

        // Apply padding
        $padLeft = $layout['padding'][3];
        $padRight = $layout['padding'][1];
        $padTop = $layout['padding'][0];
        $padBottom = $layout['padding'][2];
        $innerW = $width - $padLeft - $padRight;
        $innerH = $height - $padTop - $padBottom;

        $children = $node['children'] ?? [];
        $direction = $layout['flexDirection'];
        $gap = $layout['gap'];
        $isRow = $direction === 'row' || $direction === 'row-reverse';

        // Layout children
        if (!empty($children)) {
            if ($isRow) {
                $this->layoutRow($children, $padLeft, $padTop, $innerW, $innerH, $layout);
            } else {
                $this->layoutColumn($children, $padLeft, $padTop, $innerW, $innerH, $layout);
            }
        }

        // For column layout, height is sum of children
        if (!$isRow && $height === 0.0 && !empty($children)) {
            $lastChild = end($children);
            $lastBottom = ($lastChild['_y'] ?? 0) + ($lastChild['_h'] ?? 0);
            $height = $lastBottom + $padBottom;
        }

        // Store computed layout
        $node['_x'] = $x;
        $node['_y'] = $y;
        $node['_w'] = $width;
        $node['_h'] = $height;

        $this->frameCache[(string)$id] = [
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'children' => array_map(fn($c) => [
                'x' => $c['_x'] ?? 0,
                'y' => $c['_y'] ?? 0,
                'width' => $c['_w'] ?? 0,
                'height' => $c['_h'] ?? 0,
            ], $children),
        ];
    }

    /**
     * Layout children in a row (horizontal flex).
     */
    private function layoutRow(array &$children, float $padLeft, float $padTop, float $innerW, float $innerH, array $layout): void
    {
        $gap = $layout['gap'];
        $totalGrow = 0;
        $fixedW = 0;
        $flexCount = 0;

        foreach ($children as &$child) {
            $w = $child['layout']['width'];
            if ($child['layout']['flexGrow'] > 0 || !is_float($w)) {
                $totalGrow += $child['layout']['flexGrow'];
                $flexCount++;
            } else {
                $fixedW += $w;
            }
        }
        unset($child);

        $totalGaps = max(0, count($children) - 1) * $gap;
        $flexW = max(0, $innerW - $fixedW - $totalGaps);
        $growUnit = $totalGrow > 0 ? $flexW / $totalGrow : 0;

        $cx = $padLeft;
        foreach ($children as &$child) {
            $cw = $child['layout']['flexGrow'] > 0
                ? $child['layout']['flexGrow'] * $growUnit
                : (is_float($child['layout']['width']) ? $child['layout']['width'] : $flexW / max(1, $flexCount));

            $ch = $innerH; // stretch by default
            if (is_float($child['layout']['height'])) {
                $ch = min($child['layout']['height'], $innerH);
            }

            $this->layoutNode($child, $cx, $padTop, $cw, $ch);
            $cx += $cw + $gap;
        }
        unset($child);
    }

    /**
     * Layout children in a column (vertical flex).
     */
    private function layoutColumn(array &$children, float $padLeft, float $padTop, float $innerW, float $innerH, array $layout): void
    {
        $gap = $layout['gap'];
        $totalGrow = 0;

        foreach ($children as &$child) {
            $totalGrow += $child['layout']['flexGrow'];
        }
        unset($child);

        $totalChildrenH = 0;
        foreach ($children as &$child) {
            if (is_float($child['layout']['height'])) {
                $totalChildrenH += $child['layout']['height'];
            }
        }
        unset($child);

        $totalGaps = max(0, count($children) - 1) * $gap;
        $flexH = max(0, $innerH - $totalChildrenH - $totalGaps);
        $growUnit = $totalGrow > 0 ? $flexH / $totalGrow : 0;

        $cy = $padTop;
        foreach ($children as &$child) {
            $ch = $child['layout']['flexGrow'] > 0
                ? $child['layout']['flexGrow'] * $growUnit
                : (is_float($child['layout']['height']) ? $child['layout']['height'] : 0);

            $this->layoutNode($child, $padLeft, $cy, $innerW, $ch);
            $cy += $ch + $gap;
        }
        unset($child);
    }

    /**
     * Resolve a CSS length value to a float or 'auto'.
     */
    private function resolveLength(mixed $value): float|string
    {
        if (is_numeric($value)) return (float)$value;
        if ($value === 'auto') return 'auto';
        if (is_string($value)) {
            if (str_ends_with($value, 'px')) return (float)substr($value, 0, -2);
            if (str_ends_with($value, '%')) return (float)substr($value, 0, -1); // percentage
        }
        return 'auto';
    }

    /**
     * Resolve edge values (padding, margin) from style array.
     * Returns [top, right, bottom, left].
     */
    private function resolveEdge(array $style, string $prefix, float $default): array
    {
        $all = $this->resolveLength($style[$prefix] ?? $default);
        $top = $this->resolveLength($style["{$prefix}Top"] ?? $style["{$prefix}-top"] ?? $all);
        $right = $this->resolveLength($style["{$prefix}Right"] ?? $style["{$prefix}-right"] ?? $all);
        $bottom = $this->resolveLength($style["{$prefix}Bottom"] ?? $style["{$prefix}-bottom"] ?? $all);
        $left = $this->resolveLength($style["{$prefix}Left"] ?? $style["{$prefix}-left"] ?? $all);

        // Normalize single values
        if ($all !== 'auto' && $top === 'auto' && $right === 'auto' && $bottom === 'auto' && $left === 'auto') {
            $top = $right = $bottom = $left = $all;
        }

        return [
            is_float($top) ? $top : $default,
            is_float($right) ? $right : $default,
            is_float($bottom) ? $bottom : $default,
            is_float($left) ? $left : $default,
        ];
    }

    /**
     * Clear the frame cache.
     */
    public function clearCache(): void
    {
        $this->frameCache = [];
    }

    /**
     * Get the current frame number.
     */
    public function frameCount(): int
    {
        return $this->frameCount;
    }
}
