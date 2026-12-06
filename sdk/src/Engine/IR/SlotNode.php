<?php

namespace Kestrel\Engine\IR;

/**
 * IR Node representing a <slot /> element.
 * 
 * Slots are placeholders where parent component content is injected.
 */
class SlotNode extends IRNode
{
    public function __construct()
    {
        parent::__construct('slot');
    }

    public function toArray(): array
    {
        return ['type' => 'slot'];
    }

    public function dump(int $depth = 0): string
    {
        return str_repeat('  ', $depth) . 'Slot()';
    }
}
