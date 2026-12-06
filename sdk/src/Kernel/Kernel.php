<?php

namespace Kestrel\Kernel;

use Kestrel\Manifest;
use Kestrel\App\Router;
use Kestrel\App\Theme;
use Kestrel\App\Environment;
use Kestrel\Runtime\EventBus;
use Kestrel\Native\Bridge\PlatformDetector;
use Kestrel\Hub\HubRegistry;
use Kestrel\Scheduler;
use Kestrel\Native\Modules\Permission;
use Kestrel\Protocol\KernelProtocol;
use Kestrel\Protocol\Protocol;

/**
 * Kestrel Kernel — the portable core of every Kestrel application.
 * 
 * The Kernel does ONE thing: execute a .vxb bundle.
 * It does NOT compile. It does NOT edit code. It only runs.
 * 
 * Architecture:
 * 
 *   Kernel
 *   ├── BundleLoader       — Reads .vxb, builds component tree
 *   ├── ComponentManager   — Creates, tracks, destroys components
 *   ├── Renderer           — Component tree → native widgets
 *   ├── LayoutEngine       — Flexbox → size/position
 *   ├── EventSystem        — User input → component handlers
 *   ├── StateManager       — Reactive state → minimal UI updates
 *   ├── Scheduler          — Timers, animations, background tasks
 *   ├── ModuleLoader       — Runtime module loading
 *   ├── NativeBridge       — Unified API → platform impl
 *   └── PlatformAdapter    — One adapter per OS
 * 
 * Only PlatformAdapters need native code. Everything else is PHP.
 * 
 * Conforms to: Kernel Protocol v1 (VXS Part IV).
 */
class Kernel implements KernelProtocol
{
    // ─── Sub-Systems ──────────────────────────
    private ?BundleLoader $bundleLoader = null;
    private ?ComponentManager $componentManager = null;
    private ?LayoutEngine $layoutEngine = null;
    private ?EventSystem $eventSystem = null;
    private ?ModuleLoader $moduleLoader = null;
    private ?Scheduler $scheduler = null;
    private ?PlatformAdapter $platformAdapter = null;

    // ─── Services (accessible via facade) ─────
    private array $services = [];
    private array $factories = [];

    // ─── Kernel State ─────────────────────────
    private string $state = 'created';  // created → booting → loaded → running → suspended → destroyed
    private float $startTime;
    private array $metrics = [
        'bootTime' => 0,
        'loadTime' => 0,
        'renderCount' => 0,
        'lastRenderTime' => 0,
    ];

    // ─── Singleton ────────────────────────────
    private static ?Kernel $instance = null;

    /**
     * Get the Kernel singleton.
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Reset the singleton (for testing).
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    private function __construct()
    {
        $this->startTime = microtime(true);
        $this->registerCoreServices();
    }

    /**
     * Register the built-in core services.
     */
    private function registerCoreServices(): void
    {
        $this->factory('router', fn() => new Router());
        $this->factory('theme', fn() => Theme::class);
        $this->factory('platform', fn() => PlatformDetector::class);
        $this->factory('events', fn() => new EventBus());
        $this->factory('environment', fn() => Environment::class);
        $this->factory('modules', fn() => HubRegistry::class);
        $this->factory('manifest', fn() => Manifest::load(getcwd()));
        $this->factory('scheduler', fn() => new Scheduler());
        $this->factory('permissions', fn() => new Permission());
    }

    // ──────────────────────────────────────────────
    // Kernel Lifecycle
    // ──────────────────────────────────────────────

    /**
     * Boot the Kernel — initialize sub-systems.
     * 
     * Called once at application startup.
     *   state: created → booting → loaded
     */
    public function boot(): void
    {
        $bootStart = microtime(true);
        $this->state = 'booting';

        // Initialize sub-systems
        $this->eventSystem = new EventSystem($this);
        $this->componentManager = new ComponentManager($this);
        $this->layoutEngine = new LayoutEngine();
        $this->scheduler = $this->service('scheduler');
        $this->moduleLoader = new ModuleLoader($this);

        // Find platform adapter
        $platform = PlatformDetector::current();
        $this->platformAdapter = PlatformAdapter::forPlatform($platform);

        $this->state = 'loaded';
        $this->metrics['bootTime'] = (microtime(true) - $bootStart) * 1000;
    }

    /**
     * Load a .vxb bundle into the Kernel.
     * 
     *   $kernel->load('/path/to/app.vxb');
     * 
     *   state: loaded → loading → running
     */
    public function load(string $bundlePath): void
    {
        if ($this->state === 'created') {
            $this->boot();
        }

        $loadStart = microtime(true);
        $this->state = 'loading';

        $this->bundleLoader = new BundleLoader($bundlePath);
        $this->bundleLoader->load();

        // Register routes from bundle
        $router = $this->service('router');
        $routes = $this->bundleLoader->routes();
        foreach ($routes as $uri => $component) {
            $router->add($uri, $component);
        }

        // Load component definitions into the ComponentManager
        $this->componentManager->loadDefinitions($this->bundleLoader->components());

        // Load module dependencies
        foreach ($this->bundleLoader->modules() as $module) {
            $this->moduleLoader->load($module);
        }

        $this->state = 'running';
        $this->metrics['loadTime'] = (microtime(true) - $loadStart) * 1000;
    }

    /**
     * Dispatch a request — render a route through the Kernel.
     * 
     *   $html = $kernel->dispatch('/profile');
     */
    public function dispatch(string $uri): string
    {
        if ($this->state !== 'running') {
            throw new \RuntimeException('Kernel must be loaded before dispatching');
        }

        $router = $this->service('router');
        $componentName = $router::match($uri);

        if ($componentName === null) {
            return $this->renderNotFound();
        }

        return $this->render($componentName);
    }

    /**
     * Render a component through the Kernel pipeline.
     */
    public function render(string $componentName): string
    {
        $renderStart = microtime(true);
        $this->metrics['renderCount']++;

        // 1. ComponentManager creates the instance
        $instance = $this->componentManager->create($componentName);

        // 2. Boot the component (lifecycle, state, watchers)
        $instance->_boot();

        // Register the component's events with the EventSystem
        $this->eventSystem?->registerComponent($componentName, $instance);

        // 3. Render through the platform adapter
        $output = $this->platformAdapter
            ? $this->platformAdapter->render($instance)
            : $instance->render();

        $this->metrics['lastRenderTime'] = (microtime(true) - $renderStart) * 1000;

        return $output;
    }

    /**
     * Suspend the Kernel (app goes to background).
     *   state: running → suspended
     */
    public function suspend(): void
    {
        $this->state = 'suspended';
        $this->eventSystem?->flush();
    }

    /**
     * Resume the Kernel (app returns to foreground).
     *   state: suspended → running
     */
    public function resume(): void
    {
        $this->state = 'running';
    }

    /**
     * Destroy the Kernel — clean up all resources.
     *   state: * → destroyed
     */
    public function destroy(): void
    {
        $this->componentManager?->destroyAll();
        $this->eventSystem?->flush();
        $this->scheduler?->clear();
        $this->services = [];
        $this->factories = [];
        $this->state = 'destroyed';
    }

    // ──────────────────────────────────────────────
    // Sub-System Access
    // ──────────────────────────────────────────────

    /**
     * Get the BundleLoader.
     */
    public function bundleLoader(): ?BundleLoader
    {
        return $this->bundleLoader;
    }

    /**
     * Get the ComponentManager.
     */
    public function componentManager(): ?ComponentManager
    {
        return $this->componentManager;
    }

    /**
     * Get the LayoutEngine.
     */
    public function layoutEngine(): ?LayoutEngine
    {
        return $this->layoutEngine;
    }

    /**
     * Get the EventSystem.
     */
    public function eventSystem(): ?EventSystem
    {
        return $this->eventSystem;
    }

    /**
     * Get the ModuleLoader.
     */
    public function moduleLoader(): ?ModuleLoader
    {
        return $this->moduleLoader;
    }

    /**
     * Get the PlatformAdapter.
     */
    public function platformAdapter(): ?PlatformAdapter
    {
        return $this->platformAdapter;
    }

    /**
     * Get the current Kernel state.
     */
    public function state(): string
    {
        return $this->state;
    }

    /**
     * Check if the Kernel is running.
     */
    public function isRunning(): bool
    {
        return $this->state === 'running';
    }

    // ──────────────────────────────────────────────
    // Service Management
    // ──────────────────────────────────────────────

    /**
     * Register a service instance.
     */
    public function register(string $name, object $service): void
    {
        $this->services[$name] = $service;
    }

    /**
     * Register a service factory (lazy initialization).
     */
    public function factory(string $name, callable $factory): void
    {
        $this->factories[$name] = $factory;
    }

    /**
     * Get a service by name.
     */
    public function service(string $name): mixed
    {
        if (isset($this->services[$name])) {
            return $this->services[$name];
        }

        if (isset($this->factories[$name])) {
            $this->services[$name] = ($this->factories[$name])();
            unset($this->factories[$name]);
            return $this->services[$name];
        }

        throw new \RuntimeException("Unknown Kernel service: '{$name}'.");
    }

    /**
     * Check if a service exists.
     */
    public function hasService(string $name): bool
    {
        return isset($this->services[$name]) || isset($this->factories[$name]);
    }

    /**
     * Get all registered service names.
     */
    public function services(): array
    {
        return array_merge(array_keys($this->services), array_keys($this->factories));
    }

    // ──────────────────────────────────────────────
    // Metrics
    // ──────────────────────────────────────────────

    /**
     * Get Kernel metrics.
     */
    public function metrics(): array
    {
        return array_merge($this->metrics, [
            'state' => $this->state,
            'uptime' => round(microtime(true) - $this->startTime, 2) . 's',
            'memory' => memory_get_usage(true),
            'peakMemory' => memory_get_peak_usage(true),
            'components' => $this->componentManager?->count() ?? 0,
            'services' => count($this->services),
        ]);
    }

    /**
     * Get uptime in seconds.
     */
    public function uptime(): float
    {
        return microtime(true) - $this->startTime;
    }

    // ── Internal ──────────────────────────────

    /**
     * Render a 404 response.
     */
    private function renderNotFound(): string
    {
        return '<h1>404 — Not Found</h1>';
    }
}
