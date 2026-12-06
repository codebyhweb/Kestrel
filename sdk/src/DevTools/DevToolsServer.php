<?php

namespace Kestrel\DevTools;

/**
 * DevTools Server — serves the Inspector Protocol over HTTP.
 * 
 * When kestrel run starts, this server starts on port 2728.
 * The DevTools web UI communicates with it via REST + SSE.
 * 
 * Endpoints:
 *   GET  /__kestrel/info         → Protocol info
 *   GET  /__kestrel/domains      → List all inspector domains
 *   POST /__kestrel/command      → Execute a command
 *   GET  /__kestrel/events       → SSE stream of events
 */
class DevToolsServer
{
    private int $port;

    public function __construct(int $port = 2728)
    {
        $this->port = $port;
    }

    /**
     * Start the DevTools server.
     */
    public function start(): void
    {
        echo "   DevTools: http://localhost:{$this->port}/__kestrel\n\n";

        // Start a lightweight HTTP server for DevTools
        $cmd = sprintf(
            'php -S localhost:%d "%s"',
            $this->port,
            __DIR__ . '/devtools-router.php'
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
     * Handle an incoming DevTools request.
     */
    public static function handleRequest(): void
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');

        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        header('Content-Type: application/json');

        switch ($uri) {
            case '/__kestrel/info':
                echo json_encode(InspectorProtocol::info(), JSON_PRETTY_PRINT);
                break;

            case '/__kestrel/domains':
                echo json_encode(InspectorProtocol::domains(), JSON_PRETTY_PRINT);
                break;

            case '/__kestrel/command':
                if ($method !== 'POST') {
                    http_response_code(405);
                    echo json_encode(['error' => 'POST required']);
                    break;
                }
                $input = json_decode(file_get_contents('php://input'), true);
                $command = $input['command'] ?? '';
                $params = $input['params'] ?? [];
                $result = InspectorProtocol::handle($command, $params);
                echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                break;

            case '/__kestrel/events':
                self::streamEvents();
                break;

            default:
                // Serve the DevTools web UI
                self::serveWebUi();
                break;
        }
    }

    /**
     * Stream events via Server-Sent Events.
     */
    private static function streamEvents(): void
    {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        while (true) {
            echo ": heartbeat\n\n";
            ob_flush();
            flush();
            sleep(1);
        }
    }

    /**
     * Serve the DevTools web UI.
     */
    private static function serveWebUi(): void
    {
        $html = file_get_contents(__DIR__ . '/devtools-ui.html');
        if ($html) {
            header('Content-Type: text/html');
            echo $html;
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'message' => 'Kestrel DevTools',
                'endpoints' => [
                    'GET  /__kestrel/info' => 'Protocol info',
                    'GET  /__kestrel/domains' => 'List domains',
                    'POST /__kestrel/command' => 'Execute command',
                    'GET  /__kestrel/events' => 'Event stream',
                ],
            ], JSON_PRETTY_PRINT);
        }
    }
}
