<?php

namespace Kestrel;

use Kestrel\App\Router;
use Kestrel\App\Theme;
use Kestrel\App\Environment;
use Kestrel\Hub\HubRegistry;
use Kestrel\Native\Bridge\PlatformDetector;
use Kestrel\Runtime\EventBus;

/**
 * Kestrel AppRuntime — the central service container.
 * 
 * Everything comes from a single object:
 * 
 *   $app = app();
 *   $app->router();
 *   $app->storage();
 *   $app->theme();
 *   $app->events();
 *   $app->platform();
 *   $app->permissions();
 * 
 * No dozens of unrelated globals.
 * Everything belongs to the Application.
 * 
 * Future services:
 *   $app->ai();
 *   $app->voice();
 *   $app->ar();
 *   $app->payments();
 */
class AppRuntime
{
    /** The singleton instance */
    private static ?AppRuntime $instance = null;

    /** Registered services */
    private array $services = [];

    /** Service factories */
    private array $factories = [];

    /** App lifecycle state */
    private string $lifecycle = 'init';

    /** Startup timestamp */
    private float $startTime;

    /** Cache store */
    private array $cache = [];

    /** Metrics */
    private array $metrics = [
        'memory' => [],
        'fps' => [],
        'renderTime' => [],
    ];

    private function __construct()
    {
        $this->startTime = microtime(true);
        $this->registerCoreServices();
    }

    /**
     * Get the singleton AppRuntime instance.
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

    // ──────────────────────────────────────────────
    // Core Services
    // ──────────────────────────────────────────────

    /**
     * Register the built-in core services.
     */
    private function registerCoreServices(): void
    {
        // Lazily-initialized services
        $this->factory('router', fn() => new Router());
        $this->factory('theme', fn() => App\Theme::class);
        $this->factory('platform', fn() => PlatformDetector::class);
        $this->factory('events', fn() => new EventBus());
        $this->factory('environment', fn() => Environment::class);
        $this->factory('modules', fn() => HubRegistry::class);
        $this->factory('manifest', fn() => Manifest::load(getcwd()));
    }

    // ──────────────────────────────────────────────
    // Service Management
    // ──────────────────────────────────────────────

    /**
     * Register a service instance.
     * 
     *   $app->register('ai', new AIService());
     */
    public function register(string $name, object $service): void
    {
        $this->services[$name] = $service;
    }

    /**
     * Register a service factory (lazy initialization).
     * 
     *   $app->factory('ai', fn() => new AIService($config));
     */
    public function factory(string $name, callable $factory): void
    {
        $this->factories[$name] = $factory;
    }

    /**
     * Get a service by name.
     * 
     *   $app->router()
     *   $app->storage()
     *   $app->{'ai'}()
     */
    public function __call(string $name, array $args): mixed
    {
        // Check already instantiated services
        if (isset($this->services[$name])) {
            return $this->services[$name];
        }

        // Check factories
        if (isset($this->factories[$name])) {
            $this->services[$name] = ($this->factories[$name])();
            unset($this->factories[$name]);
            return $this->services[$name];
        }

        // Check known service mappings
        $known = $this->knownServices();
        if (isset($known[$name])) {
            $class = $known[$name];
            $this->services[$name] = new $class();
            return $this->services[$name];
        }

        throw new \RuntimeException("Unknown service: '{$name}'. Register it with app()->register('{$name}', ...).");
    }

    /**
     * Check if a service exists.
     */
    public function has(string $name): bool
    {
        return isset($this->services[$name]) || isset($this->factories[$name]) || isset($this->knownServices()[$name]);
    }

    /**
     * Get all registered service names.
     */
    public function services(): array
    {
        return array_merge(
            array_keys($this->services),
            array_keys($this->factories),
            array_keys($this->knownServices())
        );
    }

    // ──────────────────────────────────────────────
    // Known Services
    // ──────────────────────────────────────────────

    /**
     * Known built-in services that can be lazy-loaded.
     * Extend this array when adding new services.
     */
    private function knownServices(): array
    {
        return [
            'router' => \Kestrel\App\Router::class,
            'theme' => \Kestrel\App\Theme::class,
            'platform' => \Kestrel\Native\Bridge\PlatformDetector::class,
            'events' => \Kestrel\Runtime\EventBus::class,
            'environment' => \Kestrel\App\Environment::class,
            'modules' => \Kestrel\Hub\HubRegistry::class,
            'cache' => \Kestrel\AppRuntime::class, // self-reference for cache methods
            'scheduler' => \Kestrel\Scheduler::class,
            'permissions' => \Kestrel\Native\Modules\Permission::class,
        ];
    }

    // ──────────────────────────────────────────────
    // App Lifecycle
    // ──────────────────────────────────────────────

    /**
     * Get the current lifecycle state.
     */
    public function lifecycle(): string
    {
        return $this->lifecycle;
    }

    /**
     * Transition the lifecycle state.
     */
    public function transition(string $state): void
    {
        $valid = ['init', 'booting', 'loading', 'ready', 'running', 'idle', 'sleep', 'resume', 'destroy'];
        if (in_array($state, $valid, true)) {
            $this->lifecycle = $state;
        }
    }

    // ──────────────────────────────────────────────
    // Runtime Cache
    // ──────────────────────────────────────────────

    /**
     * Get a cached value.
     */
    public function cacheGet(string $key, mixed $default = null): mixed
    {
        return $this->cache[$key] ?? $default;
    }

    /**
     * Set a cached value.
     */
    public function cacheSet(string $key, mixed $value, int $ttl = 0): void
    {
        $this->cache[$key] = [
            'value' => $value,
            'expires' => $ttl > 0 ? time() + $ttl : null,
        ];
    }

    /**
     * Check if a cache key exists and is valid.
     */
    public function cacheHas(string $key): bool
    {
        if (!isset($this->cache[$key])) return false;
        $entry = $this->cache[$key];
        return $entry['expires'] === null || $entry['expires'] > time();
    }

    /**
     * Clear the cache.
     */
    public function cacheClear(): void
    {
        $this->cache = [];
    }

    // ──────────────────────────────────────────────
    // Runtime Metrics
    // ──────────────────────────────────────────────

    /**
     * Record a metric.
     */
    public function recordMetric(string $name, float $value): void
    {
        $this->metrics[$name][] = ['value' => $value, 'time' => microtime(true)];

        // Keep last 100 entries
        if (count($this->metrics[$name]) > 100) {
            array_shift($this->metrics[$name]);
        }
    }

    /**
     * Get current metrics.
     */
    public function metrics(): array
    {
        return [
            'uptime' => round(microtime(true) - $this->startTime, 2) . 's',
            'memory' => memory_get_usage(true),
            'peakMemory' => memory_get_peak_usage(true),
            'lifecycle' => $this->lifecycle,
            'services' => count($this->services),
        ];
    }

    /**
     * Get current memory usage.
     */
    public function memory(): int
    {
        return memory_get_usage(true);
    }

    /**
     * Get uptime in seconds.
     */
    public function uptime(): float
    {
        return microtime(true) - $this->startTime;
    }

    // ──────────────────────────────────────────────
    // Background Tasks
    // ──────────────────────────────────────────────

    /**
     * Run a background task.
     * 
     *   app()->background(function() {
     *       // Long-running task
     *   });
     */
    public function background(callable $task): void
    {
        // In web context, defer to shutdown
        // In CLI, fork or use event loop
        register_shutdown_function($task);
    }

    /**
     * Schedule a task.
     * 
     *   app()->schedule('everyMinute', function() { ... });
     *   app()->schedule('after', 5, function() { ... });
     *   app()->schedule('daily', function() { ... });
     */
    public function schedule(string $frequency, ...$args): void
    {
        $callback = end($args);
        if (!is_callable($callback)) return;

        // In a full implementation, this integrates with
        // the platform's scheduling capabilities
        match ($frequency) {
            'after' => $this->timer('after', $args[0] ?? 0, $callback),
            'everyMinute' => $this->timer('every', 60000, $callback),
            'daily' => $this->timer('every', 86400000, $callback),
            default => null,
        };
    }

    /**
     * Simple timer helper.
     */
    private function timer(string $type, int $ms, callable $callback): void
    {
        if (php_sapi_name() === 'cli') {
            if ($type === 'after') {
                usleep($ms * 1000);
                $callback();
            }
        }
    }
}
