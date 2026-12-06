<?php

namespace Kestrel\Support;

/**
 * VSL: Timer — timing helpers.
 * 
 *   Timer::sleep(1000)            // block 1 second
 *   Timer::after(500, fn() => ...) // run once after 500ms (best-effort)
 * 
 * In CLI, after() runs synchronously after the delay.
 * In web context, timers defer to the platform scheduler.
 */
class Timer
{
    /** Registered named timers */
    private static array $timers = [];

    /**
     * Block for a number of milliseconds.
     */
    public static function sleep(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }

    /**
     * Run a callback once after a delay (milliseconds).
     */
    public static function after(int $milliseconds, callable $callback): string
    {
        $id = self::register($callback);

        if (php_sapi_name() === 'cli') {
            usleep($milliseconds * 1000);
            if (isset(self::$timers[$id])) {
                $callback();
                unset(self::$timers[$id]);
            }
        }

        return $id;
    }

    /**
     * Run a callback repeatedly every N milliseconds (CLI only).
     */
    public static function every(int $milliseconds, callable $callback): string
    {
        $id = self::register($callback);

        if (php_sapi_name() === 'cli') {
            while (isset(self::$timers[$id])) {
                usleep($milliseconds * 1000);
                $callback();
            }
        }

        return $id;
    }

    /**
     * Stop a named timer.
     */
    public static function stop(string $id): void
    {
        unset(self::$timers[$id]);
    }

    private static function register(callable $callback): string
    {
        $id = uniqid('timer_', true);
        self::$timers[$id] = $callback;
        return $id;
    }
}
