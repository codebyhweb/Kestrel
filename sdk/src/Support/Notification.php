<?php

namespace Vexo\Support;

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
        \Vexo\Native\Notification::show($title, $body, $options);
    }

    public static function toast(string $message, string $type = 'info', int $duration = 3000): void
    {
        \Vexo\Native\Notification::toast($message, $type, $duration);
    }

    public static function alert(string $message, string $title = 'Alert'): void
    {
        \Vexo\Native\Notification::alert($message, $title);
    }

    public static function confirm(string $message, string $title = 'Confirm'): bool
    {
        return \Vexo\Native\Notification::confirm($message, $title);
    }

    public static function requestPermission(): bool
    {
        return \Vexo\Native\Notification::requestPermission();
    }
}
