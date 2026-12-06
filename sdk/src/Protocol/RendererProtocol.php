<?php

namespace Kestrel\Protocol;

use Kestrel\Engine\IR\IRNode;

/**
 * Renderer Protocol — component tree → native widgets.
 * 
 * VXS Part V: every renderer implements exactly these methods, whether
 * Web (HTML/CSS), Android (Java), iOS (SwiftUI), Windows (WinUI), or a
 * future Nintendo Switch / VR renderer.
 * 
 * layout() is pure computation; paint() is the only side-effecting draw.
 * updateNode() applies a minimal patch — never a full re-render.
 */
interface RendererProtocol
{
    /**
     * Called once before any node creation.
     */
    public function initialize(): void;

    /**
     * Materialize an IR node into a platform widget.
     */
    public function createNode(IRNode $node): mixed;

    /**
     * Apply a minimal patch to an existing widget.
     */
    public function updateNode(mixed $node, array $patch): void;

    /**
     * Detach and dispose a widget.
     */
    public function removeNode(mixed $node): void;

    /**
     * Measure a node's natural size.
     * 
     * @return array{width: float, height: float}
     */
    public function measure(IRNode $node): array;

    /**
     * Compute a node's layout within constraints.
     * 
     * @return array{x: float, y: float, width: float, height: float}
     */
    public function layout(IRNode $node, array $constraints): array;

    /**
     * Paint (draw) a widget. The only side-effecting method.
     */
    public function paint(mixed $node): void;

    /**
     * Release all renderer resources.
     */
    public function dispose(): void;
}
