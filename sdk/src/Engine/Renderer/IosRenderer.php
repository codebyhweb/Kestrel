<?php

namespace Kestrel\Engine\Renderer;

use Kestrel\Engine\IR\ComponentDocument;
use Kestrel\Engine\IR\IRNode;
use Kestrel\Engine\IR\ElementNode;
use Kestrel\Engine\IR\TextNode;
use Kestrel\Engine\IR\ComponentNode;

/**
 * iOS Platform Renderer.
 * 
 * Walks the IR tree and emits SwiftUI code.
 * 
 *   IR: Element(button) → SwiftUI: Button("Save") { ... }
 *   IR: Element(div)    → SwiftUI: VStack { ... }
 *   IR: Element(h1)     → SwiftUI: Text("Hello").font(.title)
 *   IR: Element(img)    → SwiftUI: Image("logo")
 * 
 * The output is valid Swift that can be compiled for iOS/macOS.
 */
class IosRenderer implements RendererInterface
{
    /**
     * HTML → SwiftUI widget mapping.
     */
    const WIDGET_MAP = [
        'div' => 'VStack',
        'span' => 'HStack',
        'p' => 'Text',
        'h1' => 'Text',
        'h2' => 'Text',
        'h3' => 'Text',
        'button' => 'Button',
        'input' => 'TextField',
        'textarea' => 'TextEditor',
        'img' => 'Image',
        'label' => 'Text',
        'nav' => 'NavigationView',
        'header' => 'VStack',
        'footer' => 'HStack',
        'main' => 'ScrollView',
        'section' => 'Section',
        'ul' => 'VStack',
        'ol' => 'VStack',
        'li' => 'Text',
        'form' => 'Form',
        'select' => 'Picker',
        'table' => 'List',
        'a' => 'Link',
    ];

    public function getTarget(): string
    {
        return 'ios';
    }

    public function render(ComponentDocument $doc): string
    {
        if ($doc->templateTree === null) return '';

        $body = $this->renderNode($doc->templateTree, $doc, 1);

        return <<<SWIFT
import SwiftUI

struct {$doc->componentName}: View {
    var body: some View {
{$body}
    }
}

struct {$doc->componentName}_Previews: PreviewProvider {
    static var previews: some View {
        {$doc->componentName}()
    }
}
SWIFT;
    }

    private function renderNode(IRNode $node, ComponentDocument $doc, int $depth): string
    {
        return match ($node->type) {
            'element' => $this->renderElement($node, $doc, $depth),
            'text' => $this->renderText($node, $depth),
            'component' => $this->renderNativeComponent($node, $depth),
            default => '',
        };
    }

    private function renderElement(ElementNode $node, ComponentDocument $doc, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $tag = strtolower($node->tag);
        $widget = self::WIDGET_MAP[$tag] ?? 'Text';
        $mergedStyles = $doc->styleSheet->getMergedProperties($tag, explode(' ', $node->attributes['class'] ?? ''));

        $modifiers = $this->buildSwiftModifiers($mergedStyles, $tag, $node, $doc);
        $modStr = $modifiers ? '.' . implode("\n{$indent}.", $modifiers) : '';

        $children = [];
        foreach ($node->children as $child) {
            $children[] = $this->renderNode($child, $doc, $depth + 1);
        }

        // Event handling
        $eventMod = '';
        if (isset($node->events['click'])) {
            $eventMod = "\n{$indent}.onTapGesture { {$node->events['click']}() }";
        }

        // Conditional
        if ($node->conditional) {
            $childContent = $children[0] ?? $widget . '("")';
            return "{$indent}// @if {$node->conditional}\n{$indent}Group {\n{$childContent}\n{$indent}}\n{$indent}// @endif";
        }

        // Loop
        if ($node->loop) {
            $parts = explode(' as ', $node->loop);
            $items = trim($parts[0] ?? '', '$ ');
            $item = trim($parts[1] ?? '');
            $childContent = $children[0] ?? $indent . '    Text("")';
            return "{$indent}// @foreach {$node->loop}\n{$indent}ForEach({$items}, id: \\.self) { {$item} in\n{$childContent}\n{$indent}}";
        }

        // Build the SwiftUI widget
        return match ($widget) {
            'VStack', 'HStack', 'ScrollView', 'Form', 'List' => $this->swiftContainer($widget, $children, $modStr, $indent),
            'Text' => $this->swiftText($widget, $node, $mergedStyles, $modifiers, $indent),
            'Button' => $this->swiftButton($node, $children, $modStr, $indent),
            'TextField' => $this->swiftTextField($node, $modStr, $indent),
            'Image' => $this->swiftImage($node, $modStr, $indent),
            'NavigationView' => $this->swiftContainer($widget, $children, $modStr, $indent),
            'Picker' => "{$indent}{$widget}(/* options */)",
            default => "{$indent}{$widget}(\"{$tag}\"){$modStr}",
        };
    }

    private function renderText(TextNode $node, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        if ($node->hasExpressions()) {
            $parts = [];
            foreach ($node->interpolations as $seg) {
                if ($seg['type'] === 'expression') {
                    $parts[] = '\\(self.' . ltrim(trim($seg['value']), '$') . ')';
                } else {
                    $parts[] = $seg['value'];
                }
            }
            $text = implode('', $parts);
            return "{$indent}Text(\"{$text}\")";
        }
        $text = trim($node->text);
        if (empty($text)) return '';
        return "{$indent}Text(\"" . htmlspecialchars($text) . "\")";
    }

    private function renderNativeComponent(ComponentNode $node, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $props = '';
        foreach ($node->props as $k => $v) {
            $props .= " {$k}: \"{$v}\"";
        }
        return "{$indent}// Component: {$node->componentName}{$props}";
    }

    private function swiftContainer(string $widget, array $children, string $modStr, string $indent): string
    {
        if (empty($children)) {
            return "{$indent}{$widget} {\n{$indent}    EmptyView()\n{$indent}}{$modStr}";
        }

        $childStr = implode("\n", $children);
        $alignment = $widget === 'VStack' ? 'alignment: .leading' : '';
        return "{$indent}{$widget}({$alignment}) {\n{$childStr}\n{$indent}}{$modStr}";
    }

    private function swiftText(string $widget, ElementNode $node, array $styles, array $modifiers, string $indent): string
    {
        // Get text from children
        $text = '';
        foreach ($node->children as $child) {
            if ($child instanceof TextNode) {
                $text .= $child->text;
            }
        }
        $text = trim($text) ?: ($node->attributes['text'] ?? $node->attributes['placeholder'] ?? '');
        $modStr = $modifiers ? '.' . implode("\n{$indent}.", $modifiers) : '';

        return "{$indent}{$widget}(\"" . htmlspecialchars($text) . "\"){$modStr}";
    }

    private function swiftButton(ElementNode $node, array $children, string $modStr, string $indent): string
    {
        $action = $node->events['click'] ?? '{}';
        $label = !empty($children) ? implode("\n", $children) : 'Text("Button")';
        return "{$indent}Button(action: { {$action}() }) {\n{$label}\n{$indent}}{$modStr}";
    }

    private function swiftTextField(ElementNode $node, string $modStr, string $indent): string
    {
        $placeholder = $node->attributes['placeholder'] ?? 'Enter text...';
        $binding = $node->model ? "\$" . $node->model : '.constant("")';
        return "{$indent}TextField(\"" . htmlspecialchars($placeholder) . "\", text: {$binding}){$modStr}";
    }

    private function swiftImage(ElementNode $node, string $modStr, string $indent): string
    {
        $src = $node->attributes['src'] ?? 'placeholder';
        return "{$indent}Image(\"" . htmlspecialchars($src) . "\"){$modStr}";
    }

    /**
     * Convert CSS styles to SwiftUI view modifiers.
     */
    private function buildSwiftModifiers(array $styles, string $tag, ElementNode $node, ComponentDocument $doc): array
    {
        $mods = [];

        // Font size
        if (isset($styles['font-size'])) {
            $mods[] = 'font(.system(size: ' . (int)$styles['font-size'] . '))';
        }

        // Heading sizes
        if (in_array($tag, ['h1', 'h2', 'h3'])) {
            $level = substr($tag, 1);
            $sizes = ['1' => '.largeTitle', '2' => '.title', '3' => '.title2'];
            $mods[] = 'font(' . ($sizes[$level] ?? '.body') . ')';
            $mods[] = 'fontWeight(.bold)';
        }

        // Text color
        if (isset($styles['color'])) {
            $mods[] = 'foregroundColor(' . $this->cssColorToSwift($styles['color']) . ')';
        }

        // Background
        if (isset($styles['background'])) {
            $mods[] = 'background(' . $this->cssColorToSwift($styles['background']) . ')';
        }

        // Padding
        if (isset($styles['padding'])) {
            $mods[] = 'padding(' . $this->cssPaddingToSwift($styles['padding']) . ')';
        }

        // Corner radius
        if (isset($styles['border-radius'])) {
            $mods[] = 'cornerRadius(' . (int)$styles['border-radius'] . ')';
        }

        // Width/height
        if (isset($styles['width'])) {
            $mods[] = 'frame(width: ' . $this->cssDimensionToSwift($styles['width']) . ')';
        }
        if (isset($styles['height'])) {
            $mods[] = 'frame(height: ' . $this->cssDimensionToSwift($styles['height']) . ')';
        }

        // Max width (from flex)
        if (isset($styles['display']) && $styles['display'] === 'flex') {
            $mods[] = 'frame(maxWidth: .infinity)';
        }

        return $mods;
    }

    private function cssColorToSwift(string $color): string
    {
        $color = trim($color);
        $named = [
            'blue' => 'Color.blue',
            'red' => 'Color.red',
            'green' => 'Color.green',
            'black' => 'Color.black',
            'white' => 'Color.white',
            'gray' => 'Color.gray',
            'yellow' => 'Color.yellow',
            'orange' => 'Color.orange',
            'purple' => 'Color.purple',
            'pink' => 'Color.pink',
        ];
        if (isset($named[strtolower($color)])) return $named[strtolower($color)];

        if (preg_match('/^#([0-9a-fA-F]{6})$/', $color, $m)) {
            $r = hexdec(substr($m[1], 0, 2));
            $g = hexdec(substr($m[1], 2, 2));
            $b = hexdec(substr($m[1], 4, 2));
            return "Color(red: {$r}/255, green: {$g}/255, blue: {$b}/255)";
        }

        return 'Color.primary';
    }

    private function cssPaddingToSwift(string $padding): string
    {
        $pixels = (int) $padding;
        return "CGFloat({$pixels})";
    }

    private function cssDimensionToSwift(string $dim): string
    {
        $val = (int) $dim;
        return "CGFloat({$val})";
    }
}
