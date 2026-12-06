<?php

namespace Kestrel\DevTools;

/**
 * Kestrel Live Server — the development server that streams the app (RFC-014).
 * 
 * Serves:
 *   GET  /__kestrel/live/manifest   → app metadata + device pairing info
 *   GET  /__kestrel/live/bundle     → the current app.vxb bundle
 *   POST /__kestrel/live/connect    → a device connects (registers itself)
 *   GET  /__kestrel/live/events     → SSE stream (hot-swap patches, logs)
 *   GET  /__kestrel/live/patches    → queued patches since a revision
 *   GET  /__kestrel/live/qr         → QR payload (dev-server address)
 * 
 * Default port: 3000 (per RFC-014).
 */
class LiveServer
{
    private int $port;

    /** Shared registry of connected devices */
    public static ?DeviceRegistry $devices = null;

    /** Queued hot-swap patches: [revision => patch] */
    public static array $patches = [];

    /** The current bundle path (set by the CLI on start) */
    public static string $bundlePath = '';

    /** Host/address the QR payload points at */
    public static string $host = '0.0.0.0';

    public function __construct(int $port = 3000)
    {
        $this->port = $port;
        self::boot();
    }

    /**
     * Ensure the shared static state is initialized.
     * Called on every request so the statically-routed Live Server works
     * even without a constructed instance.
     */
    public static function boot(): void
    {
        if (self::$devices === null) {
            // Persist device state to a file so it survives the stateless
            // PHP built-in dev server (each request is a fresh process).
            // Resolve the app root from the working directory.
            DeviceRegistry::useFile(getcwd() . '/.kestrel/devices.json');
            self::$devices = new DeviceRegistry();
        }
    }

    /**
     * Start the Live Server as a background PHP HTTP server.
     */
    public function start(): void
    {
        echo "   ⚡ Kestrel Live: http://localhost:{$this->port}/__kestrel/live\n\n";

        $cmd = sprintf(
            'php -S %s:%d "%s"',
            self::$host,
            $this->port,
            __DIR__ . '/live-router.php'
        );

        $process = proc_open($cmd, [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ], $pipes);

        if ($process) {
            proc_close($process);
        }
    }

    /**
     * Enqueue a hot-swap patch for connected devices.
     */
    public static function pushPatch(array $patch): void
    {
        self::$patches[$patch['revision']] = $patch;
    }

    /**
     * Get patches newer than a revision.
     */
    public static function patchesSince(int $revision): array
    {
        $result = [];
        foreach (self::$patches as $rev => $patch) {
            if ($rev > $revision) {
                $result[$rev] = $patch;
            }
        }
        ksort($result);
        return $result;
    }

    /**
     * Handle an incoming request (called by live-router.php).
     */
    public static function handleRequest(): void
    {
        self::boot();

        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-Kestrel-Device, X-Kestrel-Revision');

        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        switch ($uri) {
            case '/__kestrel/live/manifest':
                self::serveManifest();
                break;

            case '/__kestrel/live/bundle':
                self::serveBundle();
                break;

            case '/__kestrel/live/connect':
                if ($method !== 'POST') {
                    http_response_code(405);
                    echo json_encode(['error' => 'POST required']);
                    break;
                }
                self::handleConnect();
                break;

            case '/__kestrel/live/events':
                self::serveEvents();
                break;

            case '/__kestrel/live/patches':
                self::servePatches();
                break;

            case '/__kestrel/live/qr':
                self::serveQr();
                break;

            default:
                http_response_code(404);
                echo json_encode(['error' => 'Not found', 'uri' => $uri]);
                break;
        }
    }

    private static function serveManifest(): void
    {
        header('Content-Type: application/json');
        echo json_encode([
            'name' => 'Kestrel Live',
            'protocol' => 'kestrel-live/1',
            'devices' => self::$devices?->count() ?? 0,
            'bundle' => self::$bundlePath !== '' && file_exists(self::$bundlePath)
                ? ['size' => filesize(self::$bundlePath), 'modified' => filemtime(self::$bundlePath)]
                : null,
            'revision' => HotSwap::revision(),
            'server' => $_SERVER['HTTP_HOST'] ?? 'unknown',
        ], JSON_PRETTY_PRINT);
    }

    private static function serveBundle(): void
    {
        if (self::$bundlePath === '' || !file_exists(self::$bundlePath)) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'No bundle built yet. Run kestrel build first.']);
            return;
        }

        header('Content-Type: application/octet-stream');
        header('X-Kestrel-Bundle-Version: 1');
        header('X-Kestrel-Revision: ' . HotSwap::revision());
        readfile(self::$bundlePath);
    }

    private static function handleConnect(): void
    {
        header('Content-Type: application/json');

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $platform = $input['platform'] ?? $_SERVER['HTTP_X_VEXO_DEVICE'] ?? 'web';
        $name = $input['name'] ?? 'Unknown Device';
        $address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $metadata = $input['metadata'] ?? [];

        $id = self::$devices->register($platform, $name, $address, $metadata);

        echo json_encode([
            'ok' => true,
            'deviceId' => $id,
            'revision' => HotSwap::revision(),
            'bundle' => self::$bundlePath !== '' && file_exists(self::$bundlePath)
                ? ['size' => filesize(self::$bundlePath)]
                : null,
        ]);
    }

    /**
     * SSE stream of hot-swap patches and live events.
     */
    private static function serveEvents(): void
    {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $deviceHeader = $_SERVER['HTTP_X_VEXO_DEVICE'] ?? 'device';
        $lastRevision = (int)($_SERVER['HTTP_X_VEXO_REVISION'] ?? 0);

        echo "retry: 3000\n\n";

        $lastSent = $lastRevision;
        $start = microtime(true);

        while (true) {
            // Send any patches newer than what the device last acknowledged
            $pending = self::patchesSince($lastSent);
            foreach ($pending as $rev => $patch) {
                echo HotSwap::toEvent($patch);
                ob_flush();
                flush();
                $lastSent = $rev;
            }

            // Heartbeat every 15s keeps the connection alive
            if (microtime(true) - $start > 15) {
                echo ": heartbeat\n\n";
                ob_flush();
                flush();
                $start = microtime(true);
            }

            usleep(500000); // 0.5s poll
            if (connection_aborted()) {
                break;
            }
        }
    }

    private static function servePatches(): void
    {
        header('Content-Type: application/json');
        $since = (int)($_GET['since'] ?? $_SERVER['HTTP_X_VEXO_REVISION'] ?? 0);
        echo json_encode([
            'revision' => HotSwap::revision(),
            'patches' => array_values(self::patchesSince($since)),
        ]);
    }

    private static function serveQr(): void
    {
        header('Content-Type: application/json');
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        echo json_encode([
            'type' => 'kestrel-live',
            'url' => "http://{$host}/__kestrel/live/manifest",
            'protocol' => 'kestrel-live/1',
        ]);
    }
}
