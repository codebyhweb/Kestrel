# RFC-004: Module System

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the Kestrel Module System (Kestrel Hub) — how modules are structured, discovered, installed, and published.

---

## Motivation

Kestrel modules are not packages or plugins. They are **modules** — building blocks of an application with a standard structure, consistent PHP API, and native implementations for every supported platform. Every Kestrel project is also a module.

---

## Design

### 1. Module Structure

```
camera/
├── module.yaml         ← Module manifest
├── src/                ← PHP source
├── android/            ← Android native code
├── ios/                ← iOS native code
├── windows/            ← Windows native code
├── linux/              ← Linux native code
├── macos/              ← macOS native code
├── web/                ← Web implementation
└── README.md
```

### 2. module.yaml

```yaml
name: camera
version: 1.0.0
author: Kestrel Team
level: core
description: Capture photos and record videos.
requires:
  kestrel: ^1.0
permissions:
  - android: android.permission.CAMERA
  - ios: NSCameraUsageDescription
platforms:
  - android
  - ios
  - web
```

### 3. Module Levels

| Level | Maintained by | Badge |
|-------|--------------|-------|
| Core | Kestrel Team | ✓ Official |
| Partner | Companies + Kestrel | ✓ Verified |
| Community | Anyone | ○ Community |

### 4. Kestrel Hub CLI

```bash
kestrel add camera       # Install from Kestrel Hub
kestrel remove maps      # Remove a module
kestrel search chart     # Search Kestrel Hub
kestrel info firebase    # Module details
kestrel publish          # Publish to Kestrel Hub
kestrel graph            # Show dependency graph
```

### 5. Every Project is a Module

Your app follows the same format as a published module. You can run it, import it, or publish it.

---

## Compatibility

- Modules use Composer under the hood
- module.yaml is validated by the compiler
- All modules have versioned APIs
