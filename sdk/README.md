# Kestrel SDK ⭐

**The heart of everything — the toolkit.** Installed once, added to PATH — `vexo` works everywhere. Contains the CLI, compiler, runtime, and build tools.

## Responsibilities
- CLI (`vexo run`, `vexo build`, `vexo new`, `vexo add`, `vexo devices`...)
- Compiler (`.vx` → `.vxb`)
- Parser / class-free language
- Runtime + Kernel (the engine apps embed)
- Build tools
- Package manager
- Device / emulator manager
- Module manager

## Layout
```
sdk/
├── bin/vexo.php       ← CLI entry (installed, on PATH)
├── src/               ← the whole runtime + toolchain source (Kestrel\ namespace)
│   ├── CLI/  Compiler/  Language/  Engine/
│   ├── Runtime/  Kernel/  App/
│   ├── DevTools/  Hub/  Native/  Support/  Protocol/  Design/
│   └── helpers.php  Manifest.php  Component.php  ...
├── composer.json      ← the `vexo/sdk` package
└── vexo.bat           ← Windows launcher
```

## Planned
- Embed PHP in the SDK (like Node ships npm) so no system PHP install is required.
- The `framework/` folder is the starter app built on this SDK.

## Code
- CLI entry: [`bin/vexo.php`](bin/vexo.php), [`vexo.bat`](vexo.bat)
- Toolkit source: [`src/`](src/)
- Package: [`composer.json`](composer.json)
