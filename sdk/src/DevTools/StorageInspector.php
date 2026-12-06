<?php

namespace Kestrel\DevTools;

/**
 * Storage Inspector — inspect all storage types.
 * 
 *   storage.all        → All storage data
 *   storage.get        → Get a value
 *   storage.set        → Set a value live
 *   storage.remove     → Remove a value
 *   storage.clear      → Clear all storage
 */
class StorageInspector implements InspectorInterface
{
    public function name(): string { return 'Storage'; }

    public function actions(): array
    {
        return ['all', 'get', 'set', 'remove', 'clear', 'keys'];
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'all' => $_SESSION ?? [],
            'get' => $_SESSION[$params['key'] ?? ''] ?? null,
            'set' => $this->setValue($params['key'] ?? '', $params['value'] ?? null),
            'remove' => $this->removeValue($params['key'] ?? ''),
            'clear' => session_destroy(),
            'keys' => array_keys($_SESSION ?? []),
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function setValue(string $key, mixed $value): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION[$key] = $value;
        return ['success' => true, 'key' => $key, 'value' => $value];
    }

    private function removeValue(string $key): array
    {
        unset($_SESSION[$key]);
        return ['success' => true, 'key' => $key];
    }
}
