# Kestrel

> The native runtime for PHP — write plain PHP, ship native apps.

`PHP 8.3+` · `Custom compiler & VM` · `LSP` · `VS Code extension` · `JetBrains plugin`

---

## Overview

Kestrel is an application platform, not a framework. It treats everything as a component and runs the same
PHP source on desktop, mobile and the web through a managed runtime, compiler and dependency graph.
The runtime handles reactivity, platform abstraction and hot reload so application code stays plain PHP.

## Features

- Component model with automatic reactivity — no manual refresh calls
- Dependency graph replaces polling and manual invalidation
- One PHP API that compiles to multiple targets
- Custom language surface (`.vx`) with a shipped formatter and linter
- Language server, VS Code extension and JetBrains plugin in-tree
- Specification (`specs/`, VXS 0.1) and public RFC process (`rfcs/`)

## Tech Stack

- PHP 8.3+
- Custom compiler & VM
- LSP
- VS Code extension
- JetBrains plugin

## Project Structure

```
Kestrel/
├── `sdk/` — the toolkit: runtime, compiler, kernel, engine, CLI, devtools
├── `framework/` — starter application built on the SDK
├── `specs/` — Kestrel specification (VXS 0.1)
├── `language-server/`, `vscode-extension/`, `jetbrains-plugin/` — editor tooling
├── `test/` — kernel test suite
```

## Getting Started

```bash
git clone https://github.com/codebyhweb/Kestrel
```

```
cd Kestrel
```

```
php sdk/bin/kestrel.php run
```

## Configuration

Secrets are never committed. Copy `.env.example` to `.env` and supply your own values.

Start with `README.md` and `ORG.md`, then `specs/` for the formal language definition.

## License

MIT — see [LICENSE](LICENSE).

---

Built by [CodeByHWeb](https://github.com/codebyhweb).
