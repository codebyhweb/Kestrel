<?php

namespace Kestrel\DevTools;

/**
 * Time Travel Debugger — rewind and replay state changes.
 * 
 * Records every state change so you can:
 *   - Drag a slider to any point in time
 *   - See the exact state at that moment
 *   - Restore the app to that state
 * 
 *   time.history   → All snapshots with timestamps
 *   time.snapshot  → Get state at a specific time
 *   time.restore   → Restore app to a snapshot
 *   time.clear     → Clear history
 */
class TimeTravelDebugger implements InspectorInterface
{
    /** Full state snapshots: [timestamp => [componentHash => [prop => value]]] */
    private static array $snapshots = [];

    /** Max snapshots */
    private static int $maxSnapshots = 200;

    public function name(): string { return 'Time Travel'; }

    public function actions(): array
    {
        return ['history', 'snapshot', 'restore', 'clear', 'timeline'];
    }

    /**
     * Take a full state snapshot.
     */
    public static function snapshot(): void
    {
        $time = microtime(true);
        $state = [];

        foreach (ComponentInspector::getAll() as $hash => $info) {
            $state[$hash] = [
                'class' => $info['class'],
                'props' => $info['component']->getProperties(),
            ];
        }

        self::$snapshots[$time] = $state;

        if (count(self::$snapshots) > self::$maxSnapshots) {
            $keys = array_keys(self::$snapshots);
            unset(self::$snapshots[$keys[0]]);
        }
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'history' => $this->getTimeline(),
            'snapshot' => $this->getSnapshot($params['timestamp'] ?? null),
            'restore' => $this->restoreSnapshot($params['timestamp'] ?? null),
            'clear' => self::$snapshots = [],
            'timeline' => $this->getTimeline(),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function getTimeline(): array
    {
        $timeline = [];
        foreach (self::$snapshots as $time => $state) {
            $timeline[] = [
                'timestamp' => $time,
                'time' => date('H:i:s', (int)$time) . '.' . substr((string)microtime(true), 11, 3),
                'componentCount' => count($state),
            ];
        }
        return $timeline;
    }

    private function getSnapshot(?float $timestamp): ?array
    {
        if ($timestamp === null) {
            $last = end(self::$snapshots);
            return $last ?: null;
        }

        // Find closest snapshot
        $closest = null;
        $closestDiff = INF;

        foreach (self::$snapshots as $time => $state) {
            $diff = abs($time - $timestamp);
            if ($diff < $closestDiff) {
                $closestDiff = $diff;
                $closest = ['timestamp' => $time, 'state' => $state];
            }
        }

        return $closest;
    }

    private function restoreSnapshot(?float $timestamp): array
    {
        $snapshot = $this->getSnapshot($timestamp);
        if (!$snapshot) return ['error' => 'No snapshot found'];

        // Restore each component's state
        foreach ($snapshot['state'] as $hash => $data) {
            $components = ComponentInspector::getAll();
            if (isset($components[$hash])) {
                $component = $components[$hash]['component'];
                foreach ($data['props'] as $prop => $value) {
                    $component->$prop = $value;
                }
            }
        }

        return ['success' => true, 'restored' => $snapshot['timestamp']];
    }
}
