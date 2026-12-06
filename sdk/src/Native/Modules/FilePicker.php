<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * File Picker Module — pick files from the device.
 * 
 *   $file = FilePicker::pick();
 *   // → { name: 'photo.jpg', path: '/...', size: 12345, type: 'image/jpeg' }
 * 
 *   $files = FilePicker::pickMultiple();
 *   $image = FilePicker::pickImage();
 *   $pdf = FilePicker::pickType('application/pdf');
 */
class FilePicker extends Module
{
    const DESCRIPTION = 'Pick files from the device.';

    public static function name(): string { return 'filepicker'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function pick(array $types = []): ?array { return self::bridge('pick', ['types' => $types]); }
    public static function pickMultiple(array $types = []): array { return self::bridge('pickMultiple', ['types' => $types]); }
    public static function pickImage(): ?array { return self::bridge('pickImage'); }
    public static function pickVideo(): ?array { return self::bridge('pickVideo'); }
    public static function pickAudio(): ?array { return self::bridge('pickAudio'); }
    public static function pickFile(): ?array { return self::bridge('pickFile'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('filepicker', $method, $params);
    }
}
