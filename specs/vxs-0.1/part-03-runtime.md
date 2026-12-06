# VXS 1.0 — Part III: Runtime

> Status: Normative

## 1. Component Lifecycle

Every component follows exactly one lifecycle, identical on every platform:

```
create
  │
  ▼
mount
  │
  ▼
ready
  │
  ▼
update  ◀─── (repeated on every state change)
  │
  ▼
sleep  ──── resume ────► (app background/foreground)
  │
  ▼
destroy
```

| Stage | Meaning |
|-------|---------|
| `create` | Instance created, props applied, state initialized |
| `mount` | Attached to the render tree, first layout/paint |
| `ready` | Fully interactive; watchers and timers active |
| `update` | A reactive change was applied to the UI |
| `sleep` | App backgrounded; timers suspended |
| `resume` | App foregrounded; timers restored |
| `destroy` | Removed; subscriptions and timers released |

## 2. Reactivity

State is not exposed directly across boundaries. The runtime mediates:

```
$count++
    │
    ▼
PropertyTracker (write detected)
    │
    ▼
DependencyGraph (which nodes depend on count?)
    │
    ▼
ChangeDetector (produce patches)
    │
    ▼
DomPatcher (serialize for renderer)
    │
    ▼
Renderer updates only affected nodes
```

### State Protocol
```
set(property, value) → void
get(property) → mixed
has(property) → bool
subscribe(property, listener) → listenerId
unsubscribe(listenerId) → void
notify(property, oldValue, newValue) → void
```

## 3. Watchers, Computed, Timers

- `watch(prop, callback[, immediate])` — re-runs on change.
- `computed(prop, fn)` — cached until dependencies change.
- `every(ms, callback)` / `after(ms, callback)` — platform-adapted timers, suspended during `sleep`.

## 4. Events

Components communicate through the runtime event bus — never directly:

```
emit('event', data)
listen('event', handler)
```

No component holds a reference to another component's internals.

## 5. Conformance

A conforming runtime must:
- Enforce the lifecycle in order and only once.
- Notify renderers only of affected nodes.
- Suspend all timers during `sleep` and restore them on `resume`.
