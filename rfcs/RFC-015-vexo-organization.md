# RFC-015: The Vexo Organization

**Status:** Draft  
**Author:** Vexo Team  
**Date:** 2026-07-31

---

## Summary

Define Vexo as an **organization of interoperable projects**, not a single framework. Like Microsoft, Google, or JetBrains — every project has a purpose, communicates through the Vexo Protocols (RFC-011), and can be replaced independently.

> **Vexo is not a framework. It is a platform made of many interoperable projects.**

---

## The Ecosystem

```
                    VEXO
                      │
 ┌────────────────────┼────────────────────┐
 │                    │                    │
 Core              Developer          Cloud
```

### Core (the foundation)

| # | Project | Purpose | Status |
|---|---------|---------|--------|
| 1 | **Vexo SDK** ⭐ | Installed once, added to PATH. CLI + compiler + parser + build tools + package/device/emulator/module managers. Ships embedded PHP (like Node ships npm). | `vexo/` (CLI entry, `vexo.bat`) |
| 2 | **Vexo Framework** ⭐ | The Composer package developers use. `.vx`, Runtime, Kernel, Components, Standard Library, Native APIs. | `vexo/src/` + `composer.json` |
| 3 | **Vexo Runtime** | Runs applications. Kernel + Renderer + Layout + State + Scheduler + Native Bridge. Every app embeds it. | `vexo/src/Runtime/`, `vexo/src/AppRuntime.php` |
| 4 | **Vexo Compiler** | `.vx` → AST → IR → `.vxb`. Nothing else. | `vexo/src/Compiler/`, `vexo/src/Language/`, `vexo/src/Engine/` |
| 5 | **Vexo Kernel** | Executes `.vxb` bundles. | `vexo/src/Kernel/` |
| 6 | **Vexo Engine** | Low-level execution engine shared by every renderer: Layout, Rendering Pipeline, Animation, Events, Accessibility, Asset Loader, Text. | `vexo/src/Engine/` |
| 7 | **Vexo CLI** | `vexo` commands: new, run, build, add, devices, emulator... | `vexo/src/CLI/`, `vexo/bin/vexo.php` |

### Developer (the experience)

| # | Project | Purpose | Status |
|---|---------|---------|--------|
| 8 | **Vexo Studio** ⭐ | Desktop development control center. Device Manager, Emulator, Project Manager, Module Browser, Performance, Logs, Inspector, Build, AI, Cloud. Not an IDE. | scaffold |
| 9 | **Vexo Live** | Mobile dev runtime (like Expo Go). Install once, runs every dev build. | `vexo/src/DevTools/` (LiveServer + HotSwap) |
| 10 | **Vexo Connect** | Background service: USB detection, Wi-Fi pairing, log forwarding, Hot Swap, device discovery. CLI → Connect → devices. | `vexo/src/DevTools/VexoConnect.php` |
| 11 | **Vexo Hub** ⭐ | Community marketplace: modules, templates, themes, components, plugins, starter kits, docs, verified publishers. | `vexo/src/Hub/` |
| 12 | **Vexo DevTools** | Independent app (embeddable in Studio): Inspector, Performance, Timeline, Memory, Logs, State, Router, Database, Storage, API Monitor. | `vexo/src/DevTools/` |
| 13 | **Vexo Inspector Protocol** | The communication protocol: Studio, CLI, IDE, DevTools all talk to running apps. | `vexo/src/DevTools/InspectorProtocol.php` |
| 14 | **Vexo Language Server (VLS)** | One LSP for VS Code, PHPStorm, Cursor, Zed, Neovim. Completion, diagnostics, hover, refactoring, go-to-def, rename, component nav, route awareness. | scaffold |
| 15 | **Vexo VS Code Extension** | Uses VLS. Syntax highlighting, snippets, debugging, one-click run, component preview. | scaffold |
| 16 | **Vexo JetBrains Plugin** | Same for PHPStorm/IntelliJ. | scaffold |

### Tooling & Cloud

| # | Project | Purpose | Status |
|---|---------|---------|--------|
| 17 | **Vexo Formatter** | `vexo format` — like dart format / prettier. | scaffold |
| 18 | **Vexo Linter** | `vexo lint` — performance, a11y, security, best practices, unused components, dead code. | scaffold |
| 19 | **Vexo Test** | `vexo test` — unit, component, integration, E2E, performance, snapshot. | `tests/` (PHP) |
| 20 | **Vexo Documentation** | Official site: API docs, guides, examples, videos, RFCs, playground. | `README.md`, `spec/`, `rfcs/` |
| 21 | **Vexo Playground** | Online `.vx` editor that runs in the browser. | scaffold |
| 22 | **Vexo Cloud** | Cloud Build, OTA Updates, CI/CD, Crash Reports, Live Preview, Testing, Analytics, Device Dashboard. | scaffold |
| 23 | **Vexo Create** | `vexo create blog` — template scaffolding (like create-react-app). | CLI `vexo new` |
| 24 | **Vexo Templates** | Official starters: Blank, Dashboard, POS, E-commerce, Chat, School, CRM, Portfolio, Landing, FinTech, Healthcare. | scaffold |
| 25 | **Vexo Components** | Official adaptive UI library: Button, Input, Dialog, Table, Calendar, Chart, Navbar, Sidebar. | `components/` |
| 26 | **Vexo Modules** | Official native modules: Camera, Storage, Bluetooth, Maps, SQLite, Notifications, Biometrics, Sensors, Files, Audio, Video, AI. | `vexo/src/Native/` |
| 27 | **Vexo Design System (VDS)** | Design tokens, icons, spacing, typography, animations, adaptive components. | `vexo/src/Design/` |
| 28 | **Vexo Specifications (VXS)** | The formal standards: Language, Runtime, Kernel, Compiler, Modules, Bundle, Renderer, Inspector, Cloud, CLI. | `spec/` |
| 29 | **Vexo Examples** | Reference apps. | scaffold |

---

## The Pipeline

```
Developer
    │
    ▼
Vexo SDK
    │
    ▼
Compiler
    │
    ▼
.vxb Bundle
    │
    ▼
Kernel
    │
    ▼
Engine
    │
    ▼
Platform Renderer
    │
    ▼
Android / iOS / Windows / Linux / macOS / Web
```

The **Engine** (project 6) is the low-level layer shared by every renderer. The **Kernel** manages application lifecycle and services; the **Engine** turns the Vexo UI tree into native views efficiently.

---

## Repository Organization

```
vexo-org/
├── sdk
├── framework
├── runtime
├── compiler
├── kernel
├── engine
├── cli
├── live
├── connect
├── studio
├── cloud
├── hub
├── devtools
├── language-server
├── vscode-extension
├── jetbrains-plugin
├── formatter
├── linter
├── test
├── docs
├── playground
├── templates
├── components
├── modules
├── design-system
├── specs
└── examples
```

In the current monorepo workspace, each folder is created with an identity README; the code that already exists lives under `vexo/src/` and is mapped per project above. As the org matures, each project becomes its own repository.

---

## Rules

1. **Protocols over dependencies** — projects communicate via the Vexo Protocols (RFC-011), never via each other's internals.
2. **Specification first** — the implementation follows VXS (RFC-012's discipline).
3. **One purpose per project** — every new feature fits into an existing project; no new top-level repos without an RFC.
4. **Replaceable** — any project can be swapped for another implementation that speaks the protocol.
