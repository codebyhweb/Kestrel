<?php

namespace Kestrel\DevTools;

/**
 * Kestrel Device Registry — tracks devices connected to the development server.
 * 
 * Devices register themselves (Kestrel Live, emulator, browser) by connecting.
 * The registry is the single source of truth for `kestrel devices`.
 * 
 *   $registry = new DeviceRegistry();
 *   $registry->register('android', 'Pixel 10', '192.168.1.20:3000');
 *   $registry->list();
 */
class DeviceRegistry
{
    /** Discovered devices: [id => [platform, name, address, connectedAt, ...]] */
    private array $devices = [];

    /** Auto-incrementing device id */
    private int $nextId = 1;

    /** Optional file path for persisting state across requests */
    private static ?string $stateFile = null;

    /**
     * Enable file persistence (survives the stateless PHP dev server).
     */
    public static function useFile(string $path): void
    {
        self::$stateFile = $path;
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
    }

    public function __construct()
    {
        self::loadState();
    }

    private function loadState(): void
    {
        if (self::$stateFile && file_exists(self::$stateFile)) {
            $data = @json_decode(file_get_contents(self::$stateFile), true);
            if (is_array($data)) {
                $this->devices = $data['devices'] ?? [];
                $this->nextId = $data['nextId'] ?? 1;
            }
        }
    }

    private function saveState(): void
    {
        if (self::$stateFile) {
            @file_put_contents(self::$stateFile, json_encode([
                'devices' => $this->devices,
                'nextId' => $this->nextId,
            ], JSON_PRETTY_PRINT));
        }
    }

    /**
     * Register a device (or update if the same address reconnects).
     */
    public function register(
        string $platform,
        string $name,
        string $address,
        array $metadata = []
    ): string {
        // Reuse existing device if the same address reconnects
        foreach ($this->devices as $id => $device) {
            if ($device['address'] === $address) {
                $this->devices[$id]['platform'] = $platform;
                $this->devices[$id]['name'] = $name;
                $this->devices[$id]['connectedAt'] = time();
                $this->devices[$id]['lastSeen'] = time();
                $this->devices[$id]['metadata'] = $metadata;
                self::saveState();
                return $id;
            }
        }

        $id = 'device-' . $this->nextId++;
        $this->devices[$id] = [
            'id' => $id,
            'platform' => $platform,
            'name' => $name,
            'address' => $address,
            'connectedAt' => time(),
            'lastSeen' => time(),
            'metadata' => $metadata,
        ];
        self::saveState();
        return $id;
    }

    /**
     * Mark a device as disconnected.
     */
    public function disconnect(string $id): void
    {
        if (isset($this->devices[$id])) {
            $this->devices[$id]['disconnectedAt'] = time();
            $this->devices[$id]['connected'] = false;
            self::saveState();
        }
    }

    /**
     * Get a device by id.
     */
    public function get(string $id): ?array
    {
        return $this->devices[$id] ?? null;
    }

    /**
     * Remove a device entirely.
     */
    public function forget(string $id): void
    {
        unset($this->devices[$id]);
        self::saveState();
    }

    /**
     * All registered devices.
     */
    public function all(): array
    {
        return array_values($this->devices);
    }

    /**
     * Devices connected to a specific platform.
     */
    public function byPlatform(string $platform): array
    {
        return array_values(array_filter(
            $this->devices,
            fn($d) => $d['platform'] === $platform
        ));
    }

    /**
     * The most recently connected device.
     */
    public function latest(): ?array
    {
        if (empty($this->devices)) return null;
        usort($this->devices, fn($a, $b) => $b['connectedAt'] <=> $a['connectedAt']);
        return reset($this->devices) ?: null;
    }

    public function count(): int
    {
        return count($this->devices);
    }

    /**
     * A formatted list for the `kestrel devices` CLI output.
     */
    public function list(): array
    {
        $rows = [];
        foreach ($this->devices as $device) {
            $rows[] = [
                '✓' => $device['platform'],
                'name' => $device['name'],
                'address' => $device['address'],
                'connected' => isset($device['connectedAt']) ? date('H:i:s', $device['connectedAt']) : '—',
            ];
        }
        return $rows;
    }
}
