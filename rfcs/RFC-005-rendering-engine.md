# RFC-005: Rendering Engine

**Status:** Draft  
**Author:** Kestrel Team  
**Date:** 2026-07-30

---

## Summary

Define the Kestrel Rendering Engine — the system that converts the Kestrel IR (Intermediate Representation) into native UI on every platform.

---

## Motivation

The rendering engine is what distinguishes Kestrel from Flutter. Flutter paints its own widgets. Kestrel uses the operating system's native widgets. This means Kestrel apps automatically feel native on every platform.

---

## Design

### 1. Pipeline

```
.vx → Compiler → .vxb → Platform Renderer → Native UI
```

### 2. Platform Renderers

| Renderer | Output | Widget Mapping |
|----------|--------|---------------|
| WebRenderer | HTML/CSS | Standard HTML elements |
| AndroidRenderer | Android XML | MaterialButton, EditText, ImageView, LinearLayout |
| IosRenderer | SwiftUI | Button, TextField, Image, VStack |
| WindowsRenderer | WinUI XAML | Button, TextBox, Image, StackPanel |
| LinuxRenderer | GTK 4 XML | GtkButton, GtkEntry, GtkImage, GtkBox |

### 3. Key: Kestrel uses the OS button

```
Flutter: paints its own button → looks Flutter-y everywhere
Kestrel:   uses the OS native button → feels native on every platform
```

### 4. HTML → Native Widget Mapping

```html
<button> → MaterialButton (Android), UIButton (iOS), Button (WinUI), GtkButton (Linux)
<input>  → EditText (Android), UITextField (iOS), TextBox (WinUI), GtkEntry (Linux)
<img>    → ImageView (Android), UIImageView (iOS), Image (WinUI), GtkImage (Linux)
```

### 5. Layout: Flexbox

No new layout system. Every web developer already knows:
```css
display: flex; flex-direction: column;
justify-content: center; align-items: center;
```

### 6. Style Translation

CSS is parsed, merged by selector, and translated to platform-native styles.

---

## Compatibility

- All renderers consume the same `.vxb` format
- Adding a new platform renderer doesn't require compiler changes
- Web renderer is the default for development
