<?php

namespace Kestrel\Protocol;

use Kestrel\Engine\IR\ComponentDocument;

/**
 * Parser Protocol — turns .vx source into a ComponentDocument (Kestrel IR).
 * 
 * VXS Part I & II: any conforming parser produces IR that any conforming
 * compiler/renderer can consume. The source may come from a file, a string,
 * or a future AI generator — the contract is the same.
 */
interface ParserProtocol
{
    /**
     * Parse .vx source into an IR document.
     */
    public function parse(string $source): ComponentDocument;
}
