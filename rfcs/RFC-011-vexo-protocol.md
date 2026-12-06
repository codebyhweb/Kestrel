# RFC-011: The Kestrel Protocol

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-31

---

## Summary

Define **Kestrel as a protocol-driven platform specification**, not a monolithic framework. Every arrow in the pipeline is a **versioned protocol**. Any component — compiler, renderer, kernel, module — can be replaced as long as it speaks the protocol. This makes Kestrel a **specification with many implementations**, closer to the JVM or WebAssembly than to React or Flutter.

---

## Motivation

Components, compilers, runtimes — all can be copied. What cannot easily be copied is the **architecture philosophy**:

> Everything inside Kestrel communicates through protocols.

If Kestrel 2.0 rewrites the compiler, nothing else changes — the compiler still speaks `Compiler Protocol v1`. If someone writes their own compiler, it works as long as it produces Kestrel IR. If someone builds an AI compiler that turns a prompt into `.vxb`, the runtime doesn't care where the bundle came from — it only understands the protocol.

---

## The Protocol Pipeline

```
.vx
 │
 ▼
Parser        ── Parser Protocol ──▶ ComponentDocument (IR)
 │
 ▼
Compiler      ── Compiler Protocol ──▶ .vxb Bundle
 │
 ▼
Kernel        ── Kernel Protocol ──▶ execution
 │
 ▼
Renderer      ── Renderer Protocol ──▶ native widgets
 │
 ▼
Native Bridge ── Native Bridge Protocol ──▶ platform APIs
```

Each arrow is a protocol. Not a direct call.

---

## The Protocols

### 1. Parser Protocol
Turns `.vx` source into a `ComponentDocument` (Kestrel IR).

```
parse(source: string) → ComponentDocument
```

### 2. Compiler Protocol
Turns a component into compiled form, and components into a bundle.

```
compile(source: string) → CompiledComponent
bundle(components: list) → BundlePayload  (.vxb)
```

### 3. Kernel Protocol
The portable execution core. Boot, load, dispatch, render.

```
boot() → void
load(bundlePath: string) → void
dispatch(uri: string) → string
render(component: string) → string
suspend() → void
resume() → void
destroy() → void
```

### 4. Renderer Protocol
Every renderer implements the same 8 methods:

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

Whether Android, Web, iOS, or a future Nintendo Switch renderer — same protocol.

### 5. Native Bridge Protocol
Every native module implements:

```
install() → void
initialize(config) → void
execute(method: string, params) → mixed
dispose() → void
```

### 6. Component Protocol
One lifecycle, no platform differences:

```
create → mount → ready → update → sleep → resume → destroy
```

### 7. State Protocol
No direct variable access across boundaries. Everything is an event:

```
count ──changed──▶ Runtime ──notify──▶ Renderer ──patch──▶ Node updated
```

```
set(property, value) → void
get(property) → mixed
subscribe(property, listener) → listenerId
unsubscribe(listenerId) → void
notify(property, oldValue, newValue) → void
```

### 8. Module Protocol
Every module looks identical to the Kernel:

```
module.yaml → initialize → permissions → platform adapter → public API
```

The Kernel never cares what the module does. It only cares that it follows the protocol.

### 9. Asset Protocol
Image, video, font, SVG — everything goes through the same loader interface:

```
load(path) → resource
resolve(path) → uri
type(path) → image|video|font|svg|json
exists(path) → bool
```

### 10. Theme Protocol
The renderer receives a theme object. It never knows light/dark/system/custom.

```
light() → ThemeObject
dark() → ThemeObject
system() → ThemeObject
custom(name) → ThemeObject
token(name) → mixed
```

### 11. Navigation Protocol
The Kernel only knows:

```
push(page, params) → void
replace(page, params) → void
pop() → void
showDialog(title, content) → void
showSheet(page) → void
```

Adapters translate to Android Activities, iOS ViewControllers, Windows Windows.

---

## Kestrel as LEGO

```
Compiler
    │
    ▼
Protocol   ◀── a standard interface
    ▲
Renderer
```

Replace one part. Everything else still works.

---

## Why this makes Kestrel impossible to copy

- **React** is a library.
- **Flutter** is a framework.
- **The JVM** is a specification with many implementations.
- **WebAssembly** is a portable execution target.

Kestrel aspires to the last two. The protocol IS the product. The implementations are interchangeable.

---

## The Kestrel Specification (VXS)

A versioned, authoritative specification:

```
VXS 1.0
Part I    - Language
Part II   - Compiler
Part III  - Runtime
Part IV   - Kernel
Part V    - Rendering
Part VI   - Module Protocol
Part VII  - Bundle Format
Part VIII - Inspector Protocol
Part IX   - Native Bridge
```

**The one rule:**

> The implementation must follow the specification — not the other way around.

This is how HTTP, WebAssembly, and the JVM stay stable for decades while allowing many implementations.

---

## Repository Organization

From day one, Kestrel is an ecosystem of interoperable parts, not a monolith:

```
kestrel/ (organization)
├── spec/              # The VXS specification
├── compiler/          # .vx → .vxb
├── kernel/            # Executes .vxb
├── renderer-web/      # Web renderer
├── renderer-android/  # Android renderer
├── renderer-ios/      # iOS renderer
├── renderer-windows/  # Windows renderer
├── cli/               # kestrel command
├── modules/           # Kestrel Hub modules
└── devtools/          # Inspector Protocol tooling
```

Each repo is focused, independently versioned, and communicates only through protocols.

---

## Versioning

- Each protocol has its own version (e.g. `Renderer Protocol v1`).
- A version bump is breaking; a minor is additive.
- `Protocol::VERSION` in code declares the implemented protocol version.
- Bundles declare which protocol versions they require.
