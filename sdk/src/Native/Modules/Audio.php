<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Audio Module — play and record audio.
 * 
 *   Audio::play('music.mp3');
 *   Audio::pause();
 *   Audio::stop();
 *   Audio::record();
 *   Audio::setVolume(0.5);
 */
class Audio extends Module
{
    const DESCRIPTION = 'Play and record audio.';

    public static function name(): string { return 'audio'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.RECORD_AUDIO', 'ios' => 'NSMicrophoneUsageDescription'],
        ];
    }

    public static function play(string $path): bool { return self::bridge('play', ['path' => $path]); }
    public static function pause(): bool { return self::bridge('pause'); }
    public static function resume(): bool { return self::bridge('resume'); }
    public static function stop(): bool { return self::bridge('stop'); }
    public static function seek(int $seconds): bool { return self::bridge('seek', ['seconds' => $seconds]); }
    public static function setVolume(float $volume): bool { return self::bridge('setVolume', ['volume' => $volume]); }
    public static function getDuration(): int { return self::bridge('getDuration'); }
    public static function getPosition(): int { return self::bridge('getPosition'); }
    public static function isPlaying(): bool { return self::bridge('isPlaying'); }
    public static function record(?string $path = null): string { return self::bridge('record', ['path' => $path]); }
    public static function stopRecording(): string { return self::bridge('stopRecording'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('audio', $method, $params);
    }
}
