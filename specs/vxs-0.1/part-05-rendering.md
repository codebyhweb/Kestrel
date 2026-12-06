# VXS 1.0 — Part V: Rendering

> Status: Normative

## 1. Renderer Protocol

Every renderer implements exactly these methods:

```
initialize() → void
createNode(node: Node) → NativeNode
updateNode(node: NativeNode, patch: Patch) → void
removeNode(node: NativeNode) → void
measure(node: Node) → Size
layout(node: Node, constraints: Box) → Rect
paint(node: NativeNode) → void
dispose() → void
```

Whether Android (Java), Web (HTML/CSS), iOS (SwiftUI), Windows (WinUI), or a future Nintendo Switch renderer — the same protocol.

## 2. Contract

- `initialize` is called once before any node creation.
- `createNode` materializes an IR node into a platform widget.
- `updateNode` applies a minimal patch (never a full re-render).
- `removeNode` detaches and disposes a widget.
- `measure`/`layout` are pure computation; `paint` is the only side-effecting draw.
- `dispose` releases all resources.

## 3. Layout

Layout is computed **once** by the LayoutEngine (flexbox model) and shared:

```
LayoutEngine.computeLayout(tree, viewport) → per-node x/y/width/height
```

The renderer receives pre-computed positions — it only paints.

## 4. Adaptive Components

Semantic tags (`<button>`, `<input>`, `<dialog>`, `<switch>`, `<nav>`) map through the Adaptive Renderer to platform-native widgets:

| You write | Android | iOS | Windows |
|-----------|---------|-----|---------|
| `<button>` | MaterialButton | UIButton | Button |
| `<dialog>` | AlertDialog | UIAlertController | ContentDialog |
| `<switch>` | Switch | UISwitch | ToggleSwitch |

## 5. Conformance

A conforming renderer must:
- Consume IR nodes (Part II) from any compiler.
- Update only patched nodes, never the full tree.
- Never embed application logic.
