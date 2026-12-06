<?php

namespace Kestrel\Engine\Parser;

use Kestrel\Engine\IR\ElementNode;
use Kestrel\Engine\IR\TextNode;
use Kestrel\Engine\IR\ComponentNode;
use Kestrel\Engine\IR\SlotNode;
use Kestrel\Engine\IR\IRNode;

/**
 * Kestrel HTML → IR Parser.
 * 
 * Converts template HTML into a tree of IR nodes.
 * This is NOT regex-based — it's a proper tokenizer + recursive descent parser.
 * 
 * Handles:
 *   - Standard HTML elements: <div>, <h1>, <button>
 *   - Kestrel components: <Button />, <Card>...</Card>
 *   - Directives: @click, @model, @if, @foreach
 *   - Dynamic bindings: :prop="expr"
 *   - Interpolations: {{ $var }}
 *   - Self-closing tags: <img />
 *   - Slots: <slot />
 */
class HtmlParser
{
    /** Standard void/self-closing HTML tags */
    const VOID_TAGS = ['br', 'hr', 'img', 'input', 'meta', 'link', 'area', 'base', 'col', 'embed', 'source', 'track', 'wbr'];

    /** Standard HTML tags (lowercase = not Kestrel components) */
    const HTML_TAGS = [
        'div', 'span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'button', 'input', 'textarea', 'select', 'option',
        'img', 'video', 'audio', 'source', 'picture',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'form', 'label', 'fieldset', 'legend',
        'header', 'footer', 'nav', 'main', 'section', 'article', 'aside',
        'figure', 'figcaption', 'details', 'summary',
        'mark', 'code', 'pre', 'blockquote', 'cite',
        'strong', 'em', 'b', 'i', 'u', 's', 'small', 'sub', 'sup',
        'br', 'hr', 'wbr',
        'iframe', 'canvas', 'svg', 'math',
    ];

    private string $input;
    private int $pos = 0;
    private int $line = 1;

    /**
     * Parse a template string into an array of root IR nodes.
     * 
     * @return IRNode[]
     */
    public function parse(string $input): array
    {
        $this->input = $input;
        $this->pos = 0;
        $this->line = 1;

        return $this->parseNodes();
    }

    /**
     * Parse a sequence of nodes until end of input or closing tag.
     */
    private function parseNodes(?string $untilTag = null): array
    {
        $nodes = [];

        while ($this->pos < strlen($this->input)) {
            // Check if we've reached the closing tag we're waiting for
            if ($untilTag && $this->peekClosingTag($untilTag)) {
                break;
            }

            // Skip whitespace-only content between tags
            $this->skipWhitespace();

            if ($this->pos >= strlen($this->input)) break;

            // Check for closing tag
            if ($this->input[$this->pos] === '<') {
                $next = $this->peek(2);

                // Closing tag </...>
                if (strlen($next) >= 2 && $next[1] === '/') {
                    break;
                }

                // Directive block: @if, @foreach, @php
                if (strlen($next) >= 2 && $next[1] === '@') {
                    break;
                }

                // Opening tag
                $node = $this->parseElement();
                if ($node !== null) {
                    $nodes[] = $node;
                }
                continue;
            }

            // Text content (may include {{ expressions }})
            $text = $this->parseText();
            if ($text !== null) {
                $nodes[] = $text;
            }
        }

        return $nodes;
    }

    /**
     * Parse a single element: <tagname attrs>...</tagname> or <tagname />
     */
    private function parseElement(): ?IRNode
    {
        if ($this->pos >= strlen($this->input) || $this->input[$this->pos] !== '<') {
            return null;
        }

        $startPos = $this->pos;
        $this->pos++; // skip '<'

        $tagName = $this->parseTagName();
        if (empty($tagName)) {
            $this->pos = $startPos + 1;
            return null;
        }

        // <slot /> or <slot>
        if (strtolower($tagName) === 'slot') {
            $this->skipWhitespace();
            $this->expect('>', true); // skip /> or >
            return new SlotNode();
        }

        // Parse attributes
        $attrs = $this->parseAttributes();

        // Check for self-closing
        $this->skipWhitespace();
        $selfClosing = false;
        if ($this->pos < strlen($this->input) && $this->input[$this->pos] === '/') {
            $selfClosing = true;
            $this->pos++;
        }

        $this->expect('>');

        // Determine if this is a Kestrel component or standard HTML
        $isComponent = $this->isComponentTag($tagName);

        if ($isComponent) {
            return $this->buildComponentNode($tagName, $attrs, $selfClosing);
        }

        $node = new ElementNode(strtolower($tagName));
        $node->selfClosing = $selfClosing || in_array(strtolower($tagName), self::VOID_TAGS);

        // Apply attributes
        $this->applyAttributes($node, $attrs);

        // Parse children if not self-closing
        if (!$node->selfClosing) {
            $node->children = $this->parseNodes(strtolower($tagName));
            $this->expectClosingTag(strtolower($tagName));
        }

        return $node;
    }

    /**
     * Build a ComponentNode from parsed tag info.
     */
    private function buildComponentNode(string $tagName, array $attrs, bool $selfClosing): ComponentNode
    {
        $node = new ComponentNode($tagName);
        $node->selfClosing = $selfClosing;

        foreach ($attrs as $attr) {
            $name = $attr['name'];
            $value = $attr['value'] ?? true;

            // :prop dynamic binding
            if (str_starts_with($name, ':')) {
                $propName = substr($name, 1);
                $node->propBindings[$propName] = $value;
            } else {
                $node->props[$name] = $value;
            }
        }

        // Parse slot content if not self-closing
        if (!$selfClosing) {
            $slotNodes = $this->parseNodes($tagName);

            // Serialize slot nodes back to string for now
            $node->slotNodes = $slotNodes;
            $node->slotContent = $this->serializeSlotNodes($slotNodes);

            $this->expectClosingTag($tagName);
        }

        return $node;
    }

    /**
     * Serialize child nodes into a string for slot content.
     */
    private function serializeSlotNodes(array $nodes): string
    {
        $out = '';
        foreach ($nodes as $node) {
            if ($node instanceof TextNode) {
                $out .= $node->text;
            } elseif ($node instanceof ElementNode) {
                $out .= $this->serializeElement($node);
            } elseif ($node instanceof ComponentNode) {
                $out .= $this->serializeComponent($node);
            }
        }
        return $out;
    }

    private function serializeElement(ElementNode $node): string
    {
        $attrs = '';
        foreach ($node->attributes as $k => $v) {
            $attrs .= " {$k}=\"{$v}\"";
        }
        foreach ($node->events as $ev => $method) {
            $attrs .= " @{$ev}=\"{$method}\"";
        }
        if ($node->model) {
            $attrs .= " @model=\"{$node->model}\"";
        }

        $inner = '';
        foreach ($node->children as $child) {
            if ($child instanceof TextNode) {
                $inner .= $child->text;
            } elseif ($child instanceof ElementNode) {
                $inner .= $this->serializeElement($child);
            }
        }

        if ($node->selfClosing) {
            return "<{$node->tag}{$attrs} />";
        }
        return "<{$node->tag}{$attrs}>{$inner}</{$node->tag}>";
    }

    private function serializeComponent(ComponentNode $node): string
    {
        $attrs = '';
        foreach ($node->props as $k => $v) {
            $attrs .= " {$k}=\"{$v}\"";
        }
        foreach ($node->propBindings as $k => $v) {
            $attrs .= " :{$k}=\"{$v}\"";
        }

        if ($node->selfClosing) {
            return "<{$node->componentName}{$attrs} />";
        }
        return "<{$node->componentName}{$attrs}>{$node->slotContent}</{$node->componentName}>";
    }

    /**
     * Parse a tag name.
     */
    private function parseTagName(): string
    {
        $start = $this->pos;
        while ($this->pos < strlen($this->input) && preg_match('/[a-zA-Z0-9\-_:]/', $this->input[$this->pos])) {
            $this->pos++;
        }
        return substr($this->input, $start, $this->pos - $start);
    }

    /**
     * Parse attributes: name="value" or name or :name="expr"
     */
    private function parseAttributes(): array
    {
        $attrs = [];

        while ($this->pos < strlen($this->input)) {
            $this->skipWhitespace();

            if ($this->pos >= strlen($this->input)) break;
            if ($this->input[$this->pos] === '>' || $this->input[$this->pos] === '/') break;

            // Special directives: @click, @model, @if, @foreach
            if ($this->input[$this->pos] === '@') {
                $attr = $this->parseDirective();
                if ($attr) $attrs[] = $attr;
                continue;
            }

            // Regular or :bind attribute
            $name = $this->parseAttributeName();
            if (empty($name)) break;

            $this->skipWhitespace();

            $value = true; // boolean attribute
            if ($this->pos < strlen($this->input) && $this->input[$this->pos] === '=') {
                $this->pos++; // skip '='
                $this->skipWhitespace();
                $value = $this->parseAttributeValue();
            }

            $attrs[] = [
                'name' => $name,
                'value' => $value,
            ];
        }

        return $attrs;
    }

    /**
     * Parse a directive attribute: @click="method", @model="prop", @if="expr"
     */
    private function parseDirective(): ?array
    {
        $start = $this->pos;
        $this->pos++; // skip '@'

        $name = '@' . $this->parseAttributeName();
        if (strlen($name) <= 1) {
            $this->pos = $start + 1;
            return null;
        }

        $this->skipWhitespace();

        $value = true;
        if ($this->pos < strlen($this->input) && $this->input[$this->pos] === '=') {
            $this->pos++; // skip '='
            $this->skipWhitespace();
            $value = $this->parseAttributeValue();
        }

        return [
            'name' => $name,
            'value' => $value,
        ];
    }

    /**
     * Parse an attribute name.
     */
    private function parseAttributeName(): string
    {
        $start = $this->pos;
        while ($this->pos < strlen($this->input) && preg_match('/[a-zA-Z0-9\-_:]/', $this->input[$this->pos])) {
            $this->pos++;
        }
        return substr($this->input, $start, $this->pos - $start);
    }

    /**
     * Parse an attribute value (quoted string).
     */
    private function parseAttributeValue(): string
    {
        if ($this->pos >= strlen($this->input)) return '';

        $quote = $this->input[$this->pos];
        if ($quote !== '"' && $quote !== "'") {
            // Unquoted value
            $start = $this->pos;
            while ($this->pos < strlen($this->input) && !preg_match('/[\s>\/]/', $this->input[$this->pos])) {
                $this->pos++;
            }
            return substr($this->input, $start, $this->pos - $start);
        }

        $this->pos++; // skip opening quote
        $start = $this->pos;

        while ($this->pos < strlen($this->input)) {
            if ($this->input[$this->pos] === $quote) {
                $value = substr($this->input, $start, $this->pos - $start);
                $this->pos++; // skip closing quote
                return $value;
            }
            $this->pos++;
        }

        return substr($this->input, $start);
    }

    /**
     * Apply parsed attributes to an ElementNode.
     */
    private function applyAttributes(ElementNode $node, array $attrs): void
    {
        foreach ($attrs as $attr) {
            $name = $attr['name'];
            $value = $attr['value'];

            // Directives
            if (str_starts_with($name, '@')) {
                $directive = substr($name, 1);

                // Event handlers: @click, @submit, @input, etc.
                if (in_array($directive, ['click', 'input', 'submit', 'change', 'focus', 'blur', 'keydown', 'keyup', 'mouseenter', 'mouseleave'])) {
                    $node->events[$directive] = (string) $value;
                    continue;
                }

                // @model
                if ($directive === 'model') {
                    $node->model = (string) $value;
                    continue;
                }

                // @if
                if ($directive === 'if') {
                    $node->conditional = (string) $value;
                    continue;
                }

                // @foreach
                if ($directive === 'foreach') {
                    $node->loop = (string) $value;
                    continue;
                }

                continue;
            }

            // Dynamic bindings: :prop="expr"
            if (str_starts_with($name, ':')) {
                $propName = substr($name, 1);
                $node->bindings[$propName] = (string) $value;
                continue;
            }

            // Static attributes
            $node->attributes[$name] = (string) $value;
        }
    }

    /**
     * Parse text content until the next tag or directive.
     */
    private function parseText(): ?TextNode
    {
        $start = $this->pos;
        $depth = 0;

        while ($this->pos < strlen($this->input)) {
            $ch = $this->input[$this->pos];

            // Stop at tag start
            if ($ch === '<') {
                break;
            }

            $this->pos++;
        }

        $text = substr($this->input, $start, $this->pos - $start);

        if (strlen(trim($text)) === 0) {
            return null; // Skip whitespace-only text nodes
        }

        return new TextNode($text);
    }

    /**
     * Check if the current position is a closing tag for $tagName.
     */
    private function peekClosingTag(string $tagName): bool
    {
        $saved = $this->pos;
        $this->skipWhitespace();

        if ($this->pos + 2 >= strlen($this->input)) {
            $this->pos = $saved;
            return false;
        }

        $result = (
            $this->input[$this->pos] === '<' &&
            $this->input[$this->pos + 1] === '/' &&
            strncasecmp(substr($this->input, $this->pos + 2), $tagName, strlen($tagName)) === 0
        );

        $this->pos = $saved;
        return $result;
    }

    /**
     * Expect and consume a closing tag: </tagname>
     */
    private function expectClosingTag(string $tagName): void
    {
        $this->skipWhitespace();

        if ($this->pos >= strlen($this->input)) return;

        if ($this->input[$this->pos] === '<' && $this->input[$this->pos + 1] === '/') {
            $this->pos += 2; // skip '</'
            $this->parseTagName(); // consume tag name
            $this->skipWhitespace();
            $this->expect('>');
        }
    }

    /**
     * Expect a specific character and consume it.
     */
    private function expect(string $char, bool $optional = false): void
    {
        if ($this->pos < strlen($this->input) && $this->input[$this->pos] === $char) {
            $this->pos++;
        } elseif (!$optional) {
            // Silently recover
        }
    }

    /**
     * Skip whitespace characters.
     */
    private function skipWhitespace(): void
    {
        while ($this->pos < strlen($this->input)) {
            $ch = $this->input[$this->pos];
            if ($ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r") {
                if ($ch === "\n") $this->line++;
                $this->pos++;
            } else {
                break;
            }
        }
    }

    /**
     * Peek ahead n characters.
     */
    private function peek(int $n): string
    {
        return substr($this->input, $this->pos, $n);
    }

    /**
     * Check if a tag name refers to a Kestrel component.
     * Kestrel convention: an UPPERCASE first letter is always a component,
     * a lowercase first letter is standard HTML. So <Button> is a component
     * while <button> is HTML — even though "button" is an HTML tag.
     */
    private function isComponentTag(string $tagName): bool
    {
        if (empty($tagName)) return false;
        return ctype_upper($tagName[0]);
    }
}
