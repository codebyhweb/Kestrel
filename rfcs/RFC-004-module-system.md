# RFC-004: Module System

**Status:** Draft  
**Author:** Vexo Team  
**Date:** 2026-07-30

---

## Summary

Define the Vexo Module System (Vexo Hub) — how modules are structured, discovered, installed, and published.

---

## Motivation

Vexo modules are not packages or plugins. They are **modules** — building blocks of an application with a standard structure, consistent PHP API, and native implementations for every supported platform. Every Vexo project is also a module.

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
author: Vexo Team
level: core
description: Capture photos and record videos.
requires:
  vexo: ^1.0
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
| Core | Vexo Team | ✓ Official |
| Partner | Companies + Vexo | ✓ Verified |
| Community | Anyone | ○ Community |

### 4. Vexo Hub CLI

```bash
vexo add camera       # Install from Vexo Hub
vexo remove maps      # Remove a module
vexo search chart     # Search Vexo Hub
vexo info firebase    # Module details
vexo publish          # Publish to Vexo Hub
vexo graph            # Show dependency graph
```

### 5. Every Project is a Module

Your app follows the same format as a published module. You can run it, import it, or publish it.

---

## Compatibility

- Modules use Composer under the hood
- module.yaml is validated by the compiler
- All modules have versioned APIs
