<?php

/**
 * Kestrel DevTools Router.
 * 
 * Routes DevTools API requests to the Inspector Protocol handlers.
 * Started automatically by kestrel run on port 2728.
 * 
 *   GET  /__kestrel/info    → Protocol info
 *   POST /__kestrel/command → Execute a command
 *   GET  /__kestrel/events  → SSE event stream
 */

// Resolve the framework autoloader if not already loaded (no composer required).
if (!class_exists(\Kestrel\DevTools\DevToolsServer::class, false)) {
    $composerAutoload = __DIR__ . '/../../../../vendor/autoload.php';
    if (file_exists($composerAutoload)) {
        require $composerAutoload;
    } else {
        spl_autoload_register(function (string $class): void {
            $prefix = 'Kestrel\\';
            $baseDir = dirname(__DIR__, 2) . '/src/';
            if (str_starts_with($class, $prefix)) {
                $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (file_exists($file)) {
                    require $file;
                }
            }
        });
        require_once dirname(__DIR__, 2) . '/src/helpers.php';
    }
}

// Initialize all inspectors
\Kestrel\DevTools\InspectorProtocol::register('components', new \Kestrel\DevTools\ComponentInspector());
\Kestrel\DevTools\InspectorProtocol::register('state', new \Kestrel\DevTools\StateInspector());
\Kestrel\DevTools\InspectorProtocol::register('navigation', new \Kestrel\DevTools\NavigationInspector());
\Kestrel\DevTools\InspectorProtocol::register('network', new \Kestrel\DevTools\ApiInspector());
\Kestrel\DevTools\InspectorProtocol::register('performance', new \Kestrel\DevTools\PerformanceMonitor());
\Kestrel\DevTools\InspectorProtocol::register('logs', new \Kestrel\DevTools\Logger());
\Kestrel\DevTools\InspectorProtocol::register('storage', new \Kestrel\DevTools\StorageInspector());
\Kestrel\DevTools\InspectorProtocol::register('theme', new \Kestrel\DevTools\ThemeEditor());
\Kestrel\DevTools\InspectorProtocol::register('device', new \Kestrel\DevTools\DeviceSimulator());
\Kestrel\DevTools\InspectorProtocol::register('timetravel', new \Kestrel\DevTools\TimeTravelDebugger());

\Kestrel\DevTools\DevToolsServer::handleRequest();
