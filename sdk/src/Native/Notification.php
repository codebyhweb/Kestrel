<?php

namespace Kestrel\Native;

/**
 * Kestrel Native — Notification API.
 * 
 * Show local notifications, toast messages, and alerts.
 */
class Notification
{
    /**
     * Show a notification.
     */
    public static function show(string $title, string $body = '', array $options = []): void
    {
        self::bridge('show', [
            'title' => $title,
            'body' => $body,
            'options' => json_encode($options),
        ]);
    }

    /**
     * Show a toast message.
     */
    public static function toast(string $message, string $type = 'info', int $duration = 3000): void
    {
        self::bridge('toast', [
            'message' => $message,
            'type' => $type,
            'duration' => $duration,
        ]);
    }

    /**
     * Show an alert dialog.
     */
    public static function alert(string $message, string $title = 'Alert'): void
    {
        self::bridge('alert', [
            'title' => $title,
            'message' => $message,
        ]);
    }

    /**
     * Confirm dialog — returns true if confirmed.
     */
    public static function confirm(string $message, string $title = 'Confirm'): bool
    {
        return self::bridge('confirm', [
            'title' => $title,
            'message' => $message,
        ]);
    }

    /**
     * Request notification permission.
     */
    public static function requestPermission(): bool
    {
        return self::bridge('requestPermission');
    }

    private static function bridge(string $action, array $params = []): mixed
    {
        return "kestrel://notification/{$action}?" . http_build_query($params);
    }
}
