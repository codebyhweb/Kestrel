<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * QR/Barcode Scanner Module.
 * 
 *   $result = Scanner::scan();
 *   // → { type: 'qr', data: 'https://...' }
 * 
 *   Scanner::scanFromImage($path); // Scan from file
 */
class Scanner extends Module
{
    const DESCRIPTION = 'Scan QR codes and barcodes.';

    public static function name(): string { return 'scanner'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.CAMERA', 'ios' => 'NSCameraUsageDescription'],
        ];
    }

    public static function scan(array $options = []): ?array
    {
        return self::bridge('scan', ['options' => $options]);
    }

    public static function scanFromImage(string $path): ?array
    {
        return self::bridge('scanFromImage', ['path' => $path]);
    }

    public static function generate(string $data, array $options = []): string
    {
        return self::bridge('generate', ['data' => $data, 'options' => $options]);
    }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('scanner', $method, $params);
    }
}
