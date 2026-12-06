# ⚡ Vexo

> **Everything is Executable PHP.**  
> The Native Runtime for PHP — a cross-platform application platform where Everything is a Component.
>
> *Not a PHP framework. A new category: write plain PHP, get native apps on every platform.*

**Vexo is an organization, not a monolith.** See [`ORG.md`](ORG.md) for the full
ecosystem — SDK, Framework, Runtime, Compiler, Kernel, Engine, CLI, Studio, Live,
Connect, Hub, DevTools, Language Server, extensions, tooling, and cloud. Every
project communicates through the Vexo Protocols and follows VXS
([`spec/`](spec/)). Formal proposal: [RFC-015](rfcs/RFC-015-vexo-organization.md).

---

## Philosophy

**If the runtime can safely do something automatically, the developer should not have to write it manually.**

- No classes required — just variables and functions
- No manual refresh() calls — the runtime watches changes
- No polling — the dependency graph knows exactly what to update
- No platform-specific code — one PHP API runs everywhere
- No build configuration — `vexo run` just works

---

## Project Structure

The repository is the **Vexo Organization** — one folder per ecosystem project
(see [`ORG.md`](ORG.md) and [RFC-015](rfcs/RFC-015-vexo-organization.md)).

```
vexo/  (organization workspace)
├── sdk/                 ← Vexo SDK — the whole toolkit
│   ├── bin/vexo.php     ← CLI entry
│   └── src/             ← Runtime, Compiler, Kernel, Engine, CLI, DevTools, Hub,
│                          Native (modules), Design, Support (VSL), Protocol
├── framework/           ← Vexo Framework — the starter app built on the SDK
│                          (main.vx, pages/, components/, services/, assets/, web/)
├── specs/               ← Vexo Specification (VXS 0.1)
├── rfcs/                ← RFCs (001–015)
├── test/                ← Vexo Test (kernel test suite)
├── examples/            ← Future reference apps
├── studio/  cloud/  language-server/  vscode-extension/  jetbrains-plugin/
├── formatter/  linter/  playground/  templates/  components/  docs/
└── (scaffold projects — see ORG.md for the full map)
```

A **Vexo app** is a small project like `framework/`:

```
my-app/
├── main.vx              ← Entry point
├── route.vx             ← Declarative routes
├── module.yaml          ← Module manifest (every project is a module)
├── vexo.yaml            ← Application Manifest (RFC-009)
├── composer.json
├── pages/               ← Route-dispatched page components
├── components/          ← Reusable UI components
├── services/            ← Business logic
├── assets/              ← Static assets
└── web/                 ← Web-specific files (optional)
```

---

## Vexo Standard Library (VSL) — RFC-013

> **If every app needs something, it belongs in the standard library — not as a module.**

The VSL is **always available** — no installation. `Vexo\Support\*`, auto-exposed in every `.vx` file (no `use` needed):

```php
Http::get('https://api.example.com');          // HTTP
Cache::put('key', $value, 3600);                // caching
collect($users)->where('active', true);         // collections
Color::blue(500);                               // palette (#3B82F6)
Crypto::encrypt($secret, $key);                 // AES-256-GCM
validate($input, ['email' => 'required|email']); // validation
Date::now();                                    // dates & times
Logger::info('User logged in');                 // DevTools-integrated logs
Storage::get('token');                          // persistent storage
```

Global helpers: `collect()`, `validate()`, `env()`, `config()`, `cache()`, `logger()`.
Source: [`framework/src/Support/`](framework/src/Support/).

---

## The `.vx` File — Everything is a Component

Every `.vx` file has exactly three sections:

```vx
<?php
// ── Logic ──
// Just PHP — no class, no extends, no public
$count = 0;

function increment()
{
    $count++;
}
?>

<template>
<!-- ── Template ── -->
<div class="container">
    <h1>{{ $count }}</h1>
    <button @click="increment">+</button>
</div>
</template>

<style>
/* ── Style ── */
.container { padding: 2rem; }
</style>
```

### Key: No Classes Required

The compiler automatically wraps your variables and functions into a Component class:

| You write | Compiler generates |
|-----------|-------------------|
| `$count = 0;` | `public $count = 0;` |
| `function increment() { $count++; }` | `public function increment() { $this->count++; }` |

---

## Template Language

Real HTML with special attributes for dynamic behavior:

### Data Binding

```html
{{ $username }}              <!-- Text interpolation -->
<img :src="$avatar">         <!-- Dynamic attribute -->
<button :disabled="$loading"><!-- Boolean binding -->
```

### Events

```html
<button @click="save">
<input @input="search">
<form @submit="login">
<select @change="onChange">
```

### Directives

```html
<div @if="$loggedIn">        <!-- Conditional -->
<div @show="$loading">       <!-- Visibility -->
<li @foreach="$users as $user"><!-- Loop -->
<input @model="email">       <!-- Two-way binding -->
```

### Components as Tags

```html
<Button text="Save" variant="primary" />
<Card title="Users"><p>Content</p></Card>
<Chart :data="$sales" />
```

### Slots

```html
<!-- Parent -->
<Card>Content goes into slot</Card>

<!-- Card.vx -->
<div class="card"><slot /></div>
```

---

## Reactivity System

Everything is reactive by default — no signals, no setState, no manual tracking.

```
$this->count++;
    ↓
__set("count", 6)
    ↓
PropertyTracker → DependencyGraph → ["h1_count"]
    ↓
DomPatcher → [{el:"h1_count", h:"<h1>6</h1>"}]
    ↓
vexo.js → Only the H1 element updates
```

**No polling. No full refreshes. No manual calls.**

---

## Runtime

Every component is a living object with its own Runtime:

### Lifecycle

```
boot()    → Component created, properties available
mount()   → Template rendered and attached
ready()   → Fully interactive
destroy() → Cleanup
```

### Built-in Capabilities

```php
// Timers
every(1000, function() { $count++; });
after(5000, function() { notification()->toast("Time's up!"); });

// Events
emit("logout");
listen("logout", function() { $user = null; });

// Watchers
watch("email", function($new, $old) { validate(); });

// Computed properties
computed("fullName", function() { return $first . ' ' . $last; });

// Background tasks
task(function() { http()->get('/api/data'); });
```

### Automatic Async Actions

```php
function login()
{
    // Runtime auto-manages loading state
    sleep(3);
    navigate(Home);
}
```

```html
<button @click="login">
    <span @if="$loginLoading">Loading...</span>
    Login
</button>
```

No manual loading flags. The runtime manages the action lifecycle.

---

## The `app()` Object

Everything comes from one central object:

```php
$app = app();

$app->router();         // Route matching
$app->storage();        // Data persistence
$app->theme();          // Theme (light/dark)
$app->events();         // Event bus
$app->platform();       // Platform detection
$app->permissions();    // Permission requests
$app->cache();          // Runtime cache
$app->metrics();        // Performance
$app->background(fn);   // Background tasks

// Register custom services
app()->register('ai', new AIService());
app()->ai()->generate($prompt);
```

---

## State Management

### Local State

```php
$count = 0;  // ← Reactive, local to this component
```

### Global State

```php
// Set anywhere
$app = state("app");
$app->user = $user;

// Get anywhere
$app = state("app");
echo $app->user;
```

---

## Native Bridge — One API, Every Platform

```php
Camera::capture();           // Photos
$pos = Location::current();  // GPS
Storage::put('key', $val);   // Persistence
Notification::toast('Hi!');  // Alerts
Http::get('/api/users');     // HTTP requests
Clipboard::copy('Hello');    // Clipboard
Biometric::authenticate();   // Fingerprint / Face ID
Bluetooth::scan();           // Bluetooth devices
Nfc::read();                 // NFC tags
Scanner::scan();             // QR codes
Share::text('Hello');        // Share sheet
Permission::camera();        // Permissions
```

The `NativeBridge` automatically routes to the correct platform implementation — Android, iOS, Windows, Linux, macOS, or Web.

---

## Vexo Hub — Module System

```bash
vexo add camera        # "core module — already available"
vexo add maps          # Installs from Vexo Hub
vexo add stripe        # Payment processing
vexo remove maps       # Remove a module
vexo search chart      # Search the Hub
vexo info firebase     # Module details
vexo publish           # Publish your module
vexo graph             # Show dependency tree
```

Every module has a standard structure:

```
camera/
├── module.yaml         ← Module manifest
├── src/                ← PHP API
├── android/            ← Native implementations
├── ios/
├── windows/
├── linux/
├── macos/
├── web/
└── README.md
```

### Module Levels

| Badge | Level | Maintained by |
|-------|-------|--------------|
| ✓ Official | Core | Vexo Team |
| ✓ Verified | Partner | Companies + Vexo |
| ○ Community | Community | Anyone |

---

## The Compiler & `.vxb` Bundle

### Pipeline

```
.vx  →  Discovery  →  Validation  →  Compilation  →  Optimization  →  Assets  →  .vxb
```

### `.vxb` — Portable Compilation Target

```
app.vxb
├── Compiled components (with IR)
├── Asset manifest
├── Global styles
├── Dependency graph
├── Source hashes
└── Metadata
```

**Build once, deploy anywhere:**
```
app.vxb → Android Renderer → Native Android App
app.vxb → iOS Renderer     → Native iOS App
app.vxb → Windows Renderer → Native Windows App
app.vxb → Web Renderer      → Web App
```

### Build Modes

```bash
vexo run         # Development — fast, debug, hot reload
vexo profile     # Profile — performance measurements
vexo build       # Production — optimization, tree shaking, minification
```

### Incremental Compilation

Only changed files are recompiled. `.vexo/cache/` stores compiled versions with source hashes. If `Button.vx` hasn't changed, it loads from cache in microseconds.

### Error Recovery

An error in one component doesn't stop the build:
```
✗ Login.vx: Undefined variable $usernme
  💡 Did you mean $userName?

Remaining components compiled successfully.
```

---

## DevTools

Auto-started with `vexo run` on port 2728:

```
  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
   ⚡ VEXO DEVTOOLS
  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
   📱 Devices        🧩 Components
   🗂 Navigation     🌐 Network
   📦 Storage        ⚡ Performance
   🐞 Logs           🎨 Theme
  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
```

Everything communicates through the Inspector Protocol:

```bash
POST /__vexo/command  {"command": "components.tree"}
POST /__vexo/command  {"command": "state.set", "params": {"property": "count", "value": 100}}
POST /__vexo/command  {"command": "theme.set", "params": {"key": "primary", "value": "#FF0000"}}
```

---

## CLI Reference

```bash
── Project ──────────────────────────
  vexo new <name>              Create a new project
  vexo run                     Start development server
  vexo build                   Production build → .vxb
  vexo profile                 Performance measurements
  vexo doctor                  Diagnose project setup

── Vexo Hub ────────────────────────
  vexo add <module>            Install a module
  vexo remove <module>         Remove a module
  vexo search <query>          Search Vexo Hub
  vexo info <module>           Module details
  vexo publish                 Publish as a module
  vexo graph                   Show dependency graph

── Platform ────────────────────────
  vexo platform add <name>     Add a platform target
  vexo platform list           List platforms

── Components ──────────────────────
  vexo make:component <name>   Scaffold a .vx component
  vexo list                    List all components

── System ──────────────────────────
  vexo update                  Update dependencies
  vexo clean                   Clean build artifacts
```

---

## Complete Example

```vx
<?php

$email = '';
$password = '';
$remember = false;

function rules()
{
    return [
        'email' => 'required|email',
        'password' => 'required|min:8',
    ];
}

function login()
{
    if (!validate()) return;

    $response = Http::post('/api/login', [
        'email' => $email,
        'password' => $password,
    ]);

    if ($response->ok()) {
        $app = state('app');
        $app->user = $response->json();
        navigate(Dashboard::class);
    }
}

?>

<template>

<div class="login-page">
    <h1>Welcome Back</h1>

    <form @submit="login">
        <label>Email</label>
        <input type="email" @model="email" placeholder="you@example.com">
        <error field="email" />

        <label>Password</label>
        <input type="password" @model="password" placeholder="••••••••">
        <error field="password" />

        <Button text="Sign In" variant="primary" :loading="$loginLoading" />
    </form>

    <p>Don't have an account? <a href="/register">Register</a></p>
</div>

</template>

<style>
.login-page {
    max-width: 400px;
    margin: 0 auto;
    padding: 2rem;
}
</style>
```

---

## Quick Start

```bash
# Create a project
composer create-project vexo/app todo
cd todo

# Start developing
vexo run
# → App:       http://localhost:2727
# → DevTools:  http://localhost:2728/__vexo

# Add features
vexo add camera
vexo add maps

# Build for production
vexo build
# → Output: .vexo/app.vxb

# Add a platform
vexo platform add android
vexo platform add ios
```

---

## Architecture Overview

```
                         ┌──────────────┐
                         │   .vx File   │
                         │ (Logic+Temp+ │
                         │    Style)    │
                         └──────┬───────┘
                                │
                         ┌──────▼───────┐
                         │   Compiler   │
                         │  (Pipeline)  │
                         └──────┬───────┘
                                │
                         ┌──────▼───────┐
                         │   .vxb Bundle│
                         │  (Portable   │
                         │   Compilation│
                         │   Target)    │
                         └──────┬───────┘
                                │
            ┌───────────────────┼───────────────────┐
            │                   │                   │
     ┌──────▼──────┐   ┌───────▼──────┐   ┌───────▼──────┐
     │   Web       │   │   Android    │   │     iOS      │
     │  Renderer   │   │  Renderer    │   │   Renderer   │
     │  (HTML/CSS) │   │ (Material)   │   │  (SwiftUI)   │
     └─────────────┘   └──────────────┘   └──────────────┘
            │                   │                   │
     ┌──────▼──────┐   ┌───────▼──────┐   ┌───────▼──────┐
     │  Browser    │   │  Android     │   │    iOS       │
     │  App        │   │  App         │   │    App       │
     └─────────────┘   └──────────────┘   └──────────────┘
```

---

## Vexo Specification (VXS)

The authoritative, versioned specification lives in [`specs/`](specs/):

> **Everything is Executable PHP.**
>
> The implementation must follow the specification — not the other way around.

VXS **0.1** (frozen) — Parts 0–IX: Runtime Contract, Language, Compiler,
Runtime, Kernel, Rendering, Module Protocol, Bundle Format, Inspector
Protocol, Native Bridge.

The canonical protocol interfaces are in [`framework/src/Protocol/`](framework/src/Protocol/).
The runtime contract (RFC-012) is machine-readable in
[`framework/src/Protocol/RuntimeContract.php`](framework/src/Protocol/RuntimeContract.php).

---

## RFCs

The full Vexo Language Specification is at [`LANGUAGE.md`](LANGUAGE.md).

Formal RFC documents are in [`rfcs/`](rfcs/):

| RFC | Title |
|-----|-------|
| 001 | `.vx` Component Format |
| 002 | Runtime Architecture |
| 003 | Compiler & `.vxb` Bundle |
| 004 | Module System |
| 005 | Rendering Engine |
| 006 | Runtime APIs |
| 007 | CLI Specification |
| 008 | Design System |
| 009 | Application Manifest |
| 010 | Vexo Kernel |
| 011 | The Vexo Protocol |
| 012 | The Vexo Runtime Contract |
| 013 | The Vexo Standard Library |
| 014 | Vexo Live — How Apps Are Launched |

---

## Vexo Live & Hot Swap (RFC-014)

> Stop asking how Flutter runs apps. **If Vexo was invented today, how should apps be launched?**

Two dev modes, no APK/IPA during development:

```bash
vexo run                # Live Mode — stream app.vxb to Vexo Live, no build
vexo run --native       # Native Mode — build + install the real package
vexo run android        # target a platform (or auto-detect)
vexo devices            # list connected devices
vexo emulator start     # Android Emulator
vexo simulator start    # iOS Simulator
```

**Hot Swap** — the innovation beyond Expo: change `Login.vx`, the compiler
recompiles only `Login`, and the device receives a component patch that swaps
that single live component. No reload. See [`vexo/src/DevTools/HotSwap.php`](vexo/src/DevTools/HotSwap.php).

Three products: **Vexo Live** (dev runtime, install once), **Vexo Studio**
(desktop companion), **Vexo Connect** (background device service).

Live Server endpoints (port 3000): `/__vexo/live/manifest`, `/__vexo/live/bundle`,
`/__vexo/live/connect`, `/__vexo/live/events` (SSE), `/__vexo/live/qr`.

---

## License

MIT
