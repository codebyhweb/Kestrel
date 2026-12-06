# VXS 1.0 — Part II: Compiler

> Status: Normative

## 1. Compiler Protocol

Every conforming compiler implements:

```
compile(source: string) → CompiledComponent
bundle(components: list) → BundlePayload
```

The compiler transforms `.vx` → Kestrel IR → `.vxb`. It never renders. It never executes application code.

## 2. Pipeline

The compiler runs a fixed pipeline of stages:

```
Read → Parse → Analyze → Transform → Compile → Optimize → Bundle
```

Each stage is a `PipelineStage` with `name()`, `run(PipelineContext)`. Stages are composable and replaceable behind the `CompilerProtocol`.

## 3. Kestrel IR

The intermediate representation is a tree of nodes:

```
ComponentDocument
├── ElementNode     (tag, attributes, events, model, conditional, loop, bindings)
├── TextNode        (text, interpolations)
├── ComponentNode   (props, propBindings, slot)
├── SlotNode
└── StyleSheet
```

IR is the **contract between compiler and renderer**. Any renderer consuming IR nodes conforms, regardless of which compiler produced them.

## 4. Class-Free Compilation

The `ProceduralParser` rewrites class-free logic into a `Component` subclass:

- Bare variables → reactive properties.
- Bare functions → methods.
- `$this->` rewriting is applied with safe token-aware rules (no double-prefix).

## 5. Diagnostics

- Every diagnostic has: `level`, `message`, `line`, `suggestion`.
- Unknown identifiers produce spelling suggestions (Levenshtein).
- Compilation errors are recoverable; the pipeline reports and continues where safe.

## 6. Output

`CompiledComponent` carries: `className`, `namespace`, `code`, `template`, `styles`, `imports`, `sourcePath`. The bundle payload is defined in Part VII.

## 7. Conformance

A conforming compiler must:
- Produce IR that any conforming renderer can consume.
- Emit diagnostics for all invalid input.
- Never call into runtime or renderer APIs.
