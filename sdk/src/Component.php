<?php

namespace Kestrel;
use Kestrel\Runtime\Runtime;
use Kestrel\Runtime\DomPatcher;
use Kestrel\Language\Validation;
use Kestrel\Language\ActionManager;
use Kestrel\Language\BuiltinVariables;
use Kestrel\Protocol\ComponentProtocol;

/**
 * Kestrel Component — the heart of everything.
 * 
 * "Everything is a Component."
 * 
 * A .vx file is a living component:
 *  - State
 *  - Template
 *  - Style
 *  - Lifecycle (boot → mount → ready → destroy)
 *  - Events (emit / listen)
 *  - Timers (every / after)
 *  - Watchers (watch)
 *  - Computed properties (computedProperties)
 *  - Validation (rules → errors → <error field="email" />)
 *  - Auto async actions (loading states, debounce, error handling)
 *  - Built-in variables ($app, $route, $device, $theme, $platform)
 * 
 * The developer never calls refresh() or render().
 * The runtime watches property changes and updates only what changed.
 */
abstract class Component implements ComponentProtocol
{
    /**
     * The Kestrel Runtime — watches, tracks, and updates.
     * Every component is a living object with a runtime.
     */
    private Runtime $_runtime;

    /**
     * Reactive property store.
     */
    private array $_reactiveStore = [];

    /**
     * Slot content — children passed into <slot />.
     */
    private string $_slotContent = '';

    /**
     * Declared props schema: ['propName' => default]
     */
    private array $_propsSchema = [];

    /**
     * The compiled render output (cached between renders).
     */
    private string $_cachedOutput = '';

    /**
     * Whether the component has been mounted.
     */
    private bool $_mounted = false;

    /**
     * Component ID for client-side hydration.
     */
    private string $_componentId = '';

    // ──────────────────────────────────────────────
    // Lifecycle Hooks — Component Protocol v1 (VXS Part III)
    // create → mount → ready → update → sleep → resume → destroy
    // ──────────────────────────────────────────────

    /**
     * Lifecycle: create()
     * Stage 1 — instance created, props applied, state initialized.
     * Called by the ComponentManager after construction.
     */
    public function create(array $props = [])
    {
        if ($props) {
            $this->_applyProps($props);
        }
    }

    /**
     * Lifecycle: boot()
     * Called once when the component is first created.
     * Properties are available but template is not yet rendered.
     */
    public function boot() {}

    /**
     * Lifecycle: mount()
     * Stage 2 — attached to the render tree, first layout/paint.
     */
    public function mount() {}

    /**
     * Lifecycle: ready()
     * Stage 3 — fully interactive; watchers and timers active.
     */
    public function ready() {}

    /**
     * Lifecycle: update()
     * Stage 4 — a reactive change was applied to the UI.
     * Alias of updated(); both are called by the runtime.
     */
    public function update()
    {
        $this->updated();
    }

    /**
     * Lifecycle: updated()
     * Called after every reactive property change triggers an update.
     */
    public function updated() {}

    /**
     * Lifecycle: sleep()
     * Stage 5 — app backgrounded; timers suspended.
     */
    public function sleep() {}

    /**
     * Lifecycle: resume()
     * Stage 6 — app foregrounded; timers restored.
     */
    public function resume() {}

    /**
     * Lifecycle: destroy()
     * Stage 7 — just before the component is removed.
     * Clean up timers, event listeners, and subscriptions here.
     */
    public function destroy() {}

    /**
     * Render the component's template.
     * Implemented by the compiled subclass.
     */
    abstract public function render(): string;

    // ──────────────────────────────────────────────
    // Props System — Principle #5
    // ──────────────────────────────────────────────

    /**
     * Declare component props with defaults.
     * 
     * Usage in .vx files:
     *   props(text: "Button", click: null);
     * 
     * @param array $props Associative array of propName => default
     */
    protected function props(array $props): void
    {
        $this->_propsSchema = $props;

        foreach ($props as $name => $default) {
            if (!array_key_exists($name, $this->_reactiveStore)) {
                $this->_reactiveStore[$name] = $default;
            }
        }
    }

    /**
     * Get the declared props schema.
     */
    public function _getPropsSchema(): array
    {
        return $this->_propsSchema;
    }

    /**
     * Apply props from parent component tag attributes.
     * Called by the compiler when <Button text="..." /> is used.
     */
    public function _applyProps(array $attrs): void
    {
        foreach ($attrs as $name => $value) {
            $this->_reactiveStore[$name] = $value;
        }
    }

    // ──────────────────────────────────────────────
    // Slot System — Principle #4
    // ──────────────────────────────────────────────

    /**
     * Set the slot content (children) for this component.
     */
    public function _setSlotContent(string $content): void
    {
        $this->_slotContent = $content;
    }

    /**
     * Render the slot content.
     * Used in templates as <slot />.
     */
    public function _slot(): string
    {
        return $this->_slotContent;
    }

    /**
     * Check if the slot has content.
     */
    public function _hasSlot(): bool
    {
        return trim($this->_slotContent) !== '';
    }

    // ──────────────────────────────────────────────
    // Reactivity System (Runtime Integration)
    // ──────────────────────────────────────────────

    /**
     * Magic getter — enables reactive property access.
     * Routes reads through the runtime for dependency tracking.
     */
    public function &__get(string $name): mixed
    {
        if (array_key_exists($name, $this->_reactiveStore)) {
            // Notify the runtime of this read (dependency tracking)
            if (isset($this->_runtime)) {
                $this->_runtime->propertyRead($name, $this->_reactiveStore[$name]);
            }
            return $this->_reactiveStore[$name];
        }
        return $this->$name;
    }

    /**
     * Magic setter — enables reactive property updates.
     * Routes writes through the runtime for change detection.
     * 
     *   $this->count++;
     *   → Runtime detects: Property "count" changed from 5 to 6
     *   → Looks up dependency graph: H1 element depends on count
     *   → Only the H1 is updated
     */
    public function __set(string $name, mixed $value): void
    {
        if (isset($this->_reactiveStore[$name]) || $this->isPublic($name)) {
            $oldValue = $this->_reactiveStore[$name] ?? null;

            $this->_reactiveStore[$name] = $value;
            $this->_markDirty();

            // Notify the runtime of this write (change detection)
            if (isset($this->_runtime)) {
                $this->_runtime->propertyWritten($name, $oldValue, $value);
            }

            // Sync to global state if this is a state-bound property
            \Kestrel\State::syncOut($this, $name, $value);
        }
    }

    /**
     * Check if a property name is a public (non-internal) property.
     */
    private function isPublic(string $name): bool
    {
        if (str_starts_with($name, '_')) return false;
        try {
            $ref = new \ReflectionProperty($this, $name);
            return $ref->isPublic();
        } catch (\ReflectionException) {
            return false;
        }
    }

    /**
     * Initialize reactive tracking for all public properties.
     */
    public function _initReactive(): void
    {
        $ref = new \ReflectionClass($this);
        foreach ($ref->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            if (!$prop->isStatic()) {
                $name = $prop->getName();
                if (str_starts_with($name, '_')) continue;
                if (!array_key_exists($name, $this->_reactiveStore)) {
                    $this->_reactiveStore[$name] = $prop->getValue($this);
                }
            }
        }
    }

    /**
     * Mark the component as dirty — schedules a re-render.
     */
    private function _markDirty(): void
    {
        $this->_cachedOutput = '';
        $this->updated();
    }

    // ──────────────────────────────────────────────
    // Rendering Helpers
    // ──────────────────────────────────────────────

    /**
     * Escape a value for safe HTML output.
     */
    protected function _e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Get the component's data attributes for client-side hydration.
     */
    public function _dataAttrs(): string
    {
        $this->_componentId = $this->_componentId ?: uniqid('vx_', true);
        return 'data-kestrel-id="' . $this->_componentId . '"';
    }

    /**
     * Get the component ID.
     */
    public function _getId(): string
    {
        if (!$this->_componentId) {
            $this->_componentId = uniqid('vx_', true);
        }
        return $this->_componentId;
    }

    // ──────────────────────────────────────────────
    // Event System
    // ──────────────────────────────────────────────

    private array $_listeners = [];

    public function on(string $event, callable $handler): void
    {
        $this->_listeners[$event][] = $handler;
    }

    /**
     * Trigger all handlers registered for an event.
     * 
     * (Named `trigger` rather than `dispatch` to avoid a PHP static/instance
     * conflict with Kestrel\App\Router::dispatch(), which is a static route
     * dispatcher that extends Component.)
     */
    public function trigger(string $event, mixed $data = null): void
    {
        if (!isset($this->_listeners[$event])) return;
        foreach ($this->_listeners[$event] as $handler) {
            $handler($data);
        }
    }

    // ──────────────────────────────────────────────
    // Kestrel Language Features
    // ──────────────────────────────────────────────

    /**
     * Validation instance for this component.
     */
    private ?Validation $_validation = null;

    /**
     * Define validation rules.
     * 
     *   public function rules(): array
     *   {
     *       return [
     *           'email' => 'required|email',
     *           'password' => 'required|min:8',
     *       ];
     *   }
     * 
     * The runtime validates automatically on form submit.
     * Errors appear via <error field="email" />.
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Custom validation error messages.
     * 
     *   public function messages(): array
     *   {
     *       return [
     *           'email.required' => 'We need your email address.',
     *       ];
     *   }
     */
    public function messages(): array
    {
        return [];
    }

    /**
     * Validate this component's data against its rules.
     * 
     *   if ($this->validate()) {
     *       // Data is valid
     *   }
     * 
     * Puts errors into $errors for template access.
     */
    public function validate(): bool
    {
        $rules = $this->rules();
        if (empty($rules)) return true;

        $data = [];
        foreach (array_keys($rules) as $field) {
            $data[$field] = $this->$field ?? null;
        }

        if ($this->_validation === null) {
            $this->_validation = new Validation();
        }

        $valid = $this->_validation
            ->withData($data)
            ->withMessages($this->messages())
            ->validate($rules);

        return $valid;
    }

    /**
     * Get validation errors.
     * Available in templates as {{ $errors }}.
     */
    public function _getErrors(): ?Validation
    {
        return $this->_validation;
    }

    /**
     * Handle an action with automatic lifecycle management.
     * 
     * The runtime automatically:
     *   - Sets {$action}Loading = true
     *   - Ignores duplicate clicks
     *   - Catches errors
     *   - Resets loading state when done
     * 
     * Usage in template:
     *   <button @click="login">
     *     <span @if="$loginLoading">Loading...</span>
     *     Login
     *   </button>
     */
    protected function action(string $name, callable $fn): mixed
    {
        return ActionManager::execute($name, $fn, $this);
    }

    /**
     * Error handler for async actions.
     * Override to customize error handling.
     */
    public function onActionError(string $action, \Throwable $e): void
    {
        // Default: log the error
        if (function_exists('log')) {
            log("Action '{$action}' failed: {$e->getMessage()}", 'error');
        }
    }

    /**
     * Get built-in variables for template access.
     */
    public function _getBuiltins(): array
    {
        $vars = BuiltinVariables::all();

        // Merge validation errors
        if ($this->_validation && $this->_validation->hasErrors()) {
            $vars['errors'] = $this->_validation;
        }

        return $vars;
    }

    // ──────────────────────────────────────────────
    // Runtime Convenience Methods
    // ──────────────────────────────────────────────

    /**
     * Define watchers for properties.
     */
    public function watch(): array
    {
        return [];
    }

    /**
     * Define computed properties.
     */
    public function computedProperties(): array
    {
        return [];
    }

    /**
     * Start a repeating timer.
     * 
     *   $this->every(1000, function() {
     *       $this->count++;
     *   });
     */
    protected function every(int $ms, callable $callback): string
    {
        return $this->_runtime->every($ms, $callback);
    }

    /**
     * Start a one-shot timer.
     * 
     *   $this->after(5000, function() {
     *       notification()->toast("Time's up!");
     *   });
     */
    protected function after(int $ms, callable $callback): string
    {
        return $this->_runtime->after($ms, $callback);
    }

    /**
     * Run a task in the background.
     * 
     *   $this->task(function() {
     *       $result = http()->get('https://api.example.com');
     *   });
     */
    protected function task(callable $callback): void
    {
        $this->_runtime->task($callback);
    }

    /**
     * Emit a component event.
     * 
     *   $this->emit("logout");
     *   $this->emit("user.login", $user);
     */
    protected function emit(string $event, mixed $data = null): void
    {
        $this->_runtime->emit($event, $data);
    }

    /**
     * Listen to a component event.
     * 
     *   $this->listen("logout", function() {
     *       $this->user = null;
     *   });
     */
    protected function listen(string $event, callable $handler): void
    {
        $this->_runtime->listen($event, $handler);
    }

    /**
     * Get the DOM patches for the current rendering pass.
     * Returns data that kestrel.js can apply to the live DOM.
     */
    public function _getPatches(): array
    {
        return $this->_runtime->processChanges();
    }

    // ──────────────────────────────────────────────
    // Boot
    // ──────────────────────────────────────────────

    /**
     * Boot the component before first render.
     * Initializes the runtime, registers properties,
     * and runs the boot → mount → ready lifecycle.
     */
    public function _boot(): void
    {
        if (!$this->_mounted) {
            // Initialize the runtime
            $this->_runtime = new Runtime($this);

            // Initialize reactive tracking
            $this->_initReactive();

            // Boot: component is created, properties available
            $this->_runtime->boot();
            $this->boot();

            // Mount: component is ready to render
            $this->mount();

            $this->_mounted = true;

            // Ready: component is fully interactive
            $this->ready();
            $this->_runtime->ready();
        }
    }

    /**
     * Check if this component's runtime is alive.
     */
    public function _isAlive(): bool
    {
        return isset($this->_runtime) && $this->_runtime->isAlive();
    }

    // ──────────────────────────────────────────────
    // Kernel Integration
    // ──────────────────────────────────────────────

    /**
     * Get the component's Runtime instance.
     * Returns null before the component is booted.
     */
    public function getRuntime(): ?Runtime
    {
        return $this->_runtime ?? null;
    }

    /**
     * Get the component's event handlers.
     * 
     * Returns: ['click' => 'handlerName', ...]
     * Compiled components may override this to expose their template events.
     */
    public function getEvents(): array
    {
        return [];
    }
}
