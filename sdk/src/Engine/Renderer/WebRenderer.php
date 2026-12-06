<?php

namespace Kestrel\Engine\Renderer;

use Kestrel\Engine\IR\ComponentDocument;
use Kestrel\Engine\IR\IRNode;
use Kestrel\Engine\IR\ElementNode;
use Kestrel\Engine\IR\TextNode;
use Kestrel\Engine\IR\ComponentNode;
use Kestrel\Engine\IR\SlotNode;

/**
 * Web Platform Renderer.
 * 
 * Walks the IR tree and emits standard HTML/CSS.
 * This is the default target — the web is its own native platform.
 * 
 *   IR:  Element(div) → HTML: <div>...</div>
 *   IR:  Element(button, @click=save) → HTML: <button onclick="...">...</button>
 *   IR:  Text("Hello {{ $name }}") → HTML: Hello {echo $name}
 */
class WebRenderer implements RendererInterface
{
    public function getTarget(): string
    {
        return 'web';
    }

    public function render(ComponentDocument $doc): string
    {
        if ($doc->templateTree === null) {
            return '';
        }

        $html = $this->renderNode($doc->templateTree, $doc);
        $styles = $this->renderStyles($doc);

        return $html . "\n" . $styles;
    }

    /**
     * Render a single IR node to HTML.
     */
    private function renderNode(IRNode $node, ComponentDocument $doc, int $depth = 0): string
    {
        return match ($node->type) {
            'element' => $this->renderElement($node, $doc, $depth),
            'text' => $this->renderText($node),
            'component' => $this->renderComponent($node, $doc, $depth),
            'slot' => '<?= $this->_slot() ?>',
            default => '',
        };
    }

    /**
     * Render an ElementNode to HTML.
     */
    private function renderElement(ElementNode $node, ComponentDocument $doc, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $tag = $node->tag;

        // Build attributes
        $attrs = $this->buildAttributes($node);

        // Build event handlers
        $events = $this->buildEvents($node);

        // Build model binding
        $model = $this->buildModel($node);

        // Build conditional wrapper
        $conditional = $this->buildConditional($node);

        // Build loop wrapper
        $loop = $this->buildLoop($node);

        $allAttrs = trim($attrs . $events . $model);
        $attrStr = $allAttrs ? ' ' . $allAttrs : '';

        // Render children
        $innerHtml = '';
        foreach ($node->children as $child) {
            $innerHtml .= $this->renderNode($child, $doc, $depth + 1);
        }

        // Self-closing tag
        if ($node->selfClosing) {
            $result = "{$indent}<{$tag}{$attrStr} />";
        } else {
            $result = "{$indent}<{$tag}{$attrStr}>";
            if (!empty($innerHtml)) {
                $result .= "\n{$innerHtml}\n{$indent}";
            }
            $result .= "</{$tag}>";
        }

        // Wrap in conditional if needed
        if ($conditional) {
            $result = "{$indent}{$conditional}\n{$result}\n{$indent}<?php endif; ?>";
        }

        // Wrap in loop if needed
        if ($loop) {
            $result = "{$indent}{$loop}\n{$result}\n{$indent}<?php endforeach; ?>";
        }

        return $result;
    }

    /**
     * Render a TextNode to HTML.
     */
    private function renderText(TextNode $node): string
    {
        if (!$node->hasExpressions()) {
            return $node->text;
        }

        // Rebuild with interpolations
        $out = '';
        foreach ($node->interpolations as $seg) {
            if ($seg['type'] === 'expression') {
                $expr = trim($seg['value']);
                if (preg_match('/^\$[a-zA-Z_]\w*$/', $expr)) {
                    // Simple variable: {{ $count }} → $this->count
                    $var = ltrim($expr, '$');
                    $out .= '<?= $this->_e($this->' . $var . ') ?>';
                } else {
                    // Complex expression: rewrite bare vars, keep $this intact
                    $out .= '<?= $this->_e(' . $this->toThis($expr) . ') ?>';
                }
            } else {
                $out .= $seg['value'];
            }
        }
        return $out;
    }

    /**
     * Render a ComponentNode to its include + render call.
     */
    private function renderComponent(ComponentNode $node, ComponentDocument $doc, int $depth): string
    {
        $varName = '$__' . lcfirst($node->componentName) . '_' . uniqid();
        $namespace = 'Kestrel\\Components';

        // Build props array
        $propsParts = [];
        foreach ($node->props as $k => $v) {
            $propsParts[] = "'{$k}' => '{$v}'";
        }
        foreach ($node->propBindings as $k => $v) {
            $propsParts[] = "'{$k}' => {$v}";
        }
        $propsStr = implode(', ', $propsParts);

        $code = "<?php {$varName} = new \\{$namespace}\\{$node->componentName}(); {$varName}->_applyProps([{$propsStr}]);";

        if (!empty($node->slotContent)) {
            $escaped = addslashes($node->slotContent);
            $code .= " {$varName}->_setSlotContent('{$escaped}');";
        }

        $code .= " echo {$varName}->render(); ?>";

        return $code;
    }

    /**
     * Build HTML attributes string for an element.
     */
    private function buildAttributes(ElementNode $node): string
    {
        $parts = [];

        foreach ($node->attributes as $name => $value) {
            if ($value === true) {
                $parts[] = $name;
            } else {
                $parts[] = "{$name}=\"{$value}\"";
            }
        }

        // Dynamic bindings: :prop="expr" → prop="{echo expr}"
        foreach ($node->bindings as $prop => $expr) {
            $phpExpr = $this->convertBinding($expr);
            $parts[] = "{$prop}=\"{$phpExpr}\"";
        }

        return implode(' ', $parts);
    }

    /**
     * Build event handler attributes.
     */
    private function buildEvents(ElementNode $node): string
    {
        $parts = [];
        foreach ($node->events as $event => $method) {
            $safeMethod = htmlspecialchars($method, ENT_QUOTES);
            $parts[] = "on{$event}=\"kestrel.event('{$event}', '{$safeMethod}', this)\"";
        }
        return implode(' ', $parts);
    }

    /**
     * Build model binding.
     */
    private function buildModel(ElementNode $node): string
    {
        if ($node->model === null) return '';
        $prop = $node->model;
        return "value=\"<?= \$this->_e(\$this->{$prop}) ?>\" oninput=\"kestrel.model('{$prop}', this.value)\"";
    }

    /**
     * Build @if conditional wrapper.
     */
    private function buildConditional(ElementNode $node): string
    {
        if ($node->conditional === null) return '';
        $expr = $this->toThis($node->conditional);
        return "<?php if({$expr}): ?>";
    }

    /**
     * Build @foreach loop wrapper.
     */
    private function buildLoop(ElementNode $node): string
    {
        if ($node->loop === null) return '';
        // Rewrite the collection ($items → $this->items) but keep the
        // loop variable ($item) untouched.
        $parts = preg_split('/\s+as\s+/', $node->loop, 2);
        $collection = $this->toThis($parts[0] ?? '');
        $itemVar = trim($parts[1] ?? '');
        $expr = $itemVar !== '' ? "{$collection} as {$itemVar}" : $collection;
        return "<?php foreach({$expr}): ?>";
    }

    /**
     * Rewrite bare $var references to $this->var for component properties.
     * Skips $this (already a property access) and superglobals/excluded vars.
     */
    private function toThis(string $expr, array $exclude = []): string
    {
        $skip = ['this', 'GLOBALS', '_SERVER', '_GET', '_POST', '_REQUEST',
                 '_SESSION', '_COOKIE', '_FILES', '_ENV']; 
        return preg_replace_callback('/\$([a-zA-Z_]\w*)/', function ($m) use ($exclude, $skip) {
            if ($m[1] === 'this' || in_array($m[1], $skip, true) || in_array($m[1], $exclude, true)) {
                return $m[0];
            }
            return '$this->' . $m[1];
        }, $expr);
    }

    /**
     * Convert a binding expression to a PHP output expression.
     */
    private function convertBinding(string $expr): string
    {
        $expr = trim($expr);
        if (str_starts_with($expr, '$')) {
            $var = ltrim($expr, '$');
            return '<?= $this->_e($this->' . $var . ') ?>';
        }
        // Rewrite bare $var → $this->var inside complex expressions
        return '<?= $this->_e(' . $this->toThis($expr) . ') ?>';
    }

    /**
     * Render styles as a <style> tag.
     */
    private function renderStyles(ComponentDocument $doc): string
    {
        if (empty($doc->rawStyles)) return '';
        return "<style>\n{$doc->rawStyles}\n</style>";
    }
}
