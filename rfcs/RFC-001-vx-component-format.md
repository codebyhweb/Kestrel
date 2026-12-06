# RFC-001: `.vx` Component Format

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the standard format for `.vx` single-file components, the foundational building block of all Kestrel applications.

---

## Motivation

Every framework needs a standard file format that developers instantly recognize. `.vx` files are to Kestrel what `.java` files are to Java or `.rs` files are to Rust — the primary unit of code organization.

---

## Design

### 1. File Extension

- Primary: `.vx`
- Components use `.vx` exclusively
- Framework files (entry point, routes) also use `.vx`

### 2. File Structure

Every `.vx` file has exactly three sections in order:

```
┌─────────────────────────┐
│    LOGIC  (PHP)         │
├─────────────────────────┤
│    TEMPLATE (HTML)      │
├─────────────────────────┤
│    STYLE  (CSS)         │
└─────────────────────────┘
```

### 3. Syntax Rules

1. Logic section: `<?php ... ?>` — Component class with properties and methods
2. Template section: `<template>...</template>` — Real HTML with bindings
3. Style section: `<style>...</style>` — Component-scoped CSS
4. Either template or style may be omitted
5. Sections appear in the specified order

### 4. Template Language

- Uses **real HTML** — not HTML-like or XML
- All special behavior via attributes: `@click`, `@model`, `@if`, `@foreach`
- Data binding: `{{ $var }}`, `:attr="$var"`
- Components as custom tags: `<Button />`, `<Card>...</Card>`

### 5. Example

```vx
<?php

class Counter extends Component
{
    public $count = 0;
    public function increment() { $this->count++; }
}

?>

<template>
<div>
    <h1>{{ $count }}</h1>
    <button @click="increment">+</button>
</div>
</template>

<style>
h1 { font-size: 2rem; }
</style>
```

---

## Compatibility

- `.vx` files are valid PHP (the `<?php` tag makes them parseable)
- Backward compatible: all existing `.vx` files follow this format
