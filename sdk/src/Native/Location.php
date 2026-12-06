<?php

namespace Kestrel\Native;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Location Module — access device GPS/location data.
 * 
 *   $pos = Location::current();
 *   $distance = Location::distance($lat1, $lng1, $lat2, $lng2);
 */
class Location extends Module
{
    const DESCRIPTION = 'Access device GPS and location data.';

    public static function name(): string { return 'location'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.ACCESS_FINE_LOCATION', 'ios' => 'NSLocationWhenInUseUsageDescription'],
            ['android' => 'android.permission.ACCESS_COARSE_LOCATION'],
        ];
    }

    public static function current(): array
    {
        return NativeBridge::call('location', 'current');
    }

    public static function watch(callable $onChange): string
    {
        return NativeBridge::call('location', 'watch', ['callback' => $onChange]);
    }

    public static function stopWatching(string $watcherId): void
    {
        NativeBridge::call('location', 'stopWatching', ['id' => $watcherId]);
    }

    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
