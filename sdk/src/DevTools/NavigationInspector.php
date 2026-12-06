<?php

namespace Kestrel\DevTools;

use Kestrel\App\Router;

/**
 * Navigation Inspector — view navigation stack and route history.
 * 
 *   navigation.routes  → All registered routes
 *   navigation.current → Current route
 *   navigation.stack   → Navigation history
 *   navigation.navigate → Navigate to a route
 */
class NavigationInspector implements InspectorInterface
{
    /** Navigation history stack */
    private static array $stack = [];

    public function name(): string { return 'Navigation'; }

    public function actions(): array
    {
        return ['routes', 'current', 'stack', 'navigate', 'back'];
    }

    /**
     * Record a navigation event.
     */
    public static function navigated(string $from, string $to): void
    {
        self::$stack[] = ['from' => $from, 'to' => $to, 'time' => microtime(true)];
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'routes' => Router::all(),
            'current' => $this->getCurrent(),
            'stack' => self::$stack,
            'navigate' => $this->navigateTo($params['route'] ?? ''),
            'back' => $this->goBack(),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function getCurrent(): ?array
    {
        if (empty(self::$stack)) return null;
        $last = end(self::$stack);
        return ['route' => $last['to'], 'time' => $last['time']];
    }

    private function navigateTo(string $route): array
    {
        Router::navigate($route);
        return ['success' => true, 'route' => $route];
    }

    private function goBack(): array
    {
        array_pop(self::$stack);
        $current = $this->getCurrent();
        return ['success' => true, 'current' => $current];
    }
}
