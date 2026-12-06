<?php

namespace Kestrel\DevTools;

/**
 * Kestrel Inspector Protocol — the standard interface for all DevTools.
 * 
 * Instead of DevTools being tightly coupled to the runtime,
 * the runtime exposes a standard inspection interface.
 * 
 * Every part of Kestrel communicates through it:
 *   - Components
 *   - State
 *   - Navigation
 *   - Storage
 *   - Network
 *   - Modules
 *   - Performance
 * 
 * This means DevTools can be built as:
 *   - CLI panel (built-in)
 *   - VS Code extension
 *   - Web app
 *   - AI assistant
 *   - Remote debugger
 * 
 * Without changing the runtime.
 */
class InspectorProtocol
{
    const VERSION = '1.0.0';

    /** Registered inspectors */
    private static array $inspectors = [];

    /** Command handlers */
    private static array $handlers = [];

    /** Event listeners */
    private static array $listeners = [];

    /**
     * Register an inspector domain.
     * 
     *   InspectorProtocol::register('components', new ComponentInspector());
     *   InspectorProtocol::register('state', new StateInspector());
     */
    public static function register(string $domain, InspectorInterface $inspector): void
    {
        self::$inspectors[$domain] = $inspector;
    }

    /**
     * Handle a DevTools command.
     * 
     * Commands follow the format: domain.action
     *   components.tree       → Get component tree
     *   state.get             → Get component state
     *   navigation.stack     → Get navigation stack
     *   performance.metrics  → Get performance metrics
     * 
     * @param string $command  Command in "domain.action" format
     * @param array  $params   Command parameters
     * @return array           Response data
     */
    public static function handle(string $command, array $params = []): array
    {
        $parts = explode('.', $command, 2);
        $domain = $parts[0] ?? '';
        $action = $parts[1] ?? 'info';

        if (!isset(self::$inspectors[$domain])) {
            return ['error' => "Unknown domain: {$domain}", 'available' => array_keys(self::$inspectors)];
        }

        try {
            $result = self::$inspectors[$domain]->handle($action, $params);
            return ['domain' => $domain, 'action' => $action, 'data' => $result];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get the list of all registered domains.
     */
    public static function domains(): array
    {
        $info = [];
        foreach (self::$inspectors as $domain => $inspector) {
            $info[$domain] = [
                'name' => $inspector->name(),
                'actions' => $inspector->actions(),
            ];
        }
        return $info;
    }

    /**
     * Emit an event to all listeners.
     * 
     *   InspectorProtocol::emit('state.changed', ['component' => 'Home', 'property' => 'count', 'value' => 5]);
     */
    public static function emit(string $event, array $data = []): void
    {
        if (!isset(self::$listeners[$event])) return;

        foreach (self::$listeners[$event] as $listener) {
            $listener($data);
        }
    }

    /**
     * Listen for events.
     * 
     *   InspectorProtocol::on('state.changed', function($data) { ... });
     */
    public static function on(string $event, callable $callback): string
    {
        $id = uniqid('lis_', true);
        self::$listeners[$event][$id] = $callback;
        return $id;
    }

    /**
     * Remove an event listener.
     */
    public static function off(string $event, string $id): void
    {
        unset(self::$listeners[$event][$id]);
    }

    /**
     * Get protocol version info.
     */
    public static function info(): array
    {
        return [
            'protocol' => 'Kestrel Inspector Protocol',
            'version' => self::VERSION,
            'domains' => self::domains(),
        ];
    }
}
