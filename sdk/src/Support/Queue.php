<?php

namespace Kestrel\Support;

/**
 * VSL: Queue — a simple FIFO job queue.
 * 
 *   Queue::push($job)
 *   $job = Queue::pop()
 *   Queue::process(fn($job) => handle($job))
 * 
 * In-memory by default; file-backed when a directory is provided.
 */
class Queue
{
    private static array $items = [];

    private static ?string $fileDir = null;

    /**
     * Enable file persistence in the given directory.
     */
    public static function useFiles(string $dir): void
    {
        self::$fileDir = $dir;
        if (!is_dir($dir)) mkdir($dir, 0777, true);
    }

    public static function push(mixed $job): void
    {
        self::$items[] = $job;
        if (self::$fileDir) {
            self::persist();
        }
    }

    public static function pushMany(array $jobs): void
    {
        foreach ($jobs as $job) {
            self::push($job);
        }
    }

    public static function pop(): mixed
    {
        $job = array_shift(self::$items);
        if (self::$fileDir) {
            self::persist();
        }
        return $job;
    }

    public static function size(): int
    {
        return count(self::$items);
    }

    public static function isEmpty(): bool
    {
        return self::$items === [];
    }

    public static function clear(): void
    {
        self::$items = [];
        if (self::$fileDir) {
            self::persist();
        }
    }

    /**
     * Process all queued jobs with a handler.
     */
    public static function process(callable $handler, int $limit = 0): int
    {
        $processed = 0;
        while (!self::isEmpty() && ($limit === 0 || $processed < $limit)) {
            $job = self::pop();
            $handler($job);
            $processed++;
        }
        return $processed;
    }

    private static function persist(): void
    {
        if (!self::$fileDir) return;
        @file_put_contents(self::$fileDir . '/queue.json', Json::encode(self::$items));
    }
}
