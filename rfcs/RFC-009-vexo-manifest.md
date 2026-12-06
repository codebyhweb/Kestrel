# RFC-009: Kestrel Manifest (`kestrel.yaml`)

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define `kestrel.yaml` as the **Application Manifest** — the single authoritative description of the entire Kestrel application. Every platform-specific configuration file is generated from this one manifest.

---

## Motivation

Every mature platform has one authoritative description:
- Android → `AndroidManifest.xml`
- Flutter → `pubspec.yaml`
- iOS → `Info.plist`
- Electron → `package.json`

Kestrel has `kestrel.yaml`. It is **not** just configuration. It is the **identity of the application**. The compiler generates everything platform-specific from it. Developers never edit Android manifests, Info.plist, or Windows package manifests directly.

---

## Philosophy

> **One project. One manifest. Every platform.**

---

## Design

### 1. Manifest Structure

```yaml
# Kestrel Application Manifest
# Every Kestrel project has exactly one.

app:
  name: My App
  id: com.hweb.myapp
  version: 1.0.0
  build: 1
  description: A Kestrel application

entry:
  main: main.vx
  routes: route.vx

platforms:
  - android
  - ios
  - windows
  - linux
  - macos
  - web

runtime:
  hot_reload: true
  cache: true
  inspector: true
  production: false

theme:
  primary: "#3B82F6"
  dark: false
  radius: md

modules:
  camera: true
  storage: true
  http: true
  location: false
  notifications: false

assets:
  - assets/images/
  - assets/fonts/
  - assets/icons/

permissions:
  camera: Camera access for photos
  location: Location for maps
  storage: File storage

environment:
  api: https://api.example.com
  mode: development

splash:
  image: assets/splash.png
  background: "#ffffff"

icons:
  adaptive: assets/icon.png

build:
  development:
    optimize: false
    minify: false
    debug: true
  production:
    optimize: true
    minify: true
    debug: false

links:
  - myapp://
  - https://myapp.com

locales:
  - en
  - fr
  - ar

ai:
  enabled: false
```

### 2. Manifest Sections

| Section | Purpose | Compiler generates |
|---------|---------|-------------------|
| `app` | Application identity | Package name, version codes |
| `entry` | Entry points | Route registration |
| `platforms` | Target platforms | Platform build configurations |
| `runtime` | Runtime behavior | DevTools toggle, cache settings |
| `theme` | Default theme | Theme CSS, design tokens |
| `modules` | Enabled modules | Module loading, dependency resolution |
| `assets` | Asset directories | Asset pipeline, bundling |
| `permissions` | Required permissions | AndroidManifest.xml, Info.plist |
| `environment` | Environment variables | `.env` generation |
| `splash` | Splash screen | Native splash screen configs |
| `icons` | App icons | All platform icon sizes |
| `build` | Build profiles | Platform-specific build settings |
| `links` | Deep links | Intent filters, universal links |
| `locales` | Supported languages | Localization stubs |
| `ai` | AI features | AI tooling integration |

### 3. Compiler Manifest Generation

From `kestrel.yaml`, the compiler generates:

**Android:**
- `AndroidManifest.xml` (permissions, deep links, app name)
- App icon in all required densities
- Splash screen theme

**iOS:**
- `Info.plist` (permissions, deep links, display name)
- App icon in all required sizes
- Launch screen storyboard

**Windows:**
- `Package.appxmanifest` (capabilities, deep links)
- App icon targets
- Splash screen

**Web:**
- `manifest.json` (PWA manifest)
- `browserconfig.xml`
- Favicon and app icons
- Service worker

### 4. Programmatic Access

```php
// From anywhere in the app
$manifest = app()->manifest();

$manifest->name();        // "My App"
$manifest->version();     // "1.0.0"
$manifest->id();          // "com.hweb.myapp"
$manifest->hasModule('camera');  // true
$manifest->permissions();        // ['camera', 'location']
$manifest->environment('api');   // "https://api.example.com"
```

---

## Compatibility

- Existing `kestrel.yaml` files can be migrated automatically
- All sections are optional — Kestrel works with zero config
- New sections can be added without breaking existing projects
- The manifest is validated at compile time
