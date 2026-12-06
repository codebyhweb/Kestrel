<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Permission Module — check and request permissions.
 * 
 *   Permission::camera();
 *   Permission::location();
 *   Permission::notification();
 *   Permission::storage();
 *   Permission::microphone();
 *   Permission::contacts();
 * 
 * Returns true if granted, false otherwise.
 * On web, most permissions use the Permissions API.
 * On mobile, prompts the native permission dialog.
 */
class Permission extends Module
{
    const DESCRIPTION = 'Check and request device permissions.';

    public static function name(): string { return 'permission'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function camera(): bool { return self::bridge('request', ['permission' => 'camera']); }
    public static function location(): bool { return self::bridge('request', ['permission' => 'location']); }
    public static function notification(): bool { return self::bridge('request', ['permission' => 'notification']); }
    public static function storage(): bool { return self::bridge('request', ['permission' => 'storage']); }
    public static function microphone(): bool { return self::bridge('request', ['permission' => 'microphone']); }
    public static function contacts(): bool { return self::bridge('request', ['permission' => 'contacts']); }
    public static function cameraRoll(): bool { return self::bridge('request', ['permission' => 'camera_roll']); }
    public static function calendar(): bool { return self::bridge('request', ['permission' => 'calendar']); }
    public static function sensors(): bool { return self::bridge('request', ['permission' => 'sensors']); }
    public static function sms(): bool { return self::bridge('request', ['permission' => 'sms']); }
    public static function phone(): bool { return self::bridge('request', ['permission' => 'phone']); }

    /**
     * Check if a permission is granted.
     */
    public static function check(string $permission): bool
    {
        return self::bridge('check', ['permission' => $permission]);
    }

    /**
     * Open app settings (for permanently denied permissions).
     */
    public static function openSettings(): void
    {
        self::bridge('openSettings');
    }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('permission', $method, $params);
    }
}
