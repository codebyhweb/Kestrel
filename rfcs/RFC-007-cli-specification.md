# RFC-007: CLI Specification

**Status:** Draft  
**Author:** Vexo Team  
**Date:** 2026-07-30

---

## Summary

Define the Vexo CLI — the command-line interface that developers use to create, build, run, and manage Vexo applications.

---

## Motivation

The CLI is the developer's primary interface with Vexo. It should be tiny (no 200 commands), discoverable, and consistent. Every command follows the same pattern.

---

## Design

### 1. Command Groups

```
── Project ──────────────────────────
  new <name>                   Create a new Vexo project
  run                          Start development server
  build                        Production build → app.vxb
  profile                      Build with performance measurements
  doctor                       Diagnose project setup

── Vexo Hub ────────────────────────
  add <module>                 Install a module
  remove <module>              Remove a module
  search <query>               Search Vexo Hub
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
  update                       Update Vexo and dependencies
  clean                        Clean build artifacts
  help                         Show this help
```

### 2. `vexo run`

Starts the development server with:
- Hot reload (file watcher + SSE)
- DevTools (port 2728)
- Inspector Protocol
- Error overlay

### 3. `vexo build`

Production build with:
- Full compilation pipeline
- Tree shaking
- Asset optimization
- Minification
- Build report

### 4. `vexo new <name>`

Creates a new project with minimal structure:
```
main.vx
route.vx
module.yaml
vexo.yaml
composer.json
pages/
components/
services/
assets/
```

### 5. DevTools

Auto-started with `vexo run` on port 2728:
```
POST /__vexo/command  → Execute inspector command
GET  /__vexo/events   → SSE event stream
GET  /__vexo/info     → Protocol info
```

---

## Compatibility

- CLI is the only supported way to interact with Vexo
- All commands return exit code 0 on success, 1 on failure
- `vexo help` or `vexo` shows the full help text
