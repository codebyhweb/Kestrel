<?php

namespace Kestrel\Engine\Renderer;

use Kestrel\Engine\IR\ComponentDocument;
use Kestrel\Engine\IR\IRNode;
use Kestrel\Engine\IR\ElementNode;
use Kestrel\Engine\IR\TextNode;
use Kestrel\Engine\IR\ComponentNode;

/**
 * Linux Platform Renderer.
 * 
 * Walks the IR tree and emits GTK 4 code (in XML/UI format).
 * 
 *   IR: Element(button) → GTK: <object class="GtkButton">
 *   IR: Element(div)    → GTK: <object class="GtkBox">
 *   IR: Element(h1)     → GTK: <object class="GtkLabel">
 * 
 * Produces valid GTK 4 UI description XML.
 */
class LinuxRenderer implements RendererInterface
{
    /**
     * HTML → GTK widget mapping.
     */
    const WIDGET_MAP = [
        'div' => 'GtkBox',
        'span' => 'GtkBox',
        'p' => 'GtkLabel',
        'h1' => 'GtkLabel',
        'h2' => 'GtkLabel',
        'h3' => 'GtkLabel',
        'button' => 'GtkButton',
        'input' => 'GtkEntry',
        'textarea' => 'GtkTextView',
        'img' => 'GtkImage',
        'label' => 'GtkLabel',
        'nav' => 'GtkBox',
        'header' => 'GtkBox',
        'footer' => 'GtkBox',
        'main' => 'GtkScrolledWindow',
        'section' => 'GtkBox',
        'ul' => 'GtkListView',
        'ol' => 'GtkListView',
        'li' => 'GtkLabel',
        'form' => 'GtkBox',
        'select' => 'GtkDropDown',
        'table' => 'GtkGrid',
        'a' => 'GtkLinkButton',
    ];

    public function getTarget(): string
    {
        return 'linux';
    }

    public function render(ComponentDocument $doc): string
    {
        if ($doc->templateTree === null) return '';

        $body = $this->renderNode($doc->templateTree, $doc, 2);

        return <<<XML
<!-- Kestrel → GTK 4 UI: {$doc->componentName} -->
<interface>
  <template class="{$doc->componentName}">
{$body}
  </template>
</interface>
XML;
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
        $widget = self::WIDGET_MAP[$tag] ?? 'GtkWidget';

        $mergedStyles = $doc->styleSheet->getMergedProperties($tag, explode(' ', $node->attributes['class'] ?? ''));
        $gtkAttrs = $this->buildGtkAttrs($mergedStyles, $tag, $node);

        $children = $this->renderChildren($node, $doc, $depth + 1);

        // Orientation for box
        $orientation = '';
        if ($widget === 'GtkBox') {
            $dir = $mergedStyles['flex-direction'] ?? 'row';
            $orientation = " orientation=\"" . ($dir === 'column' ? 'vertical' : 'horizontal') . "\"";
        }

        // Events
        $events = '';
        if (isset($node->events['click'])) {
            $events .= " on-click=\"{$node->events['click']}\"";
        }
        if (isset($node->events['change'])) {
            $events .= " on-changed=\"{$node->events['change']}\"";
        }

        // Label content
        $label = '';
        if (in_array($widget, ['GtkLabel', 'GtkButton', 'GtkLinkButton'])) {
            $text = $this->getTextContent($node);
            if ($text) {
                $label = " label=\"" . htmlspecialchars($text) . "\"";
            }
        }

        // Image source
        $src = '';
        if ($widget === 'GtkImage' && isset($node->attributes['src'])) {
            $src = " file=\"{$node->attributes['src']}\"";
        }

        if ($widget === 'GtkButton') {
            return "{$indent}<object class=\"{$widget}\"{$gtkAttrs}{$label}{$events} />";
        }

        if ($widget === 'GtkLabel') {
            return "{$indent}<object class=\"{$widget}\"{$gtkAttrs}{$label} />";
        }

        if ($widget === 'GtkEntry') {
            $placeholder = $node->attributes['placeholder'] ?? '';
            $model = $node->model ? " on-changed=\"{$node->model}\"" : '';
            return "{$indent}<object class=\"{$widget}\"{$gtkAttrs} placeholder-text=\"" . htmlspecialchars($placeholder) . "\"{$model} />";
        }

        if ($widget === 'GtkImage') {
            return "{$indent}<object class=\"{$widget}\"{$gtkAttrs}{$src} />";
        }

        if (empty(trim($children))) {
            return "{$indent}<object class=\"{$widget}\"{$gtkAttrs}{$orientation} />";
        }

        return <<<XML
{$indent}<object class="{$widget}"{$gtkAttrs}{$orientation}>
{$children}
{$indent}</object>
XML;
    }

    private function renderText(TextNode $node, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $text = trim($node->text);
        if (empty($text)) return '';

        if ($node->hasExpressions()) {
            $parts = [];
            foreach ($node->interpolations as $seg) {
                if ($seg['type'] === 'expression') {
                    $parts[] = '{' . ltrim(trim($seg['value']), '$') . '}';
                } else {
                    $parts[] = $seg['value'];
                }
            }
            return "{$indent}<object class=\"GtkLabel\" label=\"" . htmlspecialchars(implode('', $parts)) . "\" />";
        }

        return "{$indent}<object class=\"GtkLabel\" label=\"" . htmlspecialchars($text) . "\" />";
    }

    private function renderNativeComponent(ComponentNode $node, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        return "{$indent}<!-- Component: {$node->componentName} -->";
    }

    private function renderChildren(ElementNode $node, ComponentDocument $doc, int $depth): string
    {
        $out = '';
        foreach ($node->children as $child) {
            $out .= $this->renderNode($child, $doc, $depth) . "\n";
        }
        return rtrim($out);
    }

    private function getTextContent(ElementNode $node): string
    {
        $text = '';
        foreach ($node->children as $child) {
            if ($child instanceof TextNode) {
                $text .= $child->text;
            }
        }
        return trim($text);
    }

    private function buildGtkAttrs(array $styles, string $tag, ElementNode $node): string
    {
        $attrs = '';

        // Width/height
        if (isset($styles['width'])) $attrs .= ' width-request="' . (int)$styles['width'] . '"';
        if (isset($styles['height'])) $attrs .= ' height-request="' . (int)$styles['height'] . '"';

        // Margins
        if (isset($styles['margin'])) $attrs .= ' margin="' . (int)$styles['margin'] . '"';
        if (isset($styles['margin-top'])) $attrs .= ' margin-top="' . (int)$styles['margin-top'] . '"';
        if (isset($styles['margin-bottom'])) $attrs .= ' margin-bottom="' . (int)$styles['margin-bottom'] . '"';

        // CSS classes
        if (isset($node->attributes['class'])) {
            $attrs .= ' css-classes="' . $node->attributes['class'] . '"';
        }

        // Heading markup
        if (in_array($tag, ['h1', 'h2', 'h3'])) {
            $attrs .= ' css-classes="heading heading-' . substr($tag, 1) . '"';
        }

        // Hexpand for flex items
        if (isset($styles['display']) && $styles['display'] === 'flex') {
            $attrs .= ' hexpand="True"';
        }

        return $attrs;
    }
}
