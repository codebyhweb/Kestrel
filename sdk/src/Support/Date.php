<?php

namespace Kestrel\Support;

/**
 * VSL: Date — date & time helpers.
 * 
 *   Date::now()
 *   Date::tomorrow()
 *   Date::format($date, 'Y-m-d')
 *   Date::add($date, '+1 week')
 */
class Date
{
    public static function now(string $timezone = null): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', self::tz($timezone));
    }

    public static function tomorrow(string $timezone = null): \DateTimeImmutable
    {
        return new \DateTimeImmutable('tomorrow', self::tz($timezone));
    }

    public static function yesterday(string $timezone = null): \DateTimeImmutable
    {
        return new \DateTimeImmutable('yesterday', self::tz($timezone));
    }

    public static function today(string $timezone = null): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', self::tz($timezone));
    }

    /**
     * Parse a date string into a DateTimeImmutable.
     */
    public static function parse(mixed $date = 'now', string $timezone = null): \DateTimeImmutable
    {
        if ($date instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($date);
        }
        if ($date === null || $date === '') {
            $date = 'now';
        }
        return new \DateTimeImmutable((string)$date, self::tz($timezone));
    }

    /**
     * Format a date (defaults to now).
     */
    public static function format(mixed $date = null, string $format = 'Y-m-d H:i:s'): string
    {
        return self::parse($date ?? 'now')->format($format);
    }

    /**
     * Add an interval, e.g. Date::add(null, '+1 week').
     */
    public static function add(mixed $date, string $interval): \DateTimeImmutable
    {
        return self::parse($date)->modify($interval);
    }

    /**
     * Subtract an interval, e.g. Date::sub(null, '2 days').
     */
    public static function sub(mixed $date, string $interval): \DateTimeImmutable
    {
        return self::parse($date)->modify("-{$interval}");
    }

    /**
     * Difference between two dates in seconds (a - b).
     */
    public static function diff(mixed $a, mixed $b): int
    {
        return self::parse($a)->getTimestamp() - self::parse($b)->getTimestamp();
    }

    public static function isPast(mixed $date): bool
    {
        return self::parse($date)->getTimestamp() < time();
    }

    public static function isFuture(mixed $date): bool
    {
        return self::parse($date)->getTimestamp() > time();
    }

    /**
     * Unix timestamp of a date.
     */
    public static function timestamp(mixed $date = null): int
    {
        return self::parse($date ?? 'now')->getTimestamp();
    }

    public static function dayOfWeek(mixed $date = null): int
    {
        return (int)self::parse($date ?? 'now')->format('N'); // 1 (Mon) - 7 (Sun)
    }

    public static function isWeekend(mixed $date = null): bool
    {
        $dow = self::dayOfWeek($date);
        return $dow === 6 || $dow === 7;
    }

    /**
     * Days between two dates (positive if a > b).
     */
    public static function daysBetween(mixed $a, mixed $b): int
    {
        return (int)floor(self::diff($a, $b) / 86400);
    }

    /**
     * Human-friendly relative time ("2 minutes ago").
     */
    public static function forHumans(mixed $date = null): string
    {
        $diff = time() - self::timestamp($date ?? 'now');
        $abs = abs($diff);
        $units = [
            31536000 => 'year',
            2592000 => 'month',
            86400 => 'day',
            3600 => 'hour',
            60 => 'minute',
            1 => 'second',
        ];

        foreach ($units as $seconds => $unit) {
            if ($abs >= $seconds) {
                $count = (int)floor($abs / $seconds);
                $plural = $count === 1 ? '' : 's';
                $suffix = $diff > 0 ? 'ago' : 'from now';
                return "{$count} {$unit}{$plural} {$suffix}";
            }
        }
        return 'just now';
    }

    private static function tz(?string $timezone): ?\DateTimeZone
    {
        return $timezone === null ? null : new \DateTimeZone($timezone);
    }
}
