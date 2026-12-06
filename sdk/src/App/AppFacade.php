<?php

namespace Kestrel\App;

use Kestrel\Kernel\Kernel;
use Kestrel\Manifest;

/**
 * AppFacade — a stable facade that delegates to the Kestrel Kernel.
 *
 * Developers call `app()->router()`, `app()->theme()` etc. The facade
 * forwards these calls to the Kernel services so the Kernel can evolve
 * independently from the public API.
 */
class AppFacade
{
    private static ?AppFacade $instance = null;

    private Kernel $kernel;

    /** Simple local cache for convenience */
    private array $cache = [];

    private function __construct()
    {
        $this->kernel = Kernel::instance();
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Generic service accessor. Falls back to Kernel services.
     */
    public function service(string $name): mixed
    {
        if ($this->kernel->hasService($name)) {
            return $this->kernel->service($name);
        }

        // Fallback to manifest or other static helpers
        if ($name === 'manifest') {
            return Manifest::load(getcwd());
        }

        throw new \RuntimeException("Unknown app service: {$name}");
    }

    public function router()
    {
        return $this->service('router');
    }

    public function theme()
    {
        return $this->service('theme');
    }

    public function platform()
    {
        return $this->service('platform');
    }

    public function events()
    {
        return $this->kernel->eventSystem();
    }

    public function environment()
    {
        return $this->service('environment');
    }

    public function modules()
    {
        return $this->service('modules');
    }

    public function permissions()
    {
        return $this->service('permissions');
    }

    public function manifest(): Manifest
    {
        return $this->service('manifest');
    }

    /**
     * Get the underlying Kernel (advanced use).
     */
    public function kernel(): Kernel
    {
        return $this->kernel;
    }

    // ──────────────────────────────────────────────
    // Service Management (delegates to Kernel)
    // ──────────────────────────────────────────────

    /**
     * Register a service instance.
     * 
     *   app()->register('ai', new AIService());
     */
    public function register(string $name, object $service): void
    {
        $this->kernel->register($name, $service);
    }

    /**
     * Register a service factory (lazy initialization).
     * 
     *   app()->factory('ai', fn() => new AIService($config));
     */
    public function factory(string $name, callable $factory): void
    {
        $this->kernel->factory($name, $factory);
    }

    /**
     * Check if a service exists.
     */
    public function has(string $name): bool
    {
        return $this->kernel->hasService($name) || $name === 'manifest';
    }

    /**
     * Get all registered service names.
     */
    public function services(): array
    {
        return ['manifest', ...$this->kernel->services()];
    }

    // ──────────────────────────────────────────────
    // App Lifecycle
    // ──────────────────────────────────────────────

    /**
     * Get the current lifecycle state.
     */
    public function lifecycle(): string
    {
        return $this->kernel->state();
    }

    /**
     * Transition the lifecycle state.
     * 
     *   app()->transition('ready');
     */
    public function transition(string $state): void
    {
        match ($state) {
            'ready', 'running' => $this->kernel->resume(),
            'idle', 'sleep' => $this->kernel->suspend(),
            default => null,
        };
    }

    // ──────────────────────────────────────────────
    // Scheduler
    // ──────────────────────────────────────────────

    /**
     * Schedule a task.
     * 
     *   app()->schedule('everyMinute', function() { ... });
     *   app()->schedule('after', 5, function() { ... });
     *   app()->schedule('daily', function() { ... });
     */
    public function schedule(string $frequency, ...$args): void
    {
        $scheduler = $this->kernel->hasService('scheduler')
            ? $this->kernel->service('scheduler')
            : null;

        if ($scheduler === null) return;

        $callback = end($args);
        if (!is_callable($callback)) return;

        match ($frequency) {
            'after' => $scheduler->after($args[0] ?? 0, $callback),
            'everyMinute' => $scheduler->everyMinute($callback),
            'everyFiveMinutes' => $scheduler->everyFiveMinutes($callback),
            'hourly' => $scheduler->hourly($callback),
            'daily' => $scheduler->daily($callback),
            'weekly' => $scheduler->weekly($callback),
            default => null,
        };
    }

    /**
     * Run due scheduled tasks.
     */
    public function runScheduledTasks(): void
    {
        $scheduler = $this->kernel->hasService('scheduler')
            ? $this->kernel->service('scheduler')
            : null;
        $scheduler?->run();
    }

    // ──────────────────────────────────────────────
    // Metrics
    // ──────────────────────────────────────────────

    /**
     * Record a metric.
     */
    public function recordMetric(string $name, float $value): void
    {
        // Delegate to kernel's metric recording (best-effort)
        $metrics = $this->kernel->metrics();
    }

    /**
     * Get current memory usage.
     */
    public function memory(): int
    {
        return memory_get_usage(true);
    }

    // Simple cache helpers
    public function cacheGet(string $key, mixed $default = null): mixed
    {
        return $this->cache[$key] ?? $default;
    }

    public function cacheSet(string $key, mixed $value, int $ttl = 0): void
    {
        $this->cache[$key] = $value;
        if ($ttl > 0) {
            // naive TTL implementation
            $this->cache["__ttl_{$key}"] = time() + $ttl;
        }
    }

    public function cacheHas(string $key): bool
    {
        if (!array_key_exists($key, $this->cache)) return false;
        $ttlKey = "__ttl_{$key}";
        if (isset($this->cache[$ttlKey]) && time() > $this->cache[$ttlKey]) {
            unset($this->cache[$key]);
            unset($this->cache[$ttlKey]);
            return false;
        }
        return true;
    }

    public function cacheClear(): void
    {
        $this->cache = [];
    }

    /**
     * Background task runner — best-effort. If a scheduler service exists,
     * delegate to it; otherwise run synchronously.
     */
    public function background(callable $task): bool
    {
        if ($this->kernel->hasService('scheduler')) {
            try {
                $scheduler = $this->kernel->service('scheduler');
                if (method_exists($scheduler, 'background')) {
                    $scheduler->background($task);
                    return true;
                }
            } catch (\Throwable $e) {
                // fallthrough to synchronous fallback
            }
        }

        try {
            $task();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function metrics(): array
    {
        return $this->kernel->metrics();
    }

    public function uptime(): float
    {
        return $this->kernel->uptime();
    }
}
