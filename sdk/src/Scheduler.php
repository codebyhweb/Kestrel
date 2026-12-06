<?php

namespace Kestrel;

/**
 * Kestrel Scheduler — application-level task scheduling.
 * 
 * Not cron. An application scheduler that adapts to the platform.
 * 
 *   Scheduler::everyMinute(function() { ... });
 *   Scheduler::everyFiveMinutes(function() { ... });
 *   Scheduler::daily(function() { ... });
 *   Scheduler::hourly(function() { ... });
 *   Scheduler::after(5, function() { ... }); // seconds
 */
class Scheduler
{
    private static array $tasks = [];

    public static function everyMinute(callable $task): void { self::add('everyMinute', 60, $task); }
    public static function everyFiveMinutes(callable $task): void { self::add('everyFiveMinutes', 300, $task); }
    public static function everyTenMinutes(callable $task): void { self::add('everyTenMinutes', 600, $task); }
    public static function hourly(callable $task): void { self::add('hourly', 3600, $task); }
    public static function daily(callable $task): void { self::add('daily', 86400, $task); }
    public static function weekly(callable $task): void { self::add('weekly', 604800, $task); }
    public static function after(int $seconds, callable $task): void { self::add('after', $seconds, $task, false); }

    private static function add(string $name, int $interval, callable $task, bool $repeat = true): void
    {
        $id = uniqid('task_', true);
        self::$tasks[$id] = [
            'name' => $name,
            'interval' => $interval,
            'task' => $task,
            'repeat' => $repeat,
            'lastRun' => 0,
        ];
    }

    public static function run(): void
    {
        foreach (self::$tasks as $id => &$task) {
            $now = time();
            if ($now - $task['lastRun'] >= $task['interval']) {
                $task['lastRun'] = $now;
                ($task['task'])();
                if (!$task['repeat']) {
                    unset(self::$tasks[$id]);
                }
            }
        }
    }

    public static function tasks(): array { return self::$tasks; }
    public static function clear(): void { self::$tasks = []; }
}
