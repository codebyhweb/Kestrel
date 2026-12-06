<?php

namespace Kestrel\Engine\IR;

/**
 * IR Node representing an HTML element.
 * 
 *   <div class="container">
 *   <button @click="save">
 *   <input @model="email">
 *   <div @if="$loggedIn">
 *   <li @foreach="$items as $item">
 */
class ElementNode extends IRNode
{
    /** HTML tag name: 'div', 'button', 'h1', etc. */
    public string $tag;

    /** Static attributes: ['class' => 'container', 'id' => 'main'] */
    public array $attributes = [];

    /** Dynamic bindings: ['prop' => 'expression'] — from :prop="expr" */
    public array $bindings = [];

    /** Event handlers: ['click' => 'methodName', 'submit' => 'login'] */
    public array $events = [];

    /** Two-way model binding: 'email' (from @model="email") */
    public ?string $model = null;

    /** Conditional expression: '$loggedIn' (from @if="$loggedIn") */
    public ?string $conditional = null;

    /** Loop definition: ['expression' => '$items as $item'] (from @foreach) */
    public ?string $loop = null;

    /** Inline styles (from style attribute) */
    public array $inlineStyles = [];

    /** Whether this is a self-closing tag */
    public bool $selfClosing = false;

    public function __construct(string $tag)
    {
        parent::__construct('element');
        $this->tag = $tag;
    }

    public function toArray(): array
    {
        return [
            'type' => 'element',
            'tag' => $this->tag,
            'attributes' => $this->attributes,
            'bindings' => $this->bindings,
            'events' => $this->events,
            'model' => $this->model,
            'conditional' => $this->conditional,
            'loop' => $this->loop,
            'selfClosing' => $this->selfClosing,
            'children' => array_map(fn($c) => $c->toArray(), $this->children),
        ];
    }

    public function dump(int $depth = 0): string
    {
        $indent = str_repeat('  ', $depth);
        $meta = [];

        if ($this->conditional) $meta[] = "@if={$this->conditional}";
        if ($this->loop) $meta[] = "@foreach={$this->loop}";
        if ($this->model) $meta[] = "@model={$this->model}";
        foreach ($this->events as $ev => $method) {
            $meta[] = "@{$ev}={$method}";
        }
        foreach ($this->bindings as $prop => $expr) {
            $meta[] = ":{$prop}={$expr}";
        }

        $suffix = $meta ? ' [' . implode(', ', $meta) . ']' : '';
        $out = $indent . "Element({$this->tag}){$suffix}";

        if (!empty($this->children)) {
            $out .= "\n";
            foreach ($this->children as $child) {
                $out .= $child->dump($depth + 1) . "\n";
            }
            $out = rtrim($out);
        }

        return $out;
    }
}
