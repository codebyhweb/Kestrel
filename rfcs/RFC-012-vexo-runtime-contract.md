# RFC-012: The Kestrel Runtime Contract

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-31

---

## Summary

Define the philosophical answer to *"What makes Kestrel impossible to replace?"* and the **one-sentence contract** that separates Kestrel from every framework:

> **Everything is Executable PHP.**

And the positioning that follows:

> **The Native Runtime for PHP.**

---

## The Problem

When someone asks *"Why shouldn't I just use Flutter?"* we need one sentence.

Every framework has a contract:

| Framework | Contract |
|-----------|----------|
| Flutter | Everything is a Widget |
| React | Everything is a Component |
| Vue | Everything is Reactive |
| Laravel | MVC |

Kestrel's contract:

> **Everything is Executable PHP.**

---

## What This Means

- **Flutter** — you write Flutter code.
- **React** — you write JSX.
- **Vue** — you write Vue syntax.
- **Kestrel** — you write **PHP**. Not Kestrel PHP. Not special PHP. Just PHP. The compiler adapts it.

The developer's question changes from:

> "How do I write this in Kestrel?"

to:

> "How do I write this in PHP?"

PHP is the largest web language ecosystem in existence. Every PHP developer already knows how to write Kestrel. There is no new syntax tax.

---

## The Runtime Contract

The runtime promises exactly five things, nothing more:

### 1. Execute PHP
```php
$count = 0;
```
Must always work. Plain PHP, executed by the runtime.

### 2. Observe Changes
```php
$count++;
```
The UI updates automatically. No manual refresh calls.

### 3. Render Native UI
```html
<Button>
```
Automatically becomes the platform's native control — Material on Android, Cupertino on iOS, Fluent on Windows.

### 4. Call Native APIs
```php
Camera::capture();
```
One API. Every platform. The bridge handles the rest.

### 5. Preserve State
Navigate away. Come back. Everything still works. State survives.

---

## What's Missing (Deliberately)

No controllers. No widgets. No ViewModels. No Bloc. No Redux. No Signals. No Providers. No XML. No Activity. No Fragment. No ViewController. No SwiftUI. No Compose. No React Hooks.

Just PHP.

---

## The Three Rules of Kestrel

Every decision must pass three tests. This is the **constitution of Kestrel**.

### Rule 1 — Don't invent syntax
> **Can this be written as normal PHP?**
> If yes, don't invent syntax.

### Rule 2 — Don't ask the developer
> **Can the runtime do this automatically?**
> If yes, don't ask the developer.

### Rule 3 — Hide the difference
> **Does this work the same on every platform?**
> If no, hide the difference.

Any feature that fails these rules is either redesigned or rejected.

---

## The Kestrel Pyramid

Everything ultimately sits on PHP, not on Kestrel:

```
                    Apps
                      ▲
                 Kestrel Modules
                      ▲
                 Kestrel Runtime
                      ▲
                  Kestrel Kernel
                      ▲
                Kestrel Bundle (.vxb)
                      ▲
                Kestrel Compiler
                      ▲
                  .vx Components
                      ▲
                     PHP
```

This was the vision from the beginning: PHP is the foundation. Kestrel is the layer that makes PHP native.

---

## The Ecosystem Pyramid

```
Developer
     │
     ▼
 .vx Files
     │
     ▼
 Compiler
     │
     ▼
 .vxb
     │
     ▼
 Kernel
     │
     ▼
 Native Renderer
     │
     ▼
 Android / iOS / Windows / Linux / macOS / Web
```

---

## Positioning

Kestrel should never advertise itself as "A PHP framework." That is too small.

It is:

> **A Native Application Platform for PHP.**

Or, shorter:

> **The Native Runtime for PHP.**

Flutter competes with React Native. Laravel competes with Symfony. Kestrel competes with nothing — because it defines a new category.

---

## Implementation Discipline

- Freeze the specification at **VXS 0.1**.
- No new features.
- Every new idea becomes an **RFC first**, then is **validated by implementation**.
- Implementation must follow the specification — never the reverse.

Repository layout (organizational):

```
kestrel/ (organization)
├── vxs/          # Language & platform specification
├── compiler/     # .vx → .vxb
├── kernel/       # Runtime execution
├── renderer/     # Shared rendering abstractions
├── adapters/     # Android, iOS, Windows, Linux, macOS, Web
├── cli/          # kestrel commands
├── modules/      # Official modules
└── devtools/     # Inspector and debugger
```

The current workspace maps to this as a monorepo: `spec/` → `vxs`, `kestrel/src/Compiler/` → `compiler`, `kestrel/src/Kernel/` → `kernel`, etc.

---

## Compatibility

This RFC changes nothing functionally. It fixes the *identity* and the *decision rules*. All existing RFCs (001–011) and VXS parts remain valid; they are now governed by the Three Rules.
