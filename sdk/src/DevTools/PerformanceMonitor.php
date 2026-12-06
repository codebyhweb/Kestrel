<?php

namespace Kestrel\DevTools;

/**
 * Performance Monitor — collect and expose performance metrics.
 * 
 *   performance.metrics    → Current metrics snapshot
 *   performance.history    → Metrics over time
 *   performance.component  → Per-component render stats
 */
class PerformanceMonitor implements InspectorInterface
{
    /** Metrics history: [timestamp => [fps, memory, renderTime, ...]] */
    private static array $history = [];

    /** Per-component render counts: [className => count] */
    private static array $renderCounts = [];

    /** Per-component render times: [className => [total, count]] */
    private static array $renderTimes = [];

    /** Start time */
    private static float $startTime;

    /** Max history entries */
    private static int $maxHistory = 500;

    public function __construct()
    {
        self::$startTime = self::$startTime ?? microtime(true);
    }

    public function name(): string { return 'Performance'; }

    public function actions(): array
    {
        return ['metrics', 'history', 'component', 'reset'];
    }

    /**
     * Record a render for a component.
     */
    public static function recordRender(string $className, float $durationMs): void
    {
        self::$renderCounts[$className] = (self::$renderCounts[$className] ?? 0) + 1;
        self::$renderTimes[$className]['total'] = (self::$renderTimes[$className]['total'] ?? 0) + $durationMs;
        self::$renderTimes[$className]['count'] = (self::$renderTimes[$className]['count'] ?? 0) + 1;
    }

    /**
     * Take a metrics snapshot.
     */
    public static function snapshot(): void
    {
        $time = microtime(true);
        $memory = memory_get_usage(true);
        $peak = memory_get_peak_usage(true);

        self::$history[$time] = [
            'time' => $time,
            'uptime' => round($time - self::$startTime, 2),
            'memory' => self::formatBytes($memory),
            'peakMemory' => self::formatBytes($peak),
            'renderCount' => array_sum(self::$renderCounts),
            'componentCount' => count(self::$renderCounts),
        ];

        if (count(self::$history) > self::$maxHistory) {
            array_shift(self::$history);
        }
    }

    public function handle(string $action, array $params = []): mixed
    {
        self::snapshot();

        return match ($action) {
            'metrics' => $this->getCurrentMetrics(),
            'history' => self::$history,
            'component' => $this->getComponentStats(),
            'reset' => $this->reset(),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function getCurrentMetrics(): array
    {
        return [
            'uptime' => round(microtime(true) - self::$startTime, 2) . 's',
            'memory' => self::formatBytes(memory_get_usage(true)),
            'peakMemory' => self::formatBytes(memory_get_peak_usage(true)),
            'components' => count(self::$renderCounts),
            'totalRenders' => array_sum(self::$renderCounts),
            'renderCounts' => self::$renderCounts,
        ];
    }

    private function getComponentStats(): array
    {
        $stats = [];
        foreach (self::$renderTimes as $class => $data) {
            $stats[$class] = [
                'renders' => $data['count'],
                'totalTime' => round($data['total'], 2) . 'ms',
                'avgTime' => $data['count'] > 0 ? round($data['total'] / $data['count'], 2) . 'ms' : '0ms',
            ];
        }
        return $stats;
    }

    private function reset(): array
    {
        self::$renderCounts = [];
        self::$renderTimes = [];
        self::$history = [];
        return ['success' => true];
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
