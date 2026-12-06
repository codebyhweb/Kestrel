<?php

namespace Kestrel\Support;

use Kestrel\Kernel\Kernel;

/**
 * VSL: Event — global event bus facade.
 * 
 *   Event::on('user:login', fn($data) => ...)
 *   Event::emit('user:login', ['userId' => 42])
 * 
 * Delegates to the Kernel's EventSystem.
 */
class Event
{
    /**
     * Listen for an event.
     * Returns a listener id.
     */
    public static function on(string $event, callable $handler): string
    {
        return self::system()->on($event, $handler);
    }

    /**
     * Listen for an event once.
     */
    public static function once(string $event, callable $handler): string
    {
        return self::system()->once($event, $handler);
    }

    /**
     * Remove a listener.
     */
    public static function off(string $event, string $listenerId): void
    {
        self::system()->off($event, $listenerId);
    }

    /**
     * Emit an event.
     */
    public static function emit(string $event, array $data = []): void
    {
        self::system()->emit($event, $data);
    }

    /**
     * Alias of emit().
     */
    public static function dispatch(string $event, array $data = []): void
    {
        self::emit($event, $data);
    }

    /**
     * Check if an event has listeners.
     */
    public static function hasListeners(string $event): bool
    {
        return self::system()->hasListeners($event);
    }

    private static function system()
    {
        return Kernel::instance()->eventSystem();
    }
}
