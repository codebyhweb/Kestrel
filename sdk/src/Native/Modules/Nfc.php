<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * NFC Module — read and write NFC tags.
 * 
 *   $tag = Nfc::read();
 *   Nfc::write('Hello World');
 *   Nfc::erase();
 *   Nfc::isAvailable();
 */
class Nfc extends Module
{
    const DESCRIPTION = 'Read and write NFC tags.';

    public static function name(): string { return 'nfc'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.NFC'],
        ];
    }

    public static function read(): ?array { return self::bridge('read'); }
    public static function write(string $data): bool { return self::bridge('write', ['data' => $data]); }
    public static function erase(): bool { return self::bridge('erase'); }
    public static function isAvailable(): bool { return self::bridge('isAvailable'); }
    public static function isEnabled(): bool { return self::bridge('isEnabled'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('nfc', $method, $params);
    }
}
