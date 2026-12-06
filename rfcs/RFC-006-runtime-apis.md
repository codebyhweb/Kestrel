# RFC-006: Runtime APIs

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the central `app()` object and the service architecture — how all Kestrel services are accessed through a single runtime entry point.

---

## Motivation

Instead of dozens of unrelated globals and static classes, everything belongs to one central `app()` object. This provides a consistent, discoverable API surface and makes the runtime extensible through service registration.

---

## Design

### 1. The Central `app()` Object

```php
$app = app();

$app->router();        // Route matching and navigation
$app->storage();       // Persistent data storage
$app->network();       // HTTP client
$app->theme();         // Theme management (light/dark)
$app->events();        // Event bus (emit/listen)
$app->platform();      // Platform detection
$app->permissions();   // Permission requests
$app->cache();         // Runtime cache
$app->scheduler();     // Task scheduling
$app->modules();       // Module registry
$app->environment();   // Environment variables
$app->metrics();       // Performance metrics
```

### 2. Service Registration

```php
// Register a service
app()->register('ai', new AIService());

// Register a lazy factory
app()->factory('payments', fn() => new PaymentService($config));

// Use it
app()->ai()->generate($prompt);
app()->payments()->charge($amount);
```

### 3. Service Resolution

Services can be:
- Pre-registered instances
- Lazy factories
- Known built-in services (auto-resolved)

### 4. App Lifecycle

```
start → init → booting → loading → ready → running → idle → sleep → resume → destroy
```

### 5. Native APIs

All native APIs are services accessed through the runtime:

```php
// Both forms work:
Camera::capture();        // Static convenience
app()->camera()->capture();  // Through runtime
```

### 6. Future Services

The architecture naturally scales:
```php
app()->ai();          // AI/ML
app()->voice();       // Voice recognition
app()->ar();          // Augmented reality
app()->payments();    // Payment processing
```

---

## Compatibility

- Existing static API calls continue to work
- New service-based API is additive
- Custom services can be registered alongside built-in ones
