<?php

namespace Kestrel\DevTools;

/**
 * Kestrel Logger — structured logging for DevTools.
 * 
 *   log('Login successful');
 *   debug($user);
 *   warn('Rate limit approaching');
 *   error('Failed to save', $exception);
 * 
 * All logs appear in the DevTools Logs panel.
 */
class Logger implements InspectorInterface
{
    const LEVEL_DEBUG = 'debug';
    const LEVEL_INFO = 'info';
    const LEVEL_WARN = 'warn';
    const LEVEL_ERROR = 'error';

    /** Log entries */
    private static array $logs = [];

    /** Max log entries */
    private static int $maxLogs = 500;

    public function name(): string { return 'Logs'; }

    public function actions(): array
    {
        return ['all', 'clear', 'level'];
    }

    /**
     * Log a message.
     */
    public static function log(string $message, string $level = self::LEVEL_INFO, array $context = []): void
    {
        self::addEntry($level, $message, $context);
    }

    /**
     * Log a debug message.
     */
    public static function debug(mixed $data, string $label = ''): void
    {
        $message = $label ? "[{$label}] " . self::formatData($data) : self::formatData($data);
        self::addEntry(self::LEVEL_DEBUG, $message, ['data' => $data]);
    }

    /**
     * Log a warning.
     */
    public static function warn(string $message, array $context = []): void
    {
        self::addEntry(self::LEVEL_WARN, $message, $context);
    }

    /**
     * Log an error.
     */
    public static function error(string $message, ?\Throwable $exception = null): void
    {
        $context = $exception ? [
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ] : [];

        self::addEntry(self::LEVEL_ERROR, $message, $context);
    }

    private static function addEntry(string $level, string $message, array $context = []): void
    {
        self::$logs[] = [
            'id' => uniqid('log_', true),
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'time' => date('H:i:s.v'),
        ];

        if (count(self::$logs) > self::$maxLogs) {
            array_shift(self::$logs);
        }

        InspectorProtocol::emit('log.entry', end(self::$logs));
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'all' => self::$logs,
            'clear' => self::$logs = [],
            'level' => $params['level'] ?? '' ? $this->filterByLevel($params['level']) : self::$logs,
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function filterByLevel(string $level): array
    {
        return array_values(array_filter(self::$logs, fn($l) => $l['level'] === $level));
    }

    private static function formatData(mixed $data): string
    {
        if (is_string($data)) return $data;
        if (is_array($data) || is_object($data)) return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return (string) $data;
    }
}
