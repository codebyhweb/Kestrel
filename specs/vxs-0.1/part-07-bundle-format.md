# VXS 1.0 — Part VII: Bundle Format (`.vxb`)

> Status: Normative

## 1. Purpose

`.vxb` is the **portable execution target** of Kestrel. It is what the Kernel executes. The runtime never knows where the bundle came from — compiler, AI, hand-authored — it only reads the bundle.

## 2. Layout

```
┌───────────────────────────────┐
│ Magic        "VXBB" (4 bytes) │
│ Version      1 byte           │
│ Payload      serialized       │
└───────────────────────────────┘
```

- Magic: ASCII `VXBB`.
- Version: single byte, currently `1`. A version newer than the Kernel's is rejected.
- Payload: a serialized associative array (PHP `serialize` in the reference implementation; any serialization is permitted as long as the schema below is honored).

## 3. Payload Schema

```
{
  metadata: {
    version: string,      // semver
    build: int,
    name: string,
    id: string,           // reverse-domain
    compiler: string      // producer identifier
  },
  routes: { "/" => "Home", "/user/{id}" => "Profile" },
  components: {
    "Home": {
      className: string,
      code: string,       // eval-able class definition
      path: string,
      source: "pages"|"components"
    }
  },
  modules: [ "camera", "http" ],
  assets:  { "images/logo.png" => <data> },
  permissions: [ "camera", "storage" ],
  dependencies: {          // property → element id map
    "Home": { "count" => ["el-1"] }
  },
  styles: { ".home" => "padding: 1rem;" }
}
```

## 4. Rules

- `metadata.version` is the app version; `metadata.build` is the build number.
- `routes` map normalized URIs to component names.
- `components[name].code` is executed to define the component class.
- `dependencies` enable the runtime to patch only affected nodes.
- Unknown keys are ignored (forward-compatible).
- A missing `metadata` or `routes` key is invalid.

## 5. Version Negotiation

The Kernel reads the version byte. If `bundleVersion > kernelVersion`, the Kernel refuses to load with a clear diagnostic — the bundle requires a newer Kernel.

## 6. Conformance

A conforming producer must emit the schema above. A conforming Kernel must execute any bundle honoring the schema, regardless of producer.
