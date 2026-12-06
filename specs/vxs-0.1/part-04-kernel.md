# VXS 1.0 — Part IV: Kernel

> Status: Normative

## 1. Kernel Protocol

The Kernel does **one thing**: execute a `.vxb` bundle.

```
boot() → void
load(bundlePath: string) → void
dispatch(uri: string) → string
render(component: string) → string
suspend() → void
resume() → void
destroy() → void
```

The Kernel does not compile. It does not edit code. It only runs.

## 2. Internals

```
Kernel
├── BundleLoader       — reads .vxb (Part VII)
├── ComponentManager   — create/mount/update/destroy instances
├── Renderer           — ComponentDocument → native widgets (Part V)
├── LayoutEngine       — flexbox → size/position
├── EventSystem        — input → component handlers
├── StateManager       — reactive state → minimal patches (Part III)
├── Scheduler          — timers, animations, background tasks
├── ModuleLoader       — loads modules at runtime (Part VI)
├── NativeBridge       — unified API → platform impl (Part IX)
└── PlatformAdapter    — one adapter per OS
```

## 3. Execution Flow

```
1. boot()          — initialize sub-systems, select PlatformAdapter
2. load(.vxb)      — BundleLoader parses bundle; routes + components registered
3. dispatch(uri)   — Router::match → component name
4. render(name)    — ComponentManager::create → _boot → PlatformAdapter::render
5. suspend/resume  — app lifecycle passthrough
6. destroy()       — release all components, listeners, timers
```

## 4. State Machine

```
created → booting → loaded → running ⇄ suspended → destroyed
```

## 5. Conformance

A conforming Kernel must:
- Execute any conforming `.vxb` bundle.
- Never depend on the bundle's producer (compiler, AI, hand-written — all identical).
- Expose services only through a facade (see RFC-010 `app()`).
- Keep platform-specific code inside PlatformAdapters only.
