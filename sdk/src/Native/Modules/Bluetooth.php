<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Bluetooth Module — scan, connect, and communicate with Bluetooth devices.
 * 
 *   $devices = Bluetooth::scan();
 *   Bluetooth::connect('device_id');
 *   Bluetooth::send('device_id', 'Hello');
 *   Bluetooth::disconnect('device_id');
 */
class Bluetooth extends Module
{
    const DESCRIPTION = 'Scan, connect, and communicate with Bluetooth devices.';

    public static function name(): string { return 'bluetooth'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.BLUETOOTH', 'ios' => 'NSBluetoothAlwaysUsageDescription'],
            ['android' => 'android.permission.BLUETOOTH_ADMIN'],
            ['android' => 'android.permission.BLUETOOTH_SCAN'],
            ['android' => 'android.permission.BLUETOOTH_CONNECT'],
        ];
    }

    public static function scan(int $duration = 10): array { return self::bridge('scan', ['duration' => $duration]); }
    public static function connect(string $deviceId): bool { return self::bridge('connect', ['deviceId' => $deviceId]); }
    public static function disconnect(string $deviceId): bool { return self::bridge('disconnect', ['deviceId' => $deviceId]); }
    public static function send(string $deviceId, string $data): bool { return self::bridge('send', ['deviceId' => $deviceId, 'data' => $data]); }
    public static function receive(string $deviceId): ?string { return self::bridge('receive', ['deviceId' => $deviceId]); }
    public static function isEnabled(): bool { return self::bridge('isEnabled'); }
    public static function enable(): bool { return self::bridge('enable'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('bluetooth', $method, $params);
    }
}
