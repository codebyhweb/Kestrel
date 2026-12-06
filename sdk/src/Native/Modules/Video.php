<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Video Module — play video files.
 * 
 *   Video::play('video.mp4');
 *   Video::pause();
 *   Video::stop();
 *   Video::setFullscreen(true);
 */
class Video extends Module
{
    const DESCRIPTION = 'Play video files.';

    public static function name(): string { return 'video'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.INTERNET'],
        ];
    }

    public static function play(string $path): bool { return self::bridge('play', ['path' => $path]); }
    public static function pause(): bool { return self::bridge('pause'); }
    public static function resume(): bool { return self::bridge('resume'); }
    public static function stop(): bool { return self::bridge('stop'); }
    public static function seek(int $seconds): bool { return self::bridge('seek', ['seconds' => $seconds]); }
    public static function setVolume(float $volume): bool { return self::bridge('setVolume', ['volume' => $volume]); }
    public static function setFullscreen(bool $fullscreen): bool { return self::bridge('setFullscreen', ['fullscreen' => $fullscreen]); }
    public static function getDuration(): int { return self::bridge('getDuration'); }
    public static function getPosition(): int { return self::bridge('getPosition'); }
    public static function isPlaying(): bool { return self::bridge('isPlaying'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('video', $method, $params);
    }
}
