<?php

namespace Kestrel\DevTools;

/**
 * DevTools CLI — the terminal-based DevTools panel.
 * 
 * Shown when kestrel run starts:
 * 
 *   ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
 *    VEXO DEVTOOLS                       🔥
 *   ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
 *    📱 Devices        🧩 Components
 *    🗂 Navigation     🌐 Network
 *    📦 Storage        ⚡ Performance
 *    🐞 Logs           🎨 Theme
 *   ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
 */
class DevToolsCli
{
    /**
     * Render the DevTools header for the terminal.
     */
    public static function header(): void
    {
        echo "\n";
        echo "  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "   ⚡ VEXO DEVTOOLS                       \n";
        echo "  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "   📱 Devices        🧩 Components       \n";
        echo "   🗂 Navigation     🌐 Network           \n";
        echo "   📦 Storage        ⚡ Performance       \n";
        echo "   🐞 Logs           🎨 Theme             \n";
        echo "  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "\n";
    }

    /**
     * Render a component summary.
     */
    public static function componentSummary(int $count, int $renders): void
    {
        echo "   🧩 {$count} components active | {$renders} renders\n";
    }

    /**
     * Render a performance summary.
     */
    public static function performanceSummary(float $memory, float $peak): void
    {
        echo "   ⚡ Memory: " . self::formatBytes($memory) . " | Peak: " . self::formatBytes($peak) . "\n";
    }

    /**
     * Render a route summary.
     */
    public static function routeSummary(int $routes): void
    {
        echo "   🗂 {$routes} routes registered\n";
    }

    /**
     * Render a log entry to the terminal.
     */
    public static function logEntry(string $level, string $message): void
    {
        $icon = match ($level) {
            'error' => '🔴',
            'warn' => '🟡',
            'debug' => '🔵',
            default => '⚪',
        };
        echo "   {$icon} [{$level}] {$message}\n";
    }

    private static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 1) . $units[$i];
    }
}
