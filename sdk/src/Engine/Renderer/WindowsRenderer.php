<?php

namespace Kestrel\Engine\Renderer;

use Kestrel\Engine\IR\ComponentDocument;
use Kestrel\Engine\IR\IRNode;
use Kestrel\Engine\IR\ElementNode;
use Kestrel\Engine\IR\TextNode;
use Kestrel\Engine\IR\ComponentNode;

/**
 * Windows Platform Renderer.
 * 
 * Walks the IR tree and emits WinUI 3 / XAML code.
 * 
 *   IR: Element(button) → XAML: <Button Content="Save" />
 *   IR: Element(div)    → XAML: <StackPanel />
 *   IR: Element(h1)     → XAML: <TextBlock Text="Hello" FontSize="32" />
 *   IR: Element(img)    → XAML: <Image Source="logo.png" />
 * 
 * Produces valid XAML for Windows UI 3 (WinUI) applications.
 */
class WindowsRenderer implements RendererInterface
{
    /**
     * HTML → WinUI widget mapping.
     */
    const WIDGET_MAP = [
        'div' => 'StackPanel',
        'span' => 'StackPanel',
        'p' => 'TextBlock',
        'h1' => 'TextBlock',
        'h2' => 'TextBlock',
        'h3' => 'TextBlock',
        'button' => 'Button',
        'input' => 'TextBox',
        'textarea' => 'TextBox',
        'img' => 'Image',
        'label' => 'TextBlock',
        'nav' => 'NavigationView',
        'header' => 'StackPanel',
        'footer' => 'StackPanel',
        'main' => 'ScrollViewer',
        'section' => 'StackPanel',
        'ul' => 'ItemsRepeater',
        'ol' => 'ItemsRepeater',
        'li' => 'TextBlock',
        'form' => 'StackPanel',
        'select' => 'ComboBox',
        'table' => 'Grid',
        'tr' => 'Grid',
        'td' => 'TextBlock',
        'a' => 'HyperlinkButton',
    ];

    public function getTarget(): string
    {
        return 'windows';
    }

    public function render(ComponentDocument $doc): string
    {
        if ($doc->templateTree === null) return '';

        $body = $this->renderNode($doc->templateTree, $doc, 2);

        return <<<XAML
<!-- Kestrel → WinUI XAML: {$doc->componentName} -->
<Page
    xmlns="http://schemas.microsoft.com/winfx/2006/xaml/presentation"
    xmlns:x="http://schemas.microsoft.com/winfx/2006/xaml">

{$body}

</Page>
XAML;
    }

    private function renderNode(IRNode $node, ComponentDocument $doc, int $depth): string
    {
        return match ($node->type) {
            'element' => $this->renderElement($node, $doc, $depth),
            'text' => $this->renderText($node),
            'component' => $this->renderNativeComponent($node, $depth),
            default => '',
        };
    }

    private function renderElement(ElementNode $node, ComponentDocument $doc, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $tag = strtolower($node->tag);
        $widget = self::WIDGET_MAP[$tag] ?? 'ContentControl';

        $mergedStyles = $doc->styleSheet->getMergedProperties($tag, explode(' ', $node->attributes['class'] ?? ''));
        $xamlAttrs = $this->buildXamlAttrs($mergedStyles, $tag, $node);

        switch ($widget) {
            case 'StackPanel':
            case 'ScrollViewer':
            case 'Grid':
                $children = $this->renderChildren($node, $doc, $depth + 1);
                $orientation = '';
                if (isset($mergedStyles['flex-direction']) && $mergedStyles['flex-direction'] === 'column') {
                    $orientation = ' Orientation="Vertical"';
                } elseif ($widget === 'StackPanel') {
                    $orientation = ' Orientation="Vertical"';
                }
                if (empty(trim($children))) {
                    return "{$indent}<{$widget}{$xamlAttrs}{$orientation} />";
                }
                return "{$indent}<{$widget}{$xamlAttrs}{$orientation}>\n{$children}\n{$indent}</{$widget}>";

            case 'TextBlock':
                $content = $this->getTextContent($node);
                if ($node->model) {
                    return "{$indent}<{$widget}{$xamlAttrs} Text=\"{binding {$node->model}}\" />";
                }
                return "{$indent}<{$widget}{$xamlAttrs}" . ($content ? " Text=\"" . htmlspecialchars($content) . "\"" : "") . " />";

            case 'Button':
                $content = $this->getTextContent($node);
                $click = isset($node->events['click']) ? " Click=\"{$node->events['click']}\"" : '';
                return "{$indent}<{$widget}{$xamlAttrs}{$click}" . ($content ? " Content=\"" . htmlspecialchars($content) . "\"" : "") . " />";

            case 'TextBox':
                $placeholder = $node->attributes['placeholder'] ?? '';
                $model = $node->model ? " Text=\"{binding {$node->model}, Mode=TwoWay}\"" : '';
                return "{$indent}<{$widget}{$xamlAttrs}{$model} PlaceholderText=\"" . htmlspecialchars($placeholder) . "\" />";

            case 'Image':
                $src = $node->attributes['src'] ?? '';
                return "{$indent}<{$widget}{$xamlAttrs} Source=\"" . htmlspecialchars($src) . "\" />";

            case 'ItemsRepeater':
                return "{$indent}<{$widget}{$xamlAttrs}>\n{$indent}    <!-- items: {$node->loop} -->\n{$indent}</{$widget}>";

            default:
                return "{$indent}<{$widget}{$xamlAttrs} />";
        }
    }

    private function renderText(TextNode $node): string
    {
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
            return '<Run Text="' . htmlspecialchars(implode('', $parts)) . '" />';
        }

        return '<Run Text="' . htmlspecialchars($text) . '" />';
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

    private function buildXamlAttrs(array $styles, string $tag, ElementNode $node): string
    {
        $attrs = '';

        // Width/height
        if (isset($styles['width'])) $attrs .= ' Width="' . $styles['width'] . '"';
        if (isset($styles['height'])) $attrs .= ' Height="' . $styles['height'] . '"';
        if (isset($styles['max-width'])) $attrs .= ' MaxWidth="' . $styles['max-width'] . '"';

        // Margins
        if (isset($styles['margin'])) $attrs .= ' Margin="' . $styles['margin'] . '"';

        // Padding
        if (isset($styles['padding'])) $attrs .= ' Padding="' . $styles['padding'] . '"';

        // Background
        if (isset($styles['background'])) {
            $attrs .= ' Background="' . $this->cssColorToXaml($styles['background']) . '"';
        }

        // Foreground
        if (isset($styles['color'])) {
            $attrs .= ' Foreground="' . $this->cssColorToXaml($styles['color']) . '"';
        }

        // Font size
        if (isset($styles['font-size'])) {
            $attrs .= ' FontSize="' . (int)$styles['font-size'] . '"';
        }

        // Font weight for headings
        if (in_array($tag, ['h1', 'h2', 'h3'])) {
            $attrs .= ' FontWeight="Bold"';
            $level = substr($tag, 1);
            $attrs .= ' FontSize="' . (36 - ($level - 1) * 4) . '"';
        }

        // Horizontal alignment
        if (isset($styles['text-align'])) {
            $attrs .= ' HorizontalAlignment="' . ucfirst($styles['text-align']) . '"';
        }

        // Corner radius
        if (isset($styles['border-radius'])) {
            $attrs .= ' CornerRadius="' . $styles['border-radius'] . '"';
        }

        return $attrs;
    }

    private function cssColorToXaml(string $color): string
    {
        $color = trim($color);
        $named = [
            'blue' => 'Blue', 'red' => 'Red', 'green' => 'Green',
            'black' => 'Black', 'white' => 'White', 'gray' => 'Gray',
            'yellow' => 'Yellow', 'orange' => 'Orange', 'purple' => 'Purple',
        ];
        if (isset($named[strtolower($color)])) return $named[strtolower($color)];

        if (preg_match('/^#([0-9a-fA-F]{6})$/', $color, $m)) {
            return "#{$m[1]}";
        }

        return 'Transparent';
    }
}
