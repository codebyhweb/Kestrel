# ⚡ Kestrel

> **Everything is Executable PHP.**  
> The Native Runtime for PHP — a cross-platform application platform where Everything is a Component.
>
> *Not a PHP framework. A new category: write plain PHP, get native apps on every platform.*

**Kestrel is an organization, not a monolith.** See [`ORG.md`](ORG.md) for the full
ecosystem — SDK, Framework, Runtime, Compiler, Kernel, Engine, CLI, Studio, Live,
Connect, Hub, DevTools, Language Server, extensions, tooling, and cloud. Every
project communicates through the Kestrel Protocols and follows VXS
([`spec/`](spec/)). Formal proposal: [RFC-015](rfcs/RFC-015-kestrel-organization.md).

---

## Philosophy

**If the runtime can safely do something automatically, the developer should not have to write it manually.**

- No classes required — just variables and functions
- No manual refresh() calls — the runtime watches changes
- No polling — the dependency graph knows exactly what to update
- No platform-specific code — one PHP API runs everywhere
- No build configuration — `kestrel run` just works

---

## Project Structure

The repository is the **Kestrel Organization** — one folder per ecosystem project
(see [`ORG.md`](ORG.md) and [RFC-015](rfcs/RFC-015-kestrel-organization.md)).

```
kestrel/  (organization workspace)
├── sdk/                 ← Kestrel SDK — the whole toolkit
│   ├── bin/kestrel.php     ← CLI entry
│   └── src/             ← Runtime, Compiler, Kernel, Engine, CLI, DevTools, Hub,
│                          Native (modules), Design, Support (VSL), Protocol
├── framework/           ← Kestrel Framework — the starter app built on the SDK
│                          (main.vx, pages/, components/, services/, assets/, web/)
├── specs/               ← Kestrel Specification (VXS 0.1)
├── rfcs/                ← RFCs (001–015)
├── test/                ← Kestrel Test (kernel test suite)
├── examples/            ← Future reference apps
├── studio/  cloud/  language-server/  vscode-extension/  jetbrains-plugin/
├── formatter/  linter/  playground/  templates/  components/  docs/
└── (scaffold projects — see ORG.md for the full map)
```

A **Kestrel app** is a small project like `framework/`:

```
my-app/
├── main.vx              ← Entry point
├── route.vx             ← Declarative routes
├── module.yaml          ← Module manifest (every project is a module)
├── kestrel.yaml            ← Application Manifest (RFC-009)
├── composer.json
├── pages/               ← Route-dispatched page components
├── components/          ← Reusable UI components
├── services/            ← Business logic
├── assets/              ← Static assets
└── web/                 ← Web-specific files (optional)
```

---

## Kestrel Standard Library (VSL) — RFC-013

> **If every app needs something, it belongs in the standard library — not as a module.**

The VSL is **always available** — no installation. `Kestrel\Support\*`, auto-exposed in every `.vx` file (no `use` needed):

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
kestrel.js → Only the H1 element updates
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

## Kestrel Hub — Module System

```bash
kestrel add camera        # "core module — already available"
kestrel add maps          # Installs from Kestrel Hub
kestrel add stripe        # Payment processing
kestrel remove maps       # Remove a module
kestrel search chart      # Search the Hub
kestrel info firebase     # Module details
kestrel publish           # Publish your module
kestrel graph             # Show dependency tree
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
| ✓ Official | Core | Kestrel Team |
| ✓ Verified | Partner | Companies + Kestrel |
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
kestrel run         # Development — fast, debug, hot reload
kestrel profile     # Profile — performance measurements
kestrel build       # Production — optimization, tree shaking, minification
```

### Incremental Compilation

Only changed files are recompiled. `.kestrel/cache/` stores compiled versions with source hashes. If `Button.vx` hasn't changed, it loads from cache in microseconds.

### Error Recovery

An error in one component doesn't stop the build:
```
✗ Login.vx: Undefined variable $usernme
  💡 Did you mean $userName?

Remaining components compiled successfully.
```

---

## DevTools

Auto-started with `kestrel run` on port 2728:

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
POST /__kestrel/command  {"command": "components.tree"}
POST /__kestrel/command  {"command": "state.set", "params": {"property": "count", "value": 100}}
POST /__kestrel/command  {"command": "theme.set", "params": {"key": "primary", "value": "#FF0000"}}
```

---

## CLI Reference

```bash
── Project ──────────────────────────
  kestrel new <name>              Create a new project
  kestrel run                     Start development server
  kestrel build                   Production build → .vxb
  kestrel profile                 Performance measurements
  kestrel doctor                  Diagnose project setup

── Kestrel Hub ────────────────────────
  kestrel add <module>            Install a module
  kestrel remove <module>         Remove a module
  kestrel search <query>          Search Kestrel Hub
  kestrel info <module>           Module details
  kestrel publish                 Publish as a module
  kestrel graph                   Show dependency graph

── Platform ────────────────────────
  kestrel platform add <name>     Add a platform target
  kestrel platform list           List platforms

── Components ──────────────────────
  kestrel make:component <name>   Scaffold a .vx component
  kestrel list                    List all components

── System ──────────────────────────
  kestrel update                  Update dependencies
  kestrel clean                   Clean build artifacts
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
composer create-project kestrel/app todo
cd todo

# Start developing
kestrel run
# → App:       http://localhost:2727
# → DevTools:  http://localhost:2728/__kestrel

# Add features
kestrel add camera
kestrel add maps

# Build for production
kestrel build
# → Output: .kestrel/app.vxb

# Add a platform
kestrel platform add android
kestrel platform add ios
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

## Kestrel Specification (VXS)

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

The full Kestrel Language Specification is at [`LANGUAGE.md`](LANGUAGE.md).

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
| 010 | Kestrel Kernel |
| 011 | The Kestrel Protocol |
| 012 | The Kestrel Runtime Contract |
| 013 | The Kestrel Standard Library |
| 014 | Kestrel Live — How Apps Are Launched |

---

## Kestrel Live & Hot Swap (RFC-014)

> Stop asking how Flutter runs apps. **If Kestrel was invented today, how should apps be launched?**

Two dev modes, no APK/IPA during development:

```bash
kestrel run                # Live Mode — stream app.vxb to Kestrel Live, no build
kestrel run --native       # Native Mode — build + install the real package
kestrel run android        # target a platform (or auto-detect)
kestrel devices            # list connected devices
kestrel emulator start     # Android Emulator
kestrel simulator start    # iOS Simulator
```

**Hot Swap** — the innovation beyond Expo: change `Login.vx`, the compiler
recompiles only `Login`, and the device receives a component patch that swaps
that single live component. No reload. See [`kestrel/src/DevTools/HotSwap.php`](kestrel/src/DevTools/HotSwap.php).

Three products: **Kestrel Live** (dev runtime, install once), **Kestrel Studio**
(desktop companion), **Kestrel Connect** (background device service).

Live Server endpoints (port 3000): `/__kestrel/live/manifest`, `/__kestrel/live/bundle`,
`/__kestrel/live/connect`, `/__kestrel/live/events` (SSE), `/__kestrel/live/qr`.

---

## License

MIT
