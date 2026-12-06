<?php

namespace Kestrel\Engine\Renderer;

use Kestrel\Engine\IR\ComponentDocument;

/**
 * Every platform renderer implements this interface.
 * 
 * The renderer walks the IR tree and emits
 * platform-specific native UI code.
 */
interface RendererInterface
{
    /**
     * Render a compiled document to platform-native output.
     */
    public function render(ComponentDocument $doc): string;

    /**
     * Get the target platform name.
     */
    public function getTarget(): string;
}
