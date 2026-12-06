# VXS 1.0 — Part VI: Module Protocol

> Status: Normative

## 1. Module Lifecycle

Every module — camera, sqlite, maps, AI — looks identical to the Kernel:

```
module.yaml
    │
    ▼
install()       — register adapters/permissions with the system
    │
    ▼
initialize()    — load config, acquire native resources
    │
    ▼
execute()       — serve public API calls (any number)
    │
    ▼
dispose()       — release resources
```

The Kernel never cares what the module does. It only cares that it follows the protocol.

## 2. Module Protocol

```
name() → string
version() → string
install() → void
initialize(config: array) → void
permissions() → array
execute(method: string, params: array) → mixed
dispose() → void
```

## 3. Permissions

Modules declare permissions declaratively. The compiler (via the Manifest, RFC-009) maps them to platform files:

- `camera` → `AndroidManifest.xml` `CAMERA`, `Info.plist` `NSCameraUsageDescription`
- `location` → Android `ACCESS_FINE_LOCATION`, iOS `NSLocationWhenInUseUsageDescription`
- `storage` → Android `READ_EXTERNAL_STORAGE`, iOS `NSPhotoLibraryUsageDescription`

## 4. Platform Adapters

Each module may ship implementations per platform:

```
Camera Module
    ├── Android: CameraController
    ├── iOS: AVCapturePhotoOutput
    └── Windows: MediaCapture
```

The Native Bridge (Part IX) resolves the current platform's implementation. Unavailable platforms degrade gracefully.

## 5. Runtime Loading

Modules load at runtime via the Kernel's `ModuleLoader` — no app restart during development. The Manifest (RFC-009 `modules:` section) controls which modules ship.

## 6. Conformance

A conforming module must:
- Implement the full lifecycle in order.
- Declare all required permissions.
- Provide platform implementations or fail `available()` honestly.
