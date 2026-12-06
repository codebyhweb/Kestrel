<?php

namespace Kestrel\DevTools;

use Kestrel\App\Theme;

/**
 * Theme Editor — change theme colors live from DevTools.
 * 
 *   theme.get     → Current theme colors
 *   theme.set     → Change a color (app updates instantly)
 *   theme.mode    → Switch light/dark
 *   theme.reset   → Reset to defaults
 */
class ThemeEditor implements InspectorInterface
{
    public function name(): string { return 'Theme'; }

    public function actions(): array
    {
        return ['get', 'set', 'mode', 'reset', 'export'];
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'get' => $this->getTheme(),
            'set' => $this->setColor($params['key'] ?? '', $params['value'] ?? ''),
            'mode' => $this->setMode($params['mode'] ?? 'light'),
            'reset' => Theme::reset(),
            'export' => Theme::toCss(),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function getTheme(): array
    {
        return [
            'mode' => Theme::currentMode(),
            'colors' => [
                'primary' => Theme::get('primary'),
                'secondary' => Theme::get('secondary'),
                'success' => Theme::get('success'),
                'danger' => Theme::get('danger'),
                'warning' => Theme::get('warning'),
                'background' => Theme::get('background'),
                'surface' => Theme::get('surface'),
                'text' => Theme::get('text'),
            ],
        ];
    }

    private function setColor(string $key, string $value): array
    {
        if (Theme::currentMode() === 'dark') {
            Theme::dark([$key => $value]);
        } else {
            Theme::light([$key => $value]);
        }

        InspectorProtocol::emit('theme.changed', ['key' => $key, 'value' => $value]);
        return ['success' => true, 'key' => $key, 'value' => $value];
    }

    private function setMode(string $mode): array
    {
        if ($mode === 'dark') Theme::setDark();
        else Theme::setLight();

        InspectorProtocol::emit('theme.mode', ['mode' => $mode]);
        return ['success' => true, 'mode' => $mode];
    }
}
