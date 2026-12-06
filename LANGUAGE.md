# Kestrel Language Specification

> Every `.vx` file follows the same rules.
> **Write PHP, not framework code.**
> The compiler adapts your PHP into what the runtime needs.

---

## 1. File Structure

Every `.vx` file has exactly three sections in order:

```
┌─────────────────────────┐
│    LOGIC  (PHP)         │  ← Variables, functions, imports
├─────────────────────────┤
│    TEMPLATE (HTML)      │  ← UI structure with bindings
├─────────────────────────┤
│    STYLE  (CSS)         │  ← Component-scoped styles
└─────────────────────────┘
```

### 1.1 Example

```vx
<?php

$count = 0;

function increment()
{
    $count++;
}

?>

<template>

<div class="container">
    <h1>{{ $count }}</h1>
    <button @click="increment">+</button>
</div>

</template>

<style>

.container {
    padding: 2rem;
}

</style>
```

### 1.2 Rules

- Logic section is always `<?php ... ?>` at the top.
- Template section is always `<template>...</template>`.
- Style section is always `<style>...</style>`.
- Sections appear in this order. Always.
- Either template or style may be omitted.
- **No classes required.** Variables and functions are automatically wrapped into a Component class by the compiler.

---

## 2. Template Language

### 2.1 HTML is 100% Real HTML

Templates use **real HTML**. Not HTML-like. Not XML. Not a custom widget language.

```html
<div>
    <h1>Hello</h1>
    <button>Save</button>
</div>
```

All standard HTML elements are valid:
`div`, `span`, `p`, `h1`-`h6`, `a`, `button`, `input`, `textarea`, `select`, `option`, `img`, `ul`, `ol`, `li`, `table`, `tr`, `td`, `form`, `label`, `header`, `footer`, `nav`, `main`, `section`, `article`, `aside`, `figure`, `figcaption`, `details`, `summary`, `strong`, `em`, `b`, `i`, `u`, `br`, `hr`, `iframe`, `canvas`, `svg`, `video`, `audio`, etc.

### 2.2 Data Binding

Text interpolation:
```html
<h1>{{ $username }}</h1>
<p>{{ $count }} items</p>
<div>{{ strtoupper($name) }}</div>
```

Attribute binding (`:` prefix for dynamic values):
```html
<img :src="$avatar">
<div :class="$theme">
<button :disabled="$loading">
<a :href="$url">
```

Boolean attributes:
```html
<button :disabled="$loading">
<div :hidden="$isHidden">
```

### 2.3 Event Binding (`@` prefix)

All standard DOM events:
```html
<button @click="save">
<input @input="search">
<input @change="validate">
<form @submit="login">
<div @scroll="onScroll">
<input @focus="onFocus">
<input @blur="onBlur">
<input @keydown="handleKey">
<input @keyup="handleKeyUp">
<div @mouseenter="hover">
<div @mouseleave="leave">
```

### 2.4 Directives (Control Flow)

```html
<!-- Conditional rendering -->
<div @if="$loggedIn">
    Welcome back!
</div>

<div @if="$count > 10">
    High count!
</div>

<!-- Show/hide (keeps in DOM, toggles visibility) -->
<div @show="$loading">
    Loading...
</div>

<!-- Loops -->
<ul>
    <li @foreach="$users as $user">
        {{ $user->name }}
    </li>
</ul>

<ul>
    <li @foreach="$items as $key => $value">
        {{ $key }}: {{ $value }}
    </li>
</ul>

<!-- Two-way model binding -->
<input @model="email">
<textarea @model="description">
<select @model="country">
    <option value="us">United States</option>
</select>
```

### 2.5 Conditional Directives

```html
@if="$condition"
@elseif="$otherCondition"
@else
@endif

@foreach="$items as $item"
@endforeach

@for="$i = 0; $i < 10; $i++"
@endfor

@while="$condition"
@endwhile

@php
    // Inline PHP
@endphp
```

---

## 3. Components

### 3.1 Using Components as HTML Tags

Components are used as custom HTML tags (capitalized first letter):

```html
<Button />
<Card />
<Avatar />
<Navbar />
<Sidebar />
```

### 3.2 Component Props

```html
<Button text="Save" variant="primary" />
<Card title="Users" padding="lg" shadow />
<Avatar :src="$user->avatar" size="lg" />
```

Dynamic props with `:` prefix:
```html
<Button :text="$buttonLabel" :disabled="$isLoading" />
<Chart :data="$salesData" :options="$chartOptions" />
```

### 3.3 Slots

Basic slot:
```html
<Card>
    <p>This content goes into the slot.</p>
</Card>
```

Inside Card.vx:
```html
<div class="card-body">
    <slot />
</div>
```

Named slots:
```html
<Card>
    <header>
        <h2>Dashboard</h2>
    </header>
    <body>
        <p>Main content here.</p>
    </body>
</Card>
```

### 3.4 Imports

```php
use Button;
use Card;
use Chart;
```

The compiler resolves `use Button;` to `components/ui/Button.vx` automatically.

---

## 4. Logic (PHP)

### 4.1 No Classes Required

**Write PHP, not framework code.** Variables and functions at the top level are automatically wrapped into a Component class by the compiler.

```php
<?php

// Just PHP — no class, no extends, no public
$count = 0;
$name = 'Kestrel';
$users = [];

function increment()
{
    $count++;  // ← Reactive — UI updates automatically
}
?>
```

### 4.2 Reactive Variables

Every top-level variable is reactive. Changes automatically update the UI.

```php
$count = 0;

function increment()
{
    $count++;  // ← UI updates automatically
}
```

The compiler internally wraps these into class properties.

### 4.3 Functional Lifecycle Hooks

Instead of extending a class, use functional hooks:

```php
onMount(function() {
    // Component created, properties ready
});

onReady(function() {
    // Fully interactive
});

onDestroy(function() {
    // Cleanup timers, listeners
});
```

### 4.4 Validation

```php
function rules()
{
    return [
        'email' => 'required|email',
        'password' => 'required|min:8',
    ];
}

function messages()
{
    return [
        'email.required' => 'We need your email address.',
    ];
}
```

Available rules: `required`, `email`, `min:N`, `max:N`, `numeric`, `string`, `boolean`, `array`, `url`, `alpha`, `alpha_num`, `confirmed`, `in:a,b,c`, `not_in:a,b,c`, `date`, `regex:/pattern/`.

### 4.5 Watchers

```php
watch("email", function($new, $old) {
    // Runs when $email changes
});
```

### 4.6 Computed Properties

```php
computed("fullName", function() {
    return $first . ' ' . $last;
});
```

In templates: `{{ $fullName }}` — updates automatically when `$first` or `$last` change.

### 4.7 Automatic Async Actions

```php
function login()
{
    // The runtime automatically:
    // - Sets $loginLoading = true
    // - Ignores duplicate clicks
    // - Catches and surfaces errors
    // - Resets $loginLoading = false when done

    sleep(3);  // Simulate API call
    navigate(Home);
}
```

In template:
```html
<button @click="login">
    <span @if="$loginLoading">Loading...</span>
    Login
</button>
```

No manual loading flags. The runtime manages the action lifecycle.

### 4.8 Class-Based Syntax (Optional)

You can still use classes if you prefer:

```php
<?php

use Kestrel\Component;

class Home extends Component
{
    public $count = 0;
    public function increment() { $this->count++; }
}
?>
```

Both styles work. The class-free style is recommended for simplicity.

---

## 5. Built-in Variables

Available in every template automatically:

| Variable | Description |
|----------|-------------|
| `{{ $app }}` | App name, version, config |
| `{{ $route }}` | Current URI, name, params |
| `{{ $device }}` | Platform, isMobile, isDesktop, isWeb |
| `{{ $theme }}` | Current theme mode ('light'/'dark') |
| `{{ $platform }}` | Platform name ('web', 'android', 'ios', etc.) |
| `{{ $errors }}` | Validation errors object |
| `{{ $locale }}` | Current locale ('en', etc.) |

---

## 6. Native APIs

All native APIs share the same syntax — one API, every platform:

```php
Camera::capture();
Location::current();
Storage::put('key', $value);
Notification::toast('Hello!');
Http::get('/api/users');
Clipboard::copy('text');
Biometric::authenticate();
Bluetooth::scan();
Nfc::read();
Scanner::scan();
Share::text('Hello');
Permission::camera();
```

Or using helper functions:

```php
camera()->capture();
gps()->current();
storage()->put('key', $value);
notification()->toast('Hello!');
http()->get('/api/users');
```

---

## 7. State Management

### 7.1 Local State (Reactive Properties)

```php
public $count = 0;  // ← Reactive, local to this component
```

### 7.2 Global State

```php
// Set anywhere
$app = state('app');
$app->user = $user;

// Get anywhere
$app = state('app');
echo $app->user;
```

---

## 8. Events

```php
// Emit
$this->emit('logout');
$this->emit('user.login', $user);

// Listen
$this->listen('logout', function() {
    $this->user = null;
});
```

---

## 9. Timers

```php
// Repeat every N milliseconds
$this->every(1000, function() {
    $this->count++;
});

// Run once after N milliseconds
$this->after(5000, function() {
    notification()->toast("Time's up!");
});
```

---

## 10. Component Communication

```html
<!-- Parent passes props -->
<Button text="Save" variant="primary" />

<!-- Dynamic props -->
<Button :text="$label" :disabled="$isLoading" />

<!-- Events bubble up -->
<Button @click="parentMethod" />
```

---

## 11. Styling

### 11.1 Component-Scoped CSS

```html
<style>
.container { padding: 2rem; }
.button { background: var(--vx-primary); }
</style>
```

### 11.2 Theme Colors

```php
Theme::light(['primary' => '#2563EB']);
Theme::dark(['primary' => '#60A5FA']);
```

Available as CSS custom properties:
```css
background: var(--vx-primary);
color: var(--vx-text);
border-color: var(--vx-border);
```

And as utility classes:
```html
<div class="bg-primary text-white">...</div>
```

---

## 12. Complete Example

```vx
<?php

$email = '';
$password = '';
$remember = false;

function rules()
{
    return [
        'email' => 'required|email',
        'password' => 'required|min:8',
    ];
}

function login()
{
    if (!validate()) return;

    $response = Http::post('/api/login', [
        'email' => $email,
        'password' => $password,
    ]);

    if ($response->ok()) {
        $app = state('app');
        $app->user = $response->json();
        navigate(Dashboard::class);
    }
}

?>

<template>

<div class="login-page">

    <h1>Welcome Back</h1>

    <form @submit="login">

        <label>Email</label>
        <input type="email" @model="email" placeholder="you@example.com">
        <error field="email" />

        <label>Password</label>
        <input type="password" @model="password" placeholder="••••••••">
        <error field="password" />

        <label>
            <input type="checkbox" @model="remember">
            Remember me
        </label>

        <Button text="Sign In" variant="primary" :loading="$loginLoading" />

    </form>

    <p>Don't have an account? <a href="/register">Register</a></p>

</div>

</template>

<style>

.login-page {
    max-width: 400px;
    margin: 0 auto;
    padding: 2rem;
}

</style>
```

---

> **Write PHP, not framework code.**  
> The compiler adapts your PHP into what the runtime needs.  
> One syntax. Every platform. Zero boilerplate.
