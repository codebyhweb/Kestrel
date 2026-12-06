<?php

namespace Kestrel\Native;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Camera Module — capture photos and record videos.
 * 
 *   $photo = Camera::capture();
 *   $video = Camera::record(15);
 *   Camera::torch(true);
 */
class Camera extends Module
{
    const DESCRIPTION = 'Capture photos and record videos.';

    public static function name(): string { return 'camera'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.CAMERA', 'ios' => 'NSCameraUsageDescription'],
            ['android' => 'android.permission.RECORD_AUDIO', 'ios' => 'NSMicrophoneUsageDescription'],
        ];
    }

    public static function capture(array $options = []): string
    {
        return NativeBridge::call('camera', 'capture', ['options' => $options]);
    }

    public static function record(int $duration = 10): string
    {
        return NativeBridge::call('camera', 'record', ['duration' => $duration]);
    }

    public static function torch(bool $on = false): bool
    {
        return NativeBridge::call('camera', 'torch', ['on' => $on]);
    }
}
