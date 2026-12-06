# VXS 1.0 — Part I: Language

> Status: Normative

## 1. The `.vx` Format

A Kestrel component is a single `.vx` file with three optional sections:

```
<?php
// ── Logic ─────────────────────────────
$count = 0;
$name = "Kestrel";

function increment() { $count++; }
?>

<template>
  <!-- ── Template ─────────────────── -->
  <h1>{{ $name }}</h1>
  <button @click="increment">+</button>
</template>

<style>
/* ── Style ─────────────────────────── */
h1 { color: var(--color-primary); }
</style>
```

Sections are separated by PHP tags, `<template>`, and `<style>`. Any section may be omitted.

## 2. Class-Free Logic

Components are written without `class`, `extends`, or `$this`:

- Bare variables (`$count`) are promoted to component state.
- Bare functions (`increment()`) become component methods.
- Bare variables referenced in methods resolve to component state (`$this->count`).
- A single `onMount()`/`watch()`/`computed` hook set maps to lifecycle callbacks.

### Hooks
| Hook | Called |
|------|--------|
| `onMount()` | After first render |
| `watch('prop', fn)` | On property change |
| `computed('prop', fn)` | Lazily computed property |

## 3. Template Directives

| Directive | Meaning |
|-----------|---------|
| `{{ $expr }}` | Text interpolation (escaped) |
| `{!! $expr !!}` | Raw HTML interpolation |
| `@click="method"` | Event binding |
| `@model="prop"` | Two-way binding |
| `@if="$cond"` | Conditional block |
| `@foreach="$items as $item"` | Loop |
| `:prop="expr"` | Dynamic attribute binding |
| `animation="fade"` | Motion binding |

## 4. Components

- Components are referenced by tag: `<Button text="Save" />`.
- Props are declared with defaults: `props(text: "Button", disabled: false)`.
- Children are captured by `<slot />`.
- Everything is a component: pages, UI atoms, the router, the app root.

## 5. Design Tokens

Tokens are used via CSS variables: `var(--space-md)`, `var(--radius-lg)`, `var(--color-primary)`. The compiler resolves unknown tags against the [Design System](RFC-008).

## 6. Built-in Variables

Available in every template: `$app`, `$route`, `$device`, `$theme`, `$platform`, `$errors`, `$locale`.

## 7. Conformance

A conforming parser must produce a `ComponentDocument` (Part II IR) from any valid `.vx` file and reject files that violate the section grammar with a diagnostic.
