# RFC-003: Compiler & `.vxb` Bundle

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the Kestrel Compiler pipeline and the `.vxb` (Kestrel Bundle) portable compilation target.

---

## Motivation

Instead of compiling directly to platform-specific code, Kestrel compiles to `.vxb` — a portable intermediate representation. Platform renderers consume `.vxb` files to produce native UI. This separation allows building once and deploying to any platform.

---

## Design

### 1. Compilation Pipeline

```
.vx  →  Discovery  →  Validation  →  Compilation  →  Optimization  →  Assets  →  .vxb
```

### 2. `.vxb` Bundle Format

A `.vxb` file contains:
- Compiled components (with IR)
- Asset manifest
- Global styles
- Dependency graph
- Source hashes (for incremental compilation)
- Metadata

### 3. Build Modes

| Mode | Command | Features |
|------|---------|----------|
| Development | `kestrel run` | Fast, debug, hot reload |
| Profile | `kestrel profile` | Performance measurements |
| Production | `kestrel build` | Optimization, tree shaking, minification |

### 4. Incremental Compilation

- Compile cache stored in `.kestrel/cache/`
- Only changed files are recompiled
- Source hashes determine what changed

### 5. Error Recovery

- Errors in one component don't stop the build
- Affected component is skipped, everything else compiles
- Friendly error messages with suggestions

### 6. Compiler Plugins

Extensible pipeline stages:
```
Read → Plugin → Analyze → Plugin → Optimize → Plugin → Output
```

---

## Compatibility

- `.vxb` files are platform-agnostic
- Any platform renderer can consume the same `.vxb`
- Old `.vxb` files remain loadable (versioned format)
