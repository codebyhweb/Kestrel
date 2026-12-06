<?php

namespace Kestrel\Engine\Renderer;

use Kestrel\Engine\IR\ComponentDocument;
use Kestrel\Engine\IR\IRNode;
use Kestrel\Engine\IR\ElementNode;
use Kestrel\Engine\IR\TextNode;
use Kestrel\Engine\IR\ComponentNode;
use Kestrel\Engine\IR\SlotNode;

/**
 * Android Platform Renderer.
 * 
 * Walks the IR tree and emits Android native UI.
 * 
 *   IR: Element(button) → Android: <com.google.android.material.button.MaterialButton ... />
 *   IR: Element(div)    → Android: <LinearLayout ... />
 *   IR: Element(img)    → Android: <ImageView ... />
 * 
 * Produces XML layout files compatible with Jetpack Compose
 * or traditional Android XML layouts.
 */
class AndroidRenderer implements RendererInterface
{
    /**
     * HTML → Android widget mapping.
     */
    const WIDGET_MAP = [
        'div' => 'android.widget.LinearLayout',
        'span' => 'android.widget.TextView',
        'p' => 'android.widget.TextView',
        'h1' => 'android.widget.TextView',
        'h2' => 'android.widget.TextView',
        'h3' => 'android.widget.TextView',
        'button' => 'com.google.android.material.button.MaterialButton',
        'input' => 'com.google.android.material.textfield.TextInputEditText',
        'textarea' => 'android.widget.EditText',
        'img' => 'android.widget.ImageView',
        'label' => 'android.widget.TextView',
        'ul' => 'android.widget.LinearLayout',
        'ol' => 'android.widget.LinearLayout',
        'li' => 'android.widget.TextView',
        'a' => 'android.widget.TextView',
        'nav' => 'com.google.android.material.navigation.NavigationView',
        'header' => 'android.widget.LinearLayout',
        'footer' => 'android.widget.LinearLayout',
        'section' => 'android.widget.LinearLayout',
        'main' => 'android.widget.ScrollView',
        'table' => 'android.widget.TableLayout',
        'tr' => 'android.widget.TableRow',
        'td' => 'android.widget.TextView',
        'form' => 'android.widget.ScrollView',
        'select' => 'android.widget.Spinner',
    ];

    public function getTarget(): string
    {
        return 'android';
    }

    public function render(ComponentDocument $doc): string
    {
        if ($doc->templateTree === null) return '';

        $body = $this->renderNode($doc->templateTree, $doc, 1);

        // Wrap in Android XML layout
        $attrs = $this->platformAttrs($doc);

        return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<!-- Kestrel → Android Layout: {$doc->componentName} -->
<androidx.constraintlayout.widget.ConstraintLayout
    xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:app="http://schemas.android.com/apk/res-auto"
    android:layout_width="match_parent"
    android:layout_height="match_parent"
    {$attrs}>

{$body}

</androidx.constraintlayout.widget.ConstraintLayout>
XML;
    }

    private function renderNode(IRNode $node, ComponentDocument $doc, int $depth): string
    {
        return match ($node->type) {
            'element' => $this->renderElement($node, $doc, $depth),
            'text' => $this->renderText($node),
            'component' => $this->renderNativeComponent($node, $doc, $depth),
            default => '',
        };
    }

    private function renderElement(ElementNode $node, ComponentDocument $doc, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $tag = strtolower($node->tag);
        $widget = self::WIDGET_MAP[$tag] ?? 'android.widget.View';

        // Build Android attributes
        $attrs = $this->buildAndroidAttrs($node, $tag, $doc);

        // Handle conditional
        if ($node->conditional) {
            return "{$indent}<!-- @if {$node->conditional} -->\n{$indent}<{$widget}{$attrs}>\n{$this->renderChildren($node, $doc, $depth + 1)}\n{$indent}</{$widget}>\n{$indent}<!-- @endif -->";
        }

        // Handle loop
        if ($node->loop) {
            return "{$indent}<!-- @foreach {$node->loop} -->\n{$indent}<{$widget}{$attrs}>\n{$this->renderChildren($node, $doc, $depth + 1)}\n{$indent}</{$widget}>\n{$indent}<!-- @endforeach -->";
        }

        $children = $this->renderChildren($node, $doc, $depth + 1);

        if (empty(trim($children))) {
            return "{$indent}<{$widget}{$attrs} />";
        }

        return "{$indent}<{$widget}{$attrs}>\n{$children}\n{$indent}</{$widget}>";
    }

    private function renderText(TextNode $node): string
    {
        // For Android, text nodes inside a container become TextViews
        if ($node->hasExpressions()) {
            $text = '';
            foreach ($node->interpolations as $seg) {
                if ($seg['type'] === 'expression') {
                    $text .= '{' . trim($seg['value'], '$ ') . '}';
                } else {
                    $text .= $seg['value'];
                }
            }
            return '    <android.widget.TextView android:text="' . htmlspecialchars(trim($text)) . '" />';
        }

        $text = trim($node->text);
        if (empty($text)) return '';
        return '    <android.widget.TextView android:text="' . htmlspecialchars($text) . '" />';
    }

    private function renderChildren(ElementNode $node, ComponentDocument $doc, int $depth): string
    {
        $out = '';
        foreach ($node->children as $child) {
            $out .= $this->renderNode($child, $doc, $depth) . "\n";
        }
        return rtrim($out);
    }

    private function renderNativeComponent(ComponentNode $node, ComponentDocument $doc, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $props = '';
        foreach ($node->props as $k => $v) {
            $props .= " app:{$k}=\"{$v}\"";
        }
        return "{$indent}<!-- Component: {$node->componentName}{$props} -->";
    }

    private function buildAndroidAttrs(ElementNode $node, string $tag, ComponentDocument $doc): string
    {
        $attrs = '';

        // Map inline styles to Android attributes
        $mergedStyles = $doc->styleSheet->getMergedProperties($tag, explode(' ', $node->attributes['class'] ?? ''));

        // Width/height
        $attrs .= ' android:layout_width="' . ($mergedStyles['width'] ?? 'wrap_content') . '"';
        $attrs .= ' android:layout_height="' . ($mergedStyles['height'] ?? 'wrap_content') . '"';

        // Margins
        if (isset($mergedStyles['margin'])) $attrs .= ' android:layout_margin="' . $mergedStyles['margin'] . '"';
        if (isset($mergedStyles['margin-top'])) $attrs .= ' android:layout_marginTop="' . $mergedStyles['margin-top'] . '"';
        if (isset($mergedStyles['margin-bottom'])) $attrs .= ' android:layout_marginBottom="' . $mergedStyles['margin-bottom'] . '"';

        // Padding
        if (isset($mergedStyles['padding'])) $attrs .= ' android:padding="' . $mergedStyles['padding'] . '"';

        // Background
        if (isset($mergedStyles['background'])) {
            $color = $mergedStyles['background'];
            $attrs .= ' android:background="' . $this->cssColorToAndroid($color) . '"';
        }

        // Text color
        if (isset($mergedStyles['color'])) {
            $attrs .= ' android:textColor="' . $this->cssColorToAndroid($mergedStyles['color']) . '"';
        }

        // Font size
        if (isset($mergedStyles['font-size'])) {
            $size = $mergedStyles['font-size'];
            $attrs .= ' android:textSize="' . $size . '"';
        }

        // Font weight — h1, h2, h3 get textAppearance
        if (in_array($tag, ['h1', 'h2', 'h3'])) {
            $level = substr($tag, 1);
            $attrs .= " android:textStyle=\"bold\"";
            $attrs .= " android:textSize=\"" . (32 - ($level - 1) * 4) . "sp\"";
        }

        // Flex direction → orientation
        if (isset($mergedStyles['display']) && $mergedStyles['display'] === 'flex') {
            $dir = $mergedStyles['flex-direction'] ?? 'row';
            $attrs .= ' android:orientation="' . ($dir === 'column' ? 'vertical' : 'horizontal') . '"';
        }

        // Gravity from flex alignment
        if (isset($mergedStyles['justify-content'])) {
            $g = $mergedStyles['justify-content'];
            $attrs .= ' android:gravity="' . match ($g) {
                'center' => 'center',
                'flex-start' => 'start',
                'flex-end' => 'end',
                'space-between' => 'space_between',
                default => 'center',
            } . '"';
        }

        // ID from class or id attribute
        if (isset($node->attributes['id'])) {
            $attrs .= ' android:id="@+id/' . $node->attributes['id'] . '"';
        }

        return $attrs;
    }

    /**
     * Convert CSS color names/hex to Android color format.
     */
    private function cssColorToAndroid(string $color): string
    {
        $color = trim($color);

        // Named colors
        $named = [
            'blue' => '#FF0000FF',
            'red' => '#FFFF0000',
            'green' => '#FF00FF00',
            'black' => '#FF000000',
            'white' => '#FFFFFFFF',
            'gray' => '#FF888888',
            'grey' => '#FF888888',
        ];

        if (isset($named[strtolower($color)])) {
            return $named[strtolower($color)];
        }

        // Add alpha if missing
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return '#FF' . substr($color, 1);
        }

        return $color;
    }

    /**
     * Platform-level Android attributes.
     */
    private function platformAttrs(ComponentDocument $doc): string
    {
        $attrs = '';
        $styles = $doc->styleSheet->getProperties('body');
        if (isset($styles['background'])) {
            $attrs .= ' android:background="' . $this->cssColorToAndroid($styles['background']) . '"';
        }
        return $attrs;
    }
}
