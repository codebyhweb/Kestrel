# Kestrel Specification (VXS)

> **The implementation must follow the specification — not the other way around.**

This directory is the authoritative specification for the Kestrel platform.
It is versioned, and any implementation must conform to it.

---

## The Kestrel Runtime Contract (RFC-012)

> **Everything is Executable PHP.**

The runtime promises five things: execute PHP, observe changes, render
native UI, call native APIs, preserve state. Every decision must pass the
Three Rules — don't invent syntax, don't ask the developer, hide the
difference. See [`rfcs/RFC-012`](../rfcs/RFC-012-vexo-runtime-contract.md).

---

## VXS 0.1 (frozen)

| Part | Title | Covers |
|------|-------|--------|
| 0 | [Runtime Contract](vxs-0.1/part-00-runtime-contract.md) | Identity, promises, three rules |
| I | [Language](vxs-0.1/part-01-language.md) | `.vx` format, class-free syntax, directives |
| II | [Compiler](vxs-0.1/part-02-compiler.md) | Compiler protocol, pipeline, diagnostics |
| III | [Runtime](vxs-0.1/part-03-runtime.md) | Component lifecycle, reactivity, state |
| IV | [Kernel](vxs-0.1/part-04-kernel.md) | Kernel protocol, bundle execution |
| V | [Rendering](vxs-0.1/part-05-rendering.md) | Renderer protocol, layout, painting |
| VI | [Module Protocol](vxs-0.1/part-06-module-protocol.md) | Module lifecycle, permissions, adapters |
| VII | [Bundle Format](vxs-0.1/part-07-bundle-format.md) | `.vxb` binary format |
| VIII | [Inspector Protocol](vxs-0.1/part-08-inspector-protocol.md) | DevTools domains, commands, events |
| IX | [Native Bridge](vxs-0.1/part-09-native-bridge.md) | Unified API → platform implementation |

---

## The Kestrel Standard Library (RFC-013)

`Kestrel\Support\*` is always available — no installation. See
[`rfcs/RFC-013`](../rfcs/RFC-013-vexo-standard-library.md). The VSL is
automatically exposed in compiled `.vx` components (no `use` statements).

---

## Specification Rules

1. **Versioning.** Each protocol is versioned independently. A major version bump is breaking; a minor is additive.
2. **Conformance.** Any implementation may exist, but it must speak the protocol. Non-conforming parts are not part of Kestrel.
3. **Replaceability.** Compiler, renderer, kernel, module — everything is replaceable behind its protocol.
4. **No leakage.** A protocol consumer must never depend on a specific implementation's internals.

## Code Reference

The canonical PHP interface for each protocol lives in `vexo/src/Protocol/`.
The spec text is normative; the interfaces are the machine-readable form.
