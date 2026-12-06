# Kestrel Formatter

`vexo format` — like `dart format`, `prettier`, `rustfmt`. Every Kestrel project looks identical.

## Status
**Built.** Ships inside the SDK toolkit as `Kestrel\Formatter\VxFormatter`
([`../sdk/src/Formatter/VxFormatter.php`](../sdk/src/Formatter/VxFormatter.php)) and is wired
into the CLI as `vexo format`.

## Usage

```bash
vexo format              # format the current app (pages/ + components/)
vexo format pages/Login.vx   # format a single file
vexo format src/         # format a whole directory (recursive)
vexo format --check      # report files that need formatting, don't change them
```

## What it normalizes

| Concern | Rule |
| --- | --- |
| Line endings | CRLF / lone CR → LF |
| Trailing whitespace | removed on every line |
| Interpolations | `{{$count}}` / `{{  $x  }}` → `{{ $count }}` |
| Template | HTML re-indented from tag nesting (single-line elements handled) |
| Styles | `prop : value` → `prop: value`, missing `;` added, one declaration per line, consistent indentation |
| Sections | canonical `<?php … ?>` + `<template>` + `<style>` layout |
| Idempotence | `format(format(x)) === format(x)` |

The PHP logic section is normalized for whitespace only — semantics are never touched.

## Design

- **Conservative:** only whitespace and spacing change; user code and semantics are preserved.
- **Section-based:** the `.vx` file is split into PHP / template / style sections, each normalized
  independently, then reassembled.
- **Testable:** 27 tests in [`../test/kernel/formatter_test.php`](../test/kernel/formatter_test.php)
  cover spacing, line endings, HTML/CSS re-indent, idempotence, `formatFile` and `formatDirectory`.

## Roadmap

- `vexo format --fix` alias (default behavior already fixes; `--check` is CI-friendly)
- Editor integration (format-on-save via the Language Server / VS Code extension)
- Style guide enforcement driven by the Kestrel design system (`Design/DesignTokens`)
