<?php

namespace Kestrel\Support;

/**
 * VSL: Logger — structured logging, integrated with DevTools.
 * 
 *   Logger::info('User logged in')
 *   Logger::warning('Cache miss')
 *   Logger::error('Connection failed')
 * 
 * Logs go to the DevTools logger and to error_log() as a fallback.
 */
class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function debug(string $message, array $context = []): void
    {
        self::write('debug', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    /**
     * Generic log with a level.
     */
    public static function log(string $level, string $message, array $context = []): void
    {
        self::write($level, $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        // 1. DevTools logger
        if (class_exists(\Kestrel\DevTools\Logger::class)) {
            try {
                if ($context) {
                    $message .= ' ' . json_encode($context);
                }
                match ($level) {
                    'debug' => \Kestrel\DevTools\Logger::debug($message),
                    'warning', 'warn' => \Kestrel\DevTools\Logger::log($message, 'warn'),
                    'error' => \Kestrel\DevTools\Logger::log($message, 'error'),
                    default => \Kestrel\DevTools\Logger::log($message, 'info'),
                };
                return;
            } catch (\Throwable $e) {
                // fall through to error_log
            }
        }

        // 2. Fallback
        $line = sprintf("[%s] %s: %s", date('Y-m-d H:i:s'), strtoupper($level), $message);
        error_log($line);
    }
}
