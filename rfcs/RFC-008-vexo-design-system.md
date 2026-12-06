# RFC-008: Kestrel Design System (VDS)

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the Kestrel Design System — adaptive components, design tokens, platform-aware theming, typography, motion, and accessibility. Every component automatically renders as the appropriate native widget on each platform.

---

## Motivation

Developers should never design separately for Android, iOS, Windows, or the web. The renderer adapts automatically. This is how Kestrel avoids becoming "HTML in a native shell" — the developer writes one interface, and the runtime respects each platform's design language.

---

## Philosophy

> **Write once. Feel native everywhere.**

---

## Design

### 1. Adaptive Components

Basic HTML tags are not HTML elements — they are **Kestrel semantic components**. The renderer decides what native control they become.

| Component | Android | iOS | Windows | Linux | Web |
|-----------|---------|-----|---------|-------|-----|
| `<button>` | MaterialButton | UIButton | Button (WinUI) | GtkButton | `<button>` |
| `<input>` | TextInputEditText | UITextField | TextBox | GtkEntry | `<input>` |
| `<dialog>` | MaterialAlertDialog | UIAlertController | ContentDialog | GtkDialog | `<dialog>` |
| `<select>` | Spinner | UIPickerView | ComboBox | GtkDropDown | `<select>` |
| `<switch>` | Switch | UISwitch | ToggleSwitch | GtkSwitch | `<input type="checkbox">` |
| `<nav>` | TopAppBar | UINavigationBar | NavigationView | GtkHeaderBar | `<nav>` |
| `<img>` | ImageView | UIImageView | Image | GtkImage | `<img>` |
| `<video>` | ExoPlayer | AVPlayer | MediaPlayerElement | GtkMediaFile | `<video>` |
| `<table>` | TableLayout | UITableView | Grid | GtkGrid | `<table>` |

### 2. Design Tokens

Instead of hardcoding pixel values, use design tokens:

```css
/* Instead of: */
padding: 16px;

/* Use: */
padding: var(--space-md);
border-radius: var(--radius-lg);
color: var(--color-primary);
font-size: var(--font-size-lg);
```

#### Token Categories

| Category | Tokens | Example |
|----------|--------|---------|
| Spacing | `--space-xs` through `--space-xxl` | `--space-md` = 16dp |
| Radius | `--radius-sm` through `--radius-full` | `--radius-lg` = 12dp |
| Color | `--color-primary`, `--color-surface`, `--color-text` | Theme-aware |
| Font | `--font-size-sm` through `--font-size-xxl` | `--font-size-lg` = 18sp |
| Shadow | `--shadow-sm` through `--shadow-xl` | Platform-mapped |
| Opacity | `--opacity-disabled`, `--opacity-hint` | `--opacity-disabled` = 0.38 |

### 3. Adaptive Theme

The runtime detects the platform and applies the appropriate design language:

| Platform | Theme | Typography |
|----------|-------|------------|
| Android | Material 3 | Roboto |
| iOS | Cupertino | San Francisco |
| macOS | Cupertino | San Francisco |
| Windows | Fluent Design | Segoe UI |
| Linux | GTK/Adwaita | System default |
| Web | System theme | System font |

```php
// Override platform theme
Theme::platform('android', 'cupertino'); // Force iOS style on Android

// Custom theme
Theme::register('brand', [
    'button' => ['border-radius' => 8, 'font-weight' => 600],
    'card' => ['border-radius' => 12, 'shadow' => 'md'],
]);
```

### 4. Adaptive Typography

```css
/* Automatically maps to platform font */
body { font-family: system-ui; }

/* Or use tokens */
h1 { font-size: var(--font-size-xxl); font-weight: 700; }
p { font-size: var(--font-size-md); line-height: 1.5; }
```

Platform mapping:
- Android → `font-family: Roboto`
- iOS → `font-family: -apple-system, 'San Francisco'`
- Windows → `font-family: 'Segoe UI'`
- macOS → `font-family: -apple-system, 'San Francisco'`
- Linux → `font-family: system-ui, 'Ubuntu', 'Noto Sans'`

### 5. Motion System

Animations adapt to platform conventions:

```html
<div animation="fade">
<div animation="slide-up">
<div animation="scale">
```

| Platform | Animation engine |
|----------|-----------------|
| Android | Material motion (shared axis, fade through) |
| iOS | UIKit spring animations |
| Windows | Fluent motion (subtle and smooth) |
| Web | CSS transitions and animations |

### 6. Accessibility

Every component supports accessibility by default:

```html
<Button accessibility-label="Save changes">
    Save
</Button>

<img src="photo.jpg" alt="Team photo">

<input @model="email"
       aria-label="Email address"
       accessibility-hint="Enter your email to log in">
```

The renderer translates these into:
- Android: `contentDescription`, `ViewImportantForAccessibility`
- iOS: `accessibilityLabel`, `accessibilityHint`
- Windows: `AutomationProperties.Name`
- Web: `aria-label`, `alt`

### 7. Adaptive Spacing

```css
.card {
    padding: var(--space-md);     /* 16dp on all platforms */
    gap: var(--space-sm);         /* 8dp */
    border-radius: var(--radius-lg); /* 12dp */
}
```

| Token | Value | Usage |
|-------|-------|-------|
| `--space-xs` | 4dp | Tiny gaps |
| `--space-sm` | 8dp | Small gaps |
| `--space-md` | 16dp | Standard padding |
| `--space-lg` | 24dp | Section spacing |
| `--space-xl` | 32dp | Large sections |
| `--space-xxl` | 48dp | Page margins |

### 8. Adaptive Shadows

```css
.card {
    box-shadow: var(--shadow-md);
}
```

| Token | Android | iOS | Web |
|-------|---------|-----|-----|
| `--shadow-sm` | `elevation=1` | `shadow opacity 0.1` | `0 1px 2px` |
| `--shadow-md` | `elevation=3` | `shadow opacity 0.15` | `0 4px 6px` |
| `--shadow-lg` | `elevation=6` | `shadow opacity 0.2` | `0 10px 15px` |
| `--shadow-xl` | `elevation=12` | `shadow opacity 0.25` | `0 20px 25px` |

---

## Example

```vx
<?php

$items = ['Home', 'Settings', 'Profile'];
$selected = 'Home';

function select($item) { $selected = $item; }

?>

<template>

<Navigation>
    <h1>My App</h1>
</Navigation>

<div class="container">

    <Card class="profile-card">
        <img src="avatar.jpg" alt="Profile photo" class="avatar" />
        <h2>{{ $selected }}</h2>
        <p>Welcome to the adaptive design system.</p>
    </Card>

    <div class="actions">
        <Button @click="select('Home')">Home</Button>
        <Button @click="select('Settings')">Settings</Button>
        <Button @click="select('Profile')" variant="secondary">Profile</Button>
    </div>

</div>

</template>

<style>

.container {
    padding: var(--space-md);
    max-width: 640px;
}

.card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--space-lg);
    box-shadow: var(--shadow-md);
    margin-bottom: var(--space-md);
}

.avatar {
    width: 64px;
    height: 64px;
    border-radius: var(--radius-full);
}

.actions {
    display: flex;
    gap: var(--space-sm);
}

</style>
```

---

## Compatibility

- Design tokens are CSS custom properties — they work in any CSS context
- Adaptive components use the existing TagMapper system
- Platform detection uses the existing PlatformDetector
- All existing .vx components automatically benefit from adaptive rendering
- Developers can override any platform-specific behavior

---

## Future

- **VDS Components** — Pre-built adaptive component library (Button, Card, Dialog, BottomSheet, etc.)
- **Theme Studio** — Visual theme editor in DevTools
- **Platform preview** — See how your component looks on each platform in DevTools
- **Design token export** — Export tokens to Figma, Sketch, or design tools
- **Custom themes** — Register complete brand design systems
