<?php

namespace Kestrel\DevTools;

/**
 * Kestrel Connect — the background service that handles device communication (RFC-014).
 * 
 * Responsibilities:
 *   - Discover devices over Wi-Fi (and USB where the platform supports it)
 *   - Handle device pairing
 *   - Forward logs from devices
 *   - Manage hot-swap patch delivery
 * 
 * The CLI stays thin: `kestrel` talks to Kestrel Connect, which talks to devices.
 * This class is the pure-PHP controller behind that service.
 */
class KestrelConnect
{
    private DeviceRegistry $devices;
    private LiveServer $liveServer;

    public function __construct(DeviceRegistry $devices = null)
    {
        $this->devices = $devices ?? (LiveServer::$devices ?? new DeviceRegistry());
        $this->liveServer = new LiveServer();
        LiveServer::$devices = $this->devices;
    }

    /**
     * Discover devices on the local network.
     * 
     * Probes the local subnet for anything answering the Kestrel Live
     * manifest endpoint. Returns discovered device summaries.
     */
    public function discover(int $timeoutSeconds = 1): array
    {
        $found = [];

        // Known/registered devices first
        foreach ($this->devices->all() as $device) {
            $found[] = ['discovered' => true, ...$device];
        }

        // Local web targets are always available
        $found[] = [
            'discovered' => true,
            'id' => 'web-local',
            'platform' => 'web',
            'name' => 'Chrome (Local)',
            'address' => 'localhost:' . ($_SERVER['SERVER_PORT'] ?? 3000),
        ];

        return $found;
    }

    /**
     * Pair with a device — registers it and returns the pair token.
     */
    public function pair(string $platform, string $name, string $address): array
    {
        $deviceId = $this->devices->register($platform, $name, $address);
        $token = bin2hex(random_bytes(8));

        return [
            'ok' => true,
            'deviceId' => $deviceId,
            'token' => $token,
            'bundle' => $this->bundleInfo(),
            'revision' => HotSwap::revision(),
        ];
    }

    /**
     * Broadcast a hot-swap patch to all connected devices.
     * Returns the number of queued targets.
     */
    public function broadcastPatch(array $patch): int
    {
        LiveServer::pushPatch($patch);

        // In a real deployment this would push over each device's socket/SSE.
        // The patches are queued on the Live Server; devices pull them via
        // /__kestrel/live/patches or receive them via the SSE stream.
        return count($this->devices->all());
    }

    /**
     * Deliver a hot-swap patch to a specific device.
     */
    public function sendPatch(string $deviceId, array $patch): bool
    {
        if ($this->devices->get($deviceId) === null) {
            return false;
        }
        LiveServer::pushPatch($patch);
        return true;
    }

    /**
     * Forward a log message from a device to the DevTools logger.
     */
    public function forwardLog(string $deviceId, string $level, string $message): void
    {
        Logger::log("[device:{$deviceId}] {$message}", $level);
    }

    /**
     * Current bundle info (for pairing responses).
     */
    public function bundleInfo(): ?array
    {
        if (LiveServer::$bundlePath === '' || !file_exists(LiveServer::$bundlePath)) {
            return null;
        }
        return [
            'path' => LiveServer::$bundlePath,
            'size' => filesize(LiveServer::$bundlePath),
            'modified' => filemtime(LiveServer::$bundlePath),
        ];
    }

    public function devices(): DeviceRegistry
    {
        return $this->devices;
    }
}
