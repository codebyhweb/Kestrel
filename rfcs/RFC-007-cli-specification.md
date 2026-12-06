# RFC-007: CLI Specification

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the Kestrel CLI — the command-line interface that developers use to create, build, run, and manage Kestrel applications.

---

## Motivation

The CLI is the developer's primary interface with Kestrel. It should be tiny (no 200 commands), discoverable, and consistent. Every command follows the same pattern.

---

## Design

### 1. Command Groups

```
── Project ──────────────────────────
  new <name>                   Create a new Kestrel project
  run                          Start development server
  build                        Production build → app.vxb
  profile                      Build with performance measurements
  doctor                       Diagnose project setup

── Kestrel Hub ────────────────────────
  add <module>                 Install a module
  remove <module>              Remove a module
  search <query>               Search Kestrel Hub
  info <module>                Module details
  publish                      Publish this project as a module
  graph                        Show dependency graph

── Platform ────────────────────────
  platform add <name>          Add a platform target
  platform list                List available platforms

── Components ──────────────────────
  make:component <name>        Scaffold a .vx component
  list                         List all components

── System ──────────────────────────
  update                       Update Kestrel and dependencies
  clean                        Clean build artifacts
  help                         Show this help
```

### 2. `kestrel run`

Starts the development server with:
- Hot reload (file watcher + SSE)
- DevTools (port 2728)
- Inspector Protocol
- Error overlay

### 3. `kestrel build`

Production build with:
- Full compilation pipeline
- Tree shaking
- Asset optimization
- Minification
- Build report

### 4. `kestrel new <name>`

Creates a new project with minimal structure:
```
main.vx
route.vx
module.yaml
kestrel.yaml
composer.json
pages/
components/
services/
assets/
```

### 5. DevTools

Auto-started with `kestrel run` on port 2728:
```
POST /__kestrel/command  → Execute inspector command
GET  /__kestrel/events   → SSE event stream
GET  /__kestrel/info     → Protocol info
```

---

## Compatibility

- CLI is the only supported way to interact with Kestrel
- All commands return exit code 0 on success, 1 on failure
- `kestrel help` or `kestrel` shows the full help text
