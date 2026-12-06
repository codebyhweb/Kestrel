# RFC-013: The Vexo Standard Library (VSL)

**Status:** Draft  
**Author:** Vexo Team  
**Date:** 2026-07-31

---

## Summary

Define the **Vexo Standard Library (VSL)** — the set of APIs that are **always available** in every Vexo app, with no installation. Just as PHP ships `strlen()`, `json_encode()`, and `array_map()`, Vexo ships its capabilities.

> **If every app needs something, it belongs in the standard library — not as a module.**

---

## Motivation

When someone installs Vexo, they shouldn't immediately need 20 modules.

Instead of:
```bash
composer require something/http
composer require cache
composer require env
```

Every Vexo app already has:
```php
Http::get();
Cache::put();
Env::get();
```

The VSL is the default toolbox. Modules are for *optional integrations and advanced features*.

---

## The VSL

```
VSL (Vexo\Support)
├── App           ├── Json          ├── Clipboard
├── Http          ├── Date          ├── Notification
├── Storage       ├── Time          ├── Animation
├── Cache         ├── Timer         ├── Color
├── Config        ├── Process       ├── Theme
├── Router        ├── Queue         ├── Network
├── Event         ├── Collection    ├── Image
├── Logger        ├── Validation    ├── Device
├── File          ├── Crypto        ├── Platform
├── Path          └── ...           └── Permission
```

No installation. Always available. `Vexo\Support\*`.

---

## Design Rules

Every VSL API must satisfy four rules:

| Rule | Meaning |
|------|---------|
| **Short** | Easy to type. |
| **Predictable** | Similar naming everywhere. |
| **Platform-neutral** | Same behavior across platforms where practical. |
| **Discoverable** | If you know one API, the others feel familiar. |

The verbs stay consistent:
```php
Storage::get();   Cache::get();   Config::get();   Env::get();
```

---

## Namespaces Without Ceremony

Inside `.vx` files, the compiler auto-exposes the VSL so developers write:

```php
$response = Http::get('https://api.example.com');
$users = collect($users)->where('active', true)->sortBy('name');
```

without `use` statements. Regular PHP files still import classes normally.

---

## Layers

The VSL creates a clean four-layer architecture:

```
Application
        │
        ▼
Vexo Standard Library   (always available)
        │
        ▼
Vexo Modules            (optional features)
        │
        ▼
Kernel & Native Bridge  (execution engine)
```

- **Standard Library** = capabilities every Vexo developer can rely on.
- **Modules** = optional integrations and advanced features.
- **Kernel** = the execution engine.

---

## Examples

```php
// Collections
$users = collect($users)
    ->where('active', true)
    ->sortBy('name')
    ->map(fn($u) => $u['email']);

// Colors
$color = Color::blue(500);        // "#3B82F6"
$darker = Color::darken($color, 0.2);

// Theme
$primary = Theme::primary();

// Files
File::write($path, $content);
$data = File::json($path);

// Images
Image::resize($src, 300, 200, $dest);

// Validation
validate(['email' => 'required|email'], $input);

// Dates
$now = Date::now();
$tomorrow = Date::tomorrow();

// Logging (integrated with DevTools)
Log::info('User logged in');
Log::error('Connection failed');
```

---

## Implementation Plan

VSL is implemented in `vexo/src/Support/` as the `Vexo\Support` namespace, plus global helpers in `helpers.php`:

- `collect()` — Collection
- `validate()` — Validator facade
- `env()` / `config()` / `cache()` — facades

The compiler prepends VSL imports to generated component code (Part I: Language), giving namespaces-without-ceremony.

---

## Compatibility

- VSL adds capabilities; it removes nothing.
- Facades delegate to existing subsystems (Native Bridge, Kernel, DevTools).
- Modules remain for optional features; VSL never replaces module extensibility.
- Governed by RFC-012's Three Rules: normal PHP first, runtime automates, differences hidden.
