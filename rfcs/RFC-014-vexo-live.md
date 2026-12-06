# RFC-014: Kestrel Live — How Kestrel Apps Are Launched

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-31

---

## Summary

Define **how Kestrel apps are launched and developed** — the workflow that can outpace Flutter and Expo.

> Stop asking "How does Flutter run apps?" Ask **"If Kestrel was invented today, how should apps be launched?"**

The answer: a two-mode workflow with **Kestrel Live** (a tiny dev runtime on the device) and **Hot Swap** (component-level live patching). No APK/IPA during development. Just a `.vxb` bundle streamed to the device, patched component-by-component.

---

## The Problem With Existing Frameworks

| Tool | Command | Flow | Verdict |
|------|---------|------|---------|
| Flutter | `flutter run` | compile Dart → build APK → install → start | Slow |
| React Native | `run-android` | Metro → build → install → reload | Slow |
| Expo | `expo start` | Metro → connect → download JS → run | Fast, but still RN |

Kestrel's own architecture:

```
kestrel run
```

No build. No install. The device runs the **Kestrel Live** runtime and streams the app.

---

## Two Development Modes

### 1. Live Mode (default)

```
kestrel run
```

- The device runs **Kestrel Live** (a tiny runtime — Kernel + Renderer + Native APIs + Module Loader).
- The laptop runs a **Development Server** (Compiler + Hot Reload + DevTools + Live Server).
- The device connects, downloads `app.vxb`, runs immediately.
- **No APK. No IPA. No build.**

### 2. Native Mode

```
kestrel run --native
```

- Builds and installs the actual application package.
- Still supports hot reload where possible.
- For testing launch behavior, permissions, deep links, push notifications, production-like scenarios.

---

## The Development Server

```
Laptop
│
├── Compiler       — .vx → .vxb
├── Hot Reload     — file watcher
├── DevTools       — Inspector Protocol (port 2728)
└── Live Server    — serves bundle + patches (port 3000)
```

```
Phone ──192.168.1.20:3000──▶ downloads app.vxb ──▶ runs immediately
```

---

## QR Code

Exactly like Expo:

```
kestrel run
██████████████
Scan to Run
██████████████
```

The phone scans, connects, runs.

---

## Device Discovery

```
kestrel devices
✓ Pixel 10
✓ Redmi Note 14
✓ iPhone 17
✓ Chrome
✓ Windows
```

Target a platform or auto-detect:

```
kestrel run android
kestrel run ios
kestrel run windows
kestrel run web
kestrel run          # auto-detect available devices
```

Emulators:
```
kestrel emulator start     # Android Emulator
kestrel simulator start    # iOS Simulator
```

---

## Hot Swap — The Innovation

Better than Expo: instead of the phone downloading the whole bundle on every change, the compiler sends a **Component Patch**.

```
Home.vx changed
    ↓
Compiler recompiles only Home
    ↓
Patch { component: "Home", compiled: {...} }
    ↓
Kestrel Live runtime
    ↓
Replace only the Home component instance
```

No reload. Not even hot reload. **Hot Swap** — swapping one live component inside the running application.

Patch format:

```json
{
  "type": "hot-swap",
  "component": "Home",
  "revision": 42,
  "compiled": {
    "className": "Home_Compiled_x",
    "code": "...",
    "template": "...",
    "styles": "..."
  }
}
```

---

## Three Products

### 1. Kestrel Live
A completely separate app maintained by the Kestrel team (App Store / Google Play). Not part of your app.

```
Install once. Connect. Run.
```

### 2. Kestrel Studio
A desktop application: Device Manager, Emulator Manager, DevTools, Logs, Performance, Module Browser, Build Manager. Android Studio's useful parts without being an IDE.

### 3. Kestrel Connect
A tiny background service:
- Detect USB devices
- Discover devices over Wi-Fi
- Handle pairing
- Forward logs
- Manage hot swap patches

The CLI stays simple because `kestrel` talks to **Kestrel Connect**, and Kestrel Connect handles all device communication.

---

## Production

```
kestrel build android   →  .apk
kestrel build ios       →  .ipa
```

No Kestrel Live needed. The `.vxb` bundle is **embedded** into the final application together with the Kestrel Kernel.

---

## Architecture

```
                     Development                        Production
────────────────────────────────────────────────────────────────
Developer  ──kestrel run──▶  Dev Server ◀──connect──  Kestrel Live
                              │                        │
                              ▼                        ▼
                           Compiler                  .vxb bundle
                              │                    (embedded in)
                              ▼                        ▼
                          Hot Swap                  App (.apk/.ipa)
                              │
                              ▼
                    Kestrel Connect ──▶ devices
```

---

## Design Principles

1. **Dev-time speed over build-time completeness** — iterate without packaging.
2. **Hot Swap over Hot Reload** — swap components, never reload the app.
3. **Separate runtime from app** — Kestrel Live is a product, not a dependency.
4. **CLI stays thin** — delegate device work to Kestrel Connect.

---

## Compatibility

- Live Mode requires no change to application code.
- Native Mode remains for production-like testing.
- The `.vxb` format (VXS Part VII) is unchanged — Hot Swap uses the same compiled component payload.
- DevTools Inspector Protocol (VXS Part VIII) is reused for remote debugging over Wi-Fi.
