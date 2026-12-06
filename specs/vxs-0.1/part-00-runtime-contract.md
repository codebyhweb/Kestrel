# VXS 0.1 — Part 0: The Runtime Contract

> Status: Normative

## 1. Identity

> **Everything is Executable PHP.**

Kestrel is **The Native Runtime for PHP** — a native application platform, not a web framework. Developers write plain PHP; the compiler adapts it and the runtime makes it native.

## 2. The Five Promises

The runtime promises exactly five things. Nothing more.

| # | Promise | Meaning |
|---|---------|---------|
| 1 | **Execute PHP** | Plain PHP always works. `$count = 0;` is real PHP. |
| 2 | **Observe Changes** | `$count++;` updates the UI automatically. No manual refresh. |
| 3 | **Render Native UI** | `<Button>` becomes the platform's native control. |
| 4 | **Call Native APIs** | `Camera::capture();` — one API, every platform. |
| 5 | **Preserve State** | Navigate away and back — state survives. |

A conforming runtime must honor all five. If a platform cannot fulfill one, it must hide the limitation behind the platform adapter (Rule 3), not expose it to the developer.

## 3. The Three Rules (Constitution)

Every feature decision must pass three tests:

| Rule | Test | If it fails |
|------|------|------------|
| 1 | Can this be written as normal PHP? | Don't invent syntax. |
| 2 | Can the runtime do this automatically? | Don't ask the developer. |
| 3 | Does this work the same on every platform? | Hide the difference. |

A feature that violates a rule is redesigned or rejected.

## 4. Deliberately Absent

No controllers, widgets, ViewModels, Bloc, Redux, Signals, Providers, XML, Activity, Fragment, ViewController, SwiftUI, Compose, React Hooks. Just PHP.

## 5. Machine-Readable Form

The canonical form is `Kestrel\Protocol\RuntimeContract`:

- `RuntimeContract::CONTRACT` — the one-sentence contract
- `RuntimeContract::PROMISES` — the five promises
- `RuntimeContract::RULES` — the three rules
- `RuntimeContract::assess(...)` — validate a feature against the constitution

## 6. Conformance

A feature or implementation that contradicts Part 0 is non-conforming, regardless of how well it satisfies other parts.
