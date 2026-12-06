<?php

namespace Kestrel\Engine\IR;

/**
 * IR Node representing a Kestrel component used as a custom tag.
 * 
 *   <Button text="Save" variant="primary" />
 *   <Card title="Users">Slot content here</Card>
 * 
 * These are resolved by the compiler into component instantiations.
 */
class ComponentNode extends IRNode
{
    /** Component name: 'Button', 'Card', 'Chart' */
    public string $componentName;

    /** Props passed to the component: ['text' => 'Save', 'variant' => 'primary'] */
    public array $props = [];

    /** Dynamic prop bindings: ['data' => '$sales'] — from :data="$sales" */
    public array $propBindings = [];

    /** Slot content (children as raw string or IR nodes) */
    public string $slotContent = '';
    public array $slotNodes = [];

    /** Whether this component was self-closing */
    public bool $selfClosing = false;

    public function __construct(string $componentName)
    {
        parent::__construct('component');
        $this->componentName = $componentName;
    }

    public function toArray(): array
    {
        return [
            'type' => 'component',
            'componentName' => $this->componentName,
            'props' => $this->props,
            'propBindings' => $this->propBindings,
            'slotContent' => $this->slotContent,
            'selfClosing' => $this->selfClosing,
            'children' => array_map(fn($c) => $c->toArray(), $this->children),
        ];
    }

    public function dump(int $depth = 0): string
    {
        $indent = str_repeat('  ', $depth);
        $meta = [];
        foreach ($this->props as $k => $v) $meta[] = "{$k}=\"{$v}\"";
        foreach ($this->propBindings as $k => $v) $meta[] = ":{$k}={$v}";
        $suffix = $meta ? ' [' . implode(', ', $meta) . ']' : '';
        $out = $indent . "Component({$this->componentName}){$suffix}";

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
