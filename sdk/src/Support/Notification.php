<?php

namespace Kestrel\Support;

/**
 * VSL: Notification — device notification facade.
 * 
 *   Notification::show('Hello', 'World')
 *   Notification::toast('Saved!', 'success')
 *   Notification::alert('Are you sure?')
 */
class Notification
{
    public static function show(string $title, string $body = '', array $options = []): void
    {
        \Kestrel\Native\Notification::show($title, $body, $options);
    }

    public static function toast(string $message, string $type = 'info', int $duration = 3000): void
    {
        \Kestrel\Native\Notification::toast($message, $type, $duration);
    }

    public static function alert(string $message, string $title = 'Alert'): void
    {
        \Kestrel\Native\Notification::alert($message, $title);
    }

    public static function confirm(string $message, string $title = 'Confirm'): bool
    {
        return \Kestrel\Native\Notification::confirm($message, $title);
    }

    public static function requestPermission(): bool
    {
        return \Kestrel\Native\Notification::requestPermission();
    }
}
