<?php

namespace Kestrel\DevTools;

/**
 * Device Simulator — switch between device form factors.
 * 
 *   device.list    → Available devices
 *   device.current → Current device
 *   device.set     → Switch device
 */
class DeviceSimulator implements InspectorInterface
{
    /** Available device profiles */
    const DEVICES = [
        'pixel-10' => ['name' => 'Pixel 10', 'width' => 412, 'height' => 915, 'platform' => 'android'],
        'galaxy-s26' => ['name' => 'Galaxy S26', 'width' => 412, 'height' => 915, 'platform' => 'android'],
        'iphone-18' => ['name' => 'iPhone 18', 'width' => 393, 'height' => 852, 'platform' => 'ios'],
        'surface-pro' => ['name' => 'Surface Pro', 'width' => 1440, 'height' => 960, 'platform' => 'windows'],
        'macbook' => ['name' => 'MacBook', 'width' => 1512, 'height' => 982, 'platform' => 'macos'],
        'linux-desktop' => ['name' => 'Linux Desktop', 'width' => 1920, 'height' => 1080, 'platform' => 'linux'],
    ];

    /** Current device */
    private static string $current = 'iphone-18';

    public function name(): string { return 'Device'; }

    public function actions(): array
    {
        return ['list', 'current', 'set'];
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'list' => self::DEVICES,
            'current' => ['id' => self::$current, 'profile' => self::DEVICES[self::$current] ?? null],
            'set' => $this->setDevice($params['device'] ?? ''),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function setDevice(string $deviceId): array
    {
        if (!isset(self::DEVICES[$deviceId])) {
            return ['error' => "Unknown device: {$deviceId}", 'available' => array_keys(self::DEVICES)];
        }

        self::$current = $deviceId;
        InspectorProtocol::emit('device.changed', ['device' => $deviceId, 'profile' => self::DEVICES[$deviceId]]);

        return ['success' => true, 'device' => $deviceId, 'profile' => self::DEVICES[$deviceId]];
    }
}
