# VXS 1.0 — Part VIII: Inspector Protocol

> Status: Normative

## 1. Purpose

The Inspector Protocol is how DevTools talk to a running Kestrel app. It is transport-agnostic (HTTP/SSE in the reference implementation; any transport is permitted).

## 2. Domains

Inspectors are organized into named domains:

| Domain | Purpose |
|--------|---------|
| `component` | Component tree, instances, properties |
| `state` | Global state, history, time travel |
| `navigation` | Routes, current route, stack |
| `api` | Network capture, throttling |
| `performance` | Metrics, render timing |
| `logger` | Structured logs |
| `theme` | Theme tokens, light/dark switch |
| `device` | Device simulation |
| `storage` | Session data inspection |

## 3. Command Protocol

A command is a JSON object:

```
{ "id": 1, "domain": "state", "action": "get", "params": { "key": "count" } }
```

Response:

```
{ "id": 1, "ok": true, "result": { ... } }
```

Errors:

```
{ "id": 1, "ok": false, "error": { "message": "...", "code": "..." } }
```

## 4. Event Protocol

The server pushes events to subscribed clients (SSE in the reference implementation):

```
event: component.mounted
data: { "name": "Home", "id": "..." }

event: state.changed
data: { "property": "count", "old": 0, "new": 1 }
```

## 5. Time Travel

The `state` domain keeps snapshots. `restore(index)` reverts to a prior snapshot and emits `state.restored`.

## 6. Conformance

A conforming inspector must:
- Implement `name()`, `actions()`, `handle(command)`.
- Reply with the exact command envelope above.
- Emit events with a stable domain-qualified name.
