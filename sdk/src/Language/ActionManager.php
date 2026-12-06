<?php

namespace Kestrel\Language;

/**
 * Action Manager — automatic async action lifecycle.
 * 
 * The developer writes:
 * 
 *   public function login()
 *   {
 *       sleep(3);
 *       navigate(Home);
 *   }
 * 
 * The runtime automatically:
 *   - Detects this action takes time
 *   - Sets the button's loading state
 *   - Ignores additional clicks during execution
 *   - Catches and surfaces errors
 *   - Resets the loading state when done
 * 
 * The developer never writes:
 *   $this->loading = true;
 *   try { ... } catch { ... } finally { $this->loading = false; }
 */
class ActionManager
{
    /** Currently executing actions: [actionName => true] */
    private static array $executing = [];

    /** Action configurations */
    private static array $config = [];

    /**
     * Configure an action.
     * 
     *   ActionManager::configure('login', [
     *       'loading' => true,
     *       'debounce' => true,
     *       'timeout' => 30000,
     *   ]);
     */
    public static function configure(string $action, array $config): void
    {
        self::$config[$action] = $config;
    }

    /**
     * Execute an action with automatic lifecycle management.
     * 
     * @param string $name       Action name (matches @click="name")
     * @param callable $fn       The action function
     * @param object $component  The component instance
     * @return mixed
     */
    public static function execute(string $name, callable $fn, object $component): mixed
    {
        // Prevent duplicate execution
        if (isset(self::$executing[$name])) {
            return null;
        }

        $config = self::$config[$name] ?? [];
        $loadingEnabled = $config['loading'] ?? true;
        $loadingVar = $config['loadingVar'] ?? "{$name}Loading";
        $timeout = $config['timeout'] ?? 30000;

        // Mark as executing
        self::$executing[$name] = true;

        // Set loading state
        if ($loadingEnabled && property_exists($component, $loadingVar)) {
            $component->$loadingVar = true;
        }

        try {
            // Execute with timeout tracking
            $start = microtime(true);
            $result = $fn();

            // Check for timeout
            $elapsed = (microtime(true) - $start) * 1000;
            if ($elapsed > $timeout) {
                throw new \RuntimeException("Action '{$name}' timed out after {$timeout}ms.");
            }

            return $result;
        } catch (\Throwable $e) {
            // Surface error through standard mechanism
            if (method_exists($component, 'onActionError')) {
                $component->onActionError($name, $e);
            }

            // Re-throw for template-level error handling
            throw $e;
        } finally {
            // Always reset loading state
            if ($loadingEnabled && property_exists($component, $loadingVar)) {
                $component->$loadingVar = false;
            }

            unset(self::$executing[$name]);
        }
    }

    /**
     * Check if an action is currently executing.
     */
    public static function isExecuting(string $name): bool
    {
        return isset(self::$executing[$name]);
    }

    /**
     * Get all executing actions.
     */
    public static function getExecuting(): array
    {
        return array_keys(self::$executing);
    }

    /**
     * Generate loading variable names for an action.
     * 
     * In templates:
     *   <button @click="login">
     *     <span @if="$loginLoading">Loading...</span>
     *     Login
     *   </button>
     */
    public static function loadingVar(string $action): string
    {
        return "{$action}Loading";
    }
}
