# RFC-015: The Kestrel Organization

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-31

---

## Summary

Define Kestrel as an **organization of interoperable projects**, not a single framework. Like Microsoft, Google, or JetBrains — every project has a purpose, communicates through the Kestrel Protocols (RFC-011), and can be replaced independently.

> **Kestrel is not a framework. It is a platform made of many interoperable projects.**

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
| 1 | **Kestrel SDK** ⭐ | Installed once, added to PATH. CLI + compiler + parser + build tools + package/device/emulator/module managers. Ships embedded PHP (like Node ships npm). | `kestrel/` (CLI entry, `kestrel.bat`) |
| 2 | **Kestrel Framework** ⭐ | The Composer package developers use. `.vx`, Runtime, Kernel, Components, Standard Library, Native APIs. | `kestrel/src/` + `composer.json` |
| 3 | **Kestrel Runtime** | Runs applications. Kernel + Renderer + Layout + State + Scheduler + Native Bridge. Every app embeds it. | `kestrel/src/Runtime/`, `kestrel/src/AppRuntime.php` |
| 4 | **Kestrel Compiler** | `.vx` → AST → IR → `.vxb`. Nothing else. | `kestrel/src/Compiler/`, `kestrel/src/Language/`, `kestrel/src/Engine/` |
| 5 | **Kestrel Kernel** | Executes `.vxb` bundles. | `kestrel/src/Kernel/` |
| 6 | **Kestrel Engine** | Low-level execution engine shared by every renderer: Layout, Rendering Pipeline, Animation, Events, Accessibility, Asset Loader, Text. | `kestrel/src/Engine/` |
| 7 | **Kestrel CLI** | `kestrel` commands: new, run, build, add, devices, emulator... | `kestrel/src/CLI/`, `kestrel/bin/kestrel.php` |

### Developer (the experience)

| # | Project | Purpose | Status |
|---|---------|---------|--------|
| 8 | **Kestrel Studio** ⭐ | Desktop development control center. Device Manager, Emulator, Project Manager, Module Browser, Performance, Logs, Inspector, Build, AI, Cloud. Not an IDE. | scaffold |
| 9 | **Kestrel Live** | Mobile dev runtime (like Expo Go). Install once, runs every dev build. | `kestrel/src/DevTools/` (LiveServer + HotSwap) |
| 10 | **Kestrel Connect** | Background service: USB detection, Wi-Fi pairing, log forwarding, Hot Swap, device discovery. CLI → Connect → devices. | `kestrel/src/DevTools/KestrelConnect.php` |
| 11 | **Kestrel Hub** ⭐ | Community marketplace: modules, templates, themes, components, plugins, starter kits, docs, verified publishers. | `kestrel/src/Hub/` |
| 12 | **Kestrel DevTools** | Independent app (embeddable in Studio): Inspector, Performance, Timeline, Memory, Logs, State, Router, Database, Storage, API Monitor. | `kestrel/src/DevTools/` |
| 13 | **Kestrel Inspector Protocol** | The communication protocol: Studio, CLI, IDE, DevTools all talk to running apps. | `kestrel/src/DevTools/InspectorProtocol.php` |
| 14 | **Kestrel Language Server (VLS)** | One LSP for VS Code, PHPStorm, Cursor, Zed, Neovim. Completion, diagnostics, hover, refactoring, go-to-def, rename, component nav, route awareness. | scaffold |
| 15 | **Kestrel VS Code Extension** | Uses VLS. Syntax highlighting, snippets, debugging, one-click run, component preview. | scaffold |
| 16 | **Kestrel JetBrains Plugin** | Same for PHPStorm/IntelliJ. | scaffold |

### Tooling & Cloud

| # | Project | Purpose | Status |
|---|---------|---------|--------|
| 17 | **Kestrel Formatter** | `kestrel format` — like dart format / prettier. | scaffold |
| 18 | **Kestrel Linter** | `kestrel lint` — performance, a11y, security, best practices, unused components, dead code. | scaffold |
| 19 | **Kestrel Test** | `kestrel test` — unit, component, integration, E2E, performance, snapshot. | `tests/` (PHP) |
| 20 | **Kestrel Documentation** | Official site: API docs, guides, examples, videos, RFCs, playground. | `README.md`, `spec/`, `rfcs/` |
| 21 | **Kestrel Playground** | Online `.vx` editor that runs in the browser. | scaffold |
| 22 | **Kestrel Cloud** | Cloud Build, OTA Updates, CI/CD, Crash Reports, Live Preview, Testing, Analytics, Device Dashboard. | scaffold |
| 23 | **Kestrel Create** | `kestrel create blog` — template scaffolding (like create-react-app). | CLI `kestrel new` |
| 24 | **Kestrel Templates** | Official starters: Blank, Dashboard, POS, E-commerce, Chat, School, CRM, Portfolio, Landing, FinTech, Healthcare. | scaffold |
| 25 | **Kestrel Components** | Official adaptive UI library: Button, Input, Dialog, Table, Calendar, Chart, Navbar, Sidebar. | `components/` |
| 26 | **Kestrel Modules** | Official native modules: Camera, Storage, Bluetooth, Maps, SQLite, Notifications, Biometrics, Sensors, Files, Audio, Video, AI. | `kestrel/src/Native/` |
| 27 | **Kestrel Design System (VDS)** | Design tokens, icons, spacing, typography, animations, adaptive components. | `kestrel/src/Design/` |
| 28 | **Kestrel Specifications (VXS)** | The formal standards: Language, Runtime, Kernel, Compiler, Modules, Bundle, Renderer, Inspector, Cloud, CLI. | `spec/` |
| 29 | **Kestrel Examples** | Reference apps. | scaffold |

---

## The Pipeline

```
Developer
    │
    ▼
Kestrel SDK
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

The **Engine** (project 6) is the low-level layer shared by every renderer. The **Kernel** manages application lifecycle and services; the **Engine** turns the Kestrel UI tree into native views efficiently.

---

## Repository Organization

```
kestrel-org/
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

In the current monorepo workspace, each folder is created with an identity README; the code that already exists lives under `kestrel/src/` and is mapped per project above. As the org matures, each project becomes its own repository.

---

## Rules

1. **Protocols over dependencies** — projects communicate via the Kestrel Protocols (RFC-011), never via each other's internals.
2. **Specification first** — the implementation follows VXS (RFC-012's discipline).
3. **One purpose per project** — every new feature fits into an existing project; no new top-level repos without an RFC.
4. **Replaceable** — any project can be swapped for another implementation that speaks the protocol.
