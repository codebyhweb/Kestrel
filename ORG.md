# The Kestrel Organization

> **Kestrel is not a framework. It is a platform made of many interoperable projects.**

Think of Kestrel like Microsoft, Google, or JetBrains — everything has a purpose.
Each project communicates through the [Kestrel Protocols](specs/vxs-0.1/) (RFC-011),
can be replaced independently, and follows the VXS specification (RFC-012).

```
                    VEXO
                      │
 ┌────────────────────┼────────────────────┐
 │                    │                    │
 Core              Developer          Cloud
```

---

## Core

| Project | Purpose | Code |
|---------|---------|------|
| **SDK** ⭐ | Installed once, on PATH. The whole toolkit: CLI + compiler + parser + runtime + kernel + engine + build tools + managers. Ships embedded PHP. | [`sdk/`](sdk/) (bin/, src/) |
| **Framework** ⭐ | The starter application developers use — a working Kestrel app built on the SDK. | [`framework/`](framework/) (the runnable app) |

The SDK is the single home of the consolidated toolchain. Each sub-system lives
inside `sdk/src/`:

| In-SDK project | Purpose | Code |
|----------------|---------|------|
| Runtime | Runs apps: Kernel + Renderer + Layout + State + Scheduler + Native Bridge. | [`sdk/src/Runtime/`](sdk/src/Runtime/) |
| Compiler | `.vx` → AST → IR → `.vxb`. | [`sdk/src/Compiler/`](sdk/src/Compiler/), [`sdk/src/Language/`](sdk/src/Language/) |
| Kernel | Executes `.vxb` bundles. | [`sdk/src/Kernel/`](sdk/src/Kernel/) |
| Engine | Low-level execution engine shared by renderers. | [`sdk/src/Engine/`](sdk/src/Engine/) |
| CLI | `kestrel` commands. | [`sdk/src/CLI/`](sdk/src/CLI/), [`sdk/bin/`](sdk/bin/) |
| Live (backend) | Live Server + Hot Swap for the Kestrel Live mobile app. | [`sdk/src/DevTools/`](sdk/src/DevTools/) |
| Connect | Background service: USB, Wi-Fi pairing, logs, Hot Swap. | [`sdk/src/DevTools/KestrelConnect.php`](sdk/src/DevTools/KestrelConnect.php) |
| Hub | Community marketplace. | [`sdk/src/Hub/`](sdk/src/Hub/) |
| DevTools + Inspector Protocol | Inspector, Performance, Timeline, Memory, Logs, State. | [`sdk/src/DevTools/`](sdk/src/DevTools/) |
| Modules | Official native modules (Camera, Storage, Bluetooth...). | [`sdk/src/Native/`](sdk/src/Native/) |
| Design System | Tokens, icons, typography, motion. | [`sdk/src/Design/`](sdk/src/Design/) |

## Developer (standalone projects)

| Project | Purpose | Code |
|---------|---------|------|
| [Studio](studio/) ⭐ | Desktop development control center (not an IDE). | scaffold |
| [Language Server](language-server/) | One LSP for VS Code, PHPStorm, Cursor, Zed, Neovim. | scaffold |
| [VS Code Extension](vscode-extension/) | Uses the VLS. | scaffold |
| [JetBrains Plugin](jetbrains-plugin/) | For PHPStorm/IntelliJ. | scaffold |

## Tooling & Cloud

| Project | Purpose | Code |
|---------|---------|------|
| [Formatter](formatter/) | `kestrel format`. | scaffold |
| [Linter](linter/) | `kestrel lint`. | scaffold |
| [Test](test/) | `kestrel test`. | [`test/`](test/) |
| [Docs](docs/) | Official documentation site. | [`README.md`](README.md), [`specs/`](specs/), [`rfcs/`](rfcs/) |
| [Playground](playground/) | Online `.vx` editor in the browser. | scaffold |
| [Cloud](cloud/) | Build, OTA, CI/CD, crash reports, analytics. | scaffold |
| [Templates](templates/) | Official starter kits. | scaffold |
| [Components](components/) | Official adaptive UI library. | [`components/`](components/) |
| [Specs](specs/) | The VXS formal standards. | [`specs/`](specs/) |
| [Examples](examples/) | Reference apps. | scaffold |

---

## The Pipeline

```
Developer → SDK → Compiler → .vxb → Kernel → Engine → Platform Renderer → Android/iOS/Windows/Linux/macOS/Web
```

- **Kernel** manages application lifecycle and services.
- **Engine** turns the Kestrel UI tree into native views efficiently.

---

## Rules

1. **Protocols over dependencies** — projects talk via protocols, never internals.
2. **Specification first** — implementation follows VXS.
3. **One purpose per project** — new features fit into an existing project.
4. **Replaceable** — any project can be swapped behind its protocol.

See [RFC-015](rfcs/RFC-015-kestrel-organization.md).
