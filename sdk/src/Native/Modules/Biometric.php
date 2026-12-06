<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Biometric Module — authenticate with fingerprint, face, or iris.
 * 
 *   if (Biometric::authenticate()) {
 *       // Unlock secure content
 *   }
 * 
 *   Biometric::isAvailable();
 *   Biometric::getType(); // 'fingerprint', 'face', 'iris'
 */
class Biometric extends Module
{
    const DESCRIPTION = 'Authenticate with fingerprint, face, or iris.';

    public static function name(): string { return 'biometric'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.USE_BIOMETRIC'],
            ['ios' => 'NSFaceIDUsageDescription'],
        ];
    }

    public static function authenticate(string $reason = 'Authenticate'): bool
    {
        return self::bridge('authenticate', ['reason' => $reason]);
    }

    public static function isAvailable(): bool { return self::bridge('isAvailable'); }
    public static function isEnrolled(): bool { return self::bridge('isEnrolled'); }
    public static function getType(): string { return self::bridge('getType'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('biometric', $method, $params);
    }
}
