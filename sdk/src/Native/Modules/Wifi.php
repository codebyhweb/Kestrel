<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * WiFi Module — scan and connect to WiFi networks.
 * 
 *   $networks = Wifi::scan();
 *   Wifi::connect('MyNetwork', 'password123');
 *   Wifi::disconnect();
 *   $current = Wifi::current();
 */
class Wifi extends Module
{
    const DESCRIPTION = 'Scan and connect to WiFi networks.';

    public static function name(): string { return 'wifi'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.ACCESS_FINE_LOCATION', 'ios' => 'NSLocationWhenInUseUsageDescription'],
            ['android' => 'android.permission.ACCESS_WIFI_STATE'],
            ['android' => 'android.permission.CHANGE_WIFI_STATE'],
        ];
    }

    public static function scan(): array { return self::bridge('scan'); }
    public static function connect(string $ssid, string $password = ''): bool { return self::bridge('connect', ['ssid' => $ssid, 'password' => $password]); }
    public static function disconnect(): bool { return self::bridge('disconnect'); }
    public static function current(): ?array { return self::bridge('current'); }
    public static function isEnabled(): bool { return self::bridge('isEnabled'); }
    public static function getStrength(): int { return self::bridge('getStrength'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('wifi', $method, $params);
    }
}
