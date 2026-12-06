# RFC-002: Runtime Architecture

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the Kestrel Runtime — the central system that manages component lifecycle, reactivity, dependency tracking, and targeted DOM updates.

---

## Motivation

The runtime is what makes Kestrel feel alive. It watches property changes, determines exactly which UI elements depend on each property, and updates only those elements — without polling, full-page refreshes, or manual `refresh()` calls.

---

## Design

### 1. Core Principle

> If the runtime can safely do something automatically, the developer should not have to write it manually.

### 2. Runtime Components

```
Runtime
├── PropertyTracker      ← Intercepts reads/writes via __get/__set
├── DependencyGraph      ← Maps properties → template elements
├── ChangeDetector       ← On property write, finds affected elements
├── DomPatcher           ← Produces minimal patches for the frontend
├── WatcherManager       ← watch() callbacks
├── TimerManager         ← every() / after()
├── EventBus             ← emit() / listen()
└── ComputedRegistry     ← computedProperties()
```

### 3. Change Detection Flow

```
$this->count++
    ↓
__set("count", 6)
    ↓
PropertyTracker.written()
    ↓
ChangeDetector → DependencyGraph("count") → ["h1_count"]
    ↓
DomPatcher produces: [{el:"h1_count", h:"<h1>6</h1>"}]
    ↓
kestrel.js applyPatches() → Only the H1 element updates
```

### 4. Lifecycle

```
boot()    → Component created, properties available
mount()   → Template rendered and attached
ready()   → Fully interactive
destroy() → Cleanup timers, listeners, subscriptions
```

### 5. Reactivity

- Every public property is reactive
- Changes automatically tracked via `__get`/`__set`
- Dependency graph built during compilation
- Only affected elements are re-rendered

---

## Compatibility

- All existing components use this runtime automatically
- No code changes needed for existing components to benefit
