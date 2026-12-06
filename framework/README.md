# Kestrel Framework ⭐

**The starter application — a working Kestrel app built on the SDK.**

This is what a Kestrel app looks like. It is the runnable project developers clone
or generate via `vexo new`. The runtime + toolchain it embeds live in the
[`sdk/`](../sdk/) folder.

## The app

```
framework/
├── main.vx            ← Entry point
├── route.vx           ← Declarative routes
├── vexo.yaml          ← Application Manifest (RFC-009)
├── module.yaml        ← Module manifest
├── composer.json
├── pages/             ← Route-dispatched page components
├── components/        ← Reusable UI components
├── services/          ← Business logic
├── assets/            ← Static assets
└── web/               ← Web-specific files
```

## Run it
```bash
cd framework
php ../sdk/bin/vexo.php run
```

## Code
- App manifest: [`vexo.yaml`](vexo.yaml)
- Entry: [`main.vx`](main.vx)
- Toolkit (what this app embeds): [`../sdk/`](../sdk/)
