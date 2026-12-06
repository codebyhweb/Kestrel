# Kestrel Test

`vexo test` — supports:
- Unit
- Widget/Component
- Integration
- End-to-end
- Performance
- Snapshot

## Code (current)
- [`tests/kernel/`](../test/kernel/) — the working PHP test suite:
  - `kernel_test.php` (47) — Kernel end-to-end
  - `vsl_test.php` (93) — Standard Library
  - `live_test.php` (36) — Live Server / Hot Swap
  - `compiler_test.php` (21) — .vx → class compiler
  - `formatter_test.php` (31) — `vexo format` (Kestrel\Formatter\VxFormatter)
  - `make_bundle.php` — build a test `.vxb`

## Status
PHP test harness works (no composer required, see `tests/kernel/bootstrap.php`). A `vexo test` CLI command + component-testing framework is planned.
