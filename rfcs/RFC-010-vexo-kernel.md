# RFC-010: Kestrel Kernel

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the **Kestrel Kernel** — a small, portable runtime core that executes `.vxb` bundles. The Kernel is the bridge between compiled components and native platform adapters. `app()` becomes a **facade** over the Kernel.

---

## Motivation

We have designed components, a compiler, a runtime, a design system, and a manifest. But we have not defined how they communicate. The Kernel is the answer:

> **The Kernel executes `.vxb` bundles.**

It does not compile. It does not edit code. It only runs.

---

## Architecture

```
                Your App (.vx)
                      │
              Kestrel Compiler
                      │
                 app.vxb Bundle
                      │
                ┌─────────────┐
                │ Kestrel Kernel │
                └─────────────┘
                      │
      ┌────────┬──────┴──────┬────────┐
      ▼        ▼             ▼        ▼
  Android    iOS          Windows    Web
  (Java)   (Swift)        (C#)     (JS)
```

---

## Kernel Internals

```
Kernel
├── BundleLoader       — Reads .vxb, builds component tree + routes + assets
├── ComponentManager   — Creates, tracks, destroys component instances
├── Renderer           — Component tree → native widgets
├── LayoutEngine       — Flexbox → size/position
├── EventSystem        — User input → component handlers
├── StateManager       — Reactive state → minimal UI updates
├── Scheduler          — Timers, animations, background tasks
├── ModuleLoader       — Runtime module loading (no restart)
├── NativeBridge       — Unified API → platform implementation
└── PlatformAdapter    — One adapter per OS (thin native layer)
```

### 1. BundleLoader

Reads `app.vxb` and builds an in-memory representation:

- Component tree (compiled IR)
- Asset registry (images, fonts, icons)
- Route table
- Module dependencies
- Metadata (version, permissions, etc.)

### 2. ComponentManager

Manages the full lifecycle of every component instance:

| Action | Description |
|--------|-------------|
| `create(name)` | Instantiate a component from the bundle |
| `mount(instance)` | Attach to the render tree |
| `update(instance)` | Re-render after state change |
| `destroy(instance)` | Remove and clean up |
| `get(name)` | Find a live instance |

### 3. Renderer

Receives a component tree and produces native widgets.

The Renderer is **not** a single implementation. Each platform has a renderer that knows how to create native UI from Kestrel's IR:

```php
interface RendererInterface {
    public function render(Node $node): NativeWidget;
}
```

### 4. LayoutEngine

Flexbox-based layout computation. Given a tree of nodes with style properties, computes:

- Width and height (based on flex, padding, etc.)
- Position (based on alignment, justify, etc.)
- Spacing (based on gap, margin)

The Renderer receives pre-computed positions — it only paints.

### 5. EventSystem

All user interactions flow through the Kernel:

```
Button click
    ↓
Platform Adapter (native touch/click)
    ↓
Kernel EventSystem
    ↓
Component handler (onClick, @click)
    ↓
State mutation → re-render affected nodes
```

No component talks directly to another. The EventSystem mediates.

### 6. StateManager

The reactive state engine. Tracks:

- Which properties exist (`$count`, `$email`)
- Which UI nodes depend on each property
- When a property changes, which nodes need updating

This is the existing `Runtime\PropertyTracker` + `Runtime\ChangeDetector` integrated into the Kernel.

### 7. Scheduler

Manages all timing without blocking the render loop:

| Task type | Description |
|-----------|-------------|
| Timers | `every()` and `after()` |
| Animations | Frame-based transitions |
| Background | Async I/O, network requests |
| Idle | Low-priority work |

### 8. ModuleLoader

Loads modules at runtime from `.vxm` (Kestrel Module) files:

```
kestrel add camera  →  Modules/camera.vxm stored locally
                         ↓
                   ModuleLoader.load('camera')
                         ↓
                   Available at runtime
```

No restart required during development.

### 9. NativeBridge

Converts unified Kestrel API calls into platform-specific implementations:

```php
// Developer writes:
camera()->capture();

// Kernel translates:
NativeBridge::call('camera', 'capture', []);
//   → Android: CameraController.takePicture()
//   → iOS: AVCapturePhotoOutput.capture()
//   → Windows: MediaCapture.CapturePhotoAsync()
```

### 10. PlatformAdapter

The **only** native code in Kestrel. Each OS gets a thin adapter:

| Platform | Adapter | Language |
|----------|---------|----------|
| Android | `AndroidAdapter` | Java/Kotlin |
| iOS | `IosAdapter` | Swift |
| Windows | `WindowsAdapter` | C++/C# |
| Linux | `LinuxAdapter` | C |
| macOS | `MacosAdapter` | Swift |
| Web | `WebAdapter` | JavaScript |

Everything else (compiler, runtime, kernel logic, state management, layout) is PHP.

---

## `app()` as a Facade

`app()` is no longer the Kernel itself. It is a **facade** that delegates to the Kernel:

```
app()->router()
    ↓
App Facade
    ↓
Kestrel Kernel::router()
    ↓
Router service
```

This separation lets the Kernel evolve internally without breaking the public API.

---

## Workflow

### Development

```
1. Edit .vx files
2. kestrel run
     ├── Compiler detects changes
     ├── Kernel loads updated bundle via HotReload
     └── UI updates in-place
```

### Production

```
1. kestrel build
     └── Compiler produces app.vxb

2. kestrel run
     └── Kernel loads app.vxb
          ├── BundleLoader → component tree
          ├── ComponentManager → instantiate root
          ├── LayoutEngine → compute positions
          ├── Renderer → paint native UI
          └── EventSystem → handle input
```

---

## Why PHP for the Kernel?

| Concern | Answer |
|---------|--------|
| Performance | Kernel PHP runs once per boot. After that, it's event-driven. |
| Portability | PHP 8.1+ runs everywhere. |
| Contribution | PHP devs can contribute to the entire framework. |
| Iteration | Fixes in the Kernel benefit all platforms at once. |
| Surface area | Only PlatformAdapters are native code — a thin layer. |

---

## Compatibility

- The Kernel is **backward-compatible** with existing `app()` calls
- All existing services (router, theme, events, etc.) are preserved
- The Kernel is opt-in: `app()` falls back to direct service resolution
- Legacy `AppRuntime` services remain accessible through the facade
