# VXS 1.0 — Part IX: Native Bridge

> Status: Normative

## 1. Purpose

The Native Bridge is the single gateway from Kestrel code to platform capabilities. It converts unified API calls into platform-specific implementations.

```
camera()->capture()
    │
    ▼
NativeBridge.call("camera", "capture", [])
    │
    ├── Android: CameraController.takePicture()
    ├── iOS: AVCapturePhotoOutput.capture()
    └── Windows: MediaCapture.CapturePhotoAsync()
```

## 2. Gateway

```
call(module: string, method: string, params: array) → mixed
```

The developer never calls platform code directly. They call unified PHP helpers:

- `camera()`, `gps()`, `storage()`, `notification()`, `http()`, `clipboard()`
- `state('name')`, `manifest()`, `app()`

## 3. Module Contract

Each capability is a module implementing the Module Protocol (Part VI):

```
install() → void
initialize(config) → void
execute(method, params) → mixed
dispose() → void
```

Modules declare platform implementations:

```
implementations() → { android: "App\\Native\\AndroidCamera", ios: "...", windows: "..." }
```

## 4. Platform Detection

Resolution order:

1. `VEXO_PLATFORM` environment variable (testing/override)
2. User-Agent (web context)
3. `PHP_OS_FAMILY` (native context)

## 5. Permissions

Modules declare permissions (Part VI); the compiler emits platform permission files from the Manifest (RFC-009). The `Permission` module provides runtime checks:

```
app()->permissions()->camera()  → bool
app()->permissions()->request('camera')  → bool
```

## 6. Conformance

A conforming bridge must:
- Route every call through `call(module, method, params)`.
- Resolve the current platform's implementation.
- Never leak platform objects into Kestrel code.
- Degrade gracefully when a capability is unavailable.
