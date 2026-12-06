<?php

namespace Kestrel\Engine\IR;

/**
 * Kestrel Intermediate Representation — Base Node.
 * 
 * Every parsed .vx template becomes a tree of these nodes.
 * Platform renderers consume this tree and emit native UI.
 * 
 *   Component(Home)
 *    ├── Element(div)
 *    │   ├── Element(h1)
 *    │   │   └── Text("Hello {{ $name }}")
 *    │   └── Element(button, @click=changeName)
 *    │       └── Text("Change")
 *    └── Element(img, src=logo.png)
 */
abstract class IRNode
{
    /** Node type identifier */
    public string $type;

    /** Line number in source (for error reporting / hot reload) */
    public int $sourceLine = 0;

    /** Child nodes */
    public array $children = [];

    public function __construct(string $type)
    {
        $this->type = $type;
    }

    abstract public function toArray(): array;

    /**
     * Pretty-print the IR tree for debugging.
     */
    public function dump(int $depth = 0): string
    {
        $indent = str_repeat('  ', $depth);
        $out = $indent . $this->type;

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
