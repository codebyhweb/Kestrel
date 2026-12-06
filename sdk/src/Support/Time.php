<?php

namespace Kestrel\Support;

/**
 * VSL: Time — time helpers.
 * 
 *   Time::now()
 *   Time::milliseconds()
 *   Time::format('H:i:s')
 */
class Time
{
    public static function now(string $timezone = null): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', $timezone ? new \DateTimeZone($timezone) : null);
    }

    public static function format(string $format = 'H:i:s', mixed $time = null): string
    {
        return self::now()->setTimestamp($time ?? time())->format($format);
    }

    public static function timestamp(): int
    {
        return time();
    }

    public static function milliseconds(): float
    {
        return microtime(true) * 1000;
    }

    public static function microseconds(): float
    {
        return microtime(true) * 1_000_000;
    }

    public static function elapsed(float $startMicrotime): float
    {
        return microtime(true) - $startMicrotime;
    }

    /**
     * A named moment in the future, e.g. Time::inSeconds(30).
     */
    public static function inSeconds(int $seconds): \DateTimeImmutable
    {
        return (new \DateTimeImmutable())->modify("+{$seconds} seconds");
    }

    public static function inMinutes(int $minutes): \DateTimeImmutable
    {
        return (new \DateTimeImmutable())->modify("+{$minutes} minutes");
    }

    public static function inHours(int $hours): \DateTimeImmutable
    {
        return (new \DateTimeImmutable())->modify("+{$hours} hours");
    }
}
