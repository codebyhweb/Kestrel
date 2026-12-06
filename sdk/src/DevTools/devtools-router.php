<?php

/**
 * Vexo DevTools Router.
 * 
 * Routes DevTools API requests to the Inspector Protocol handlers.
 * Started automatically by vexo run on port 2728.
 * 
 *   GET  /__vexo/info    → Protocol info
 *   POST /__vexo/command → Execute a command
 *   GET  /__vexo/events  → SSE event stream
 */

// Resolve the framework autoloader if not already loaded (no composer required).
if (!class_exists(\Vexo\DevTools\DevToolsServer::class, false)) {
    $composerAutoload = __DIR__ . '/../../../../vendor/autoload.php';
    if (file_exists($composerAutoload)) {
        require $composerAutoload;
    } else {
        spl_autoload_register(function (string $class): void {
            $prefix = 'Vexo\\';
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
\Vexo\DevTools\InspectorProtocol::register('components', new \Vexo\DevTools\ComponentInspector());
\Vexo\DevTools\InspectorProtocol::register('state', new \Vexo\DevTools\StateInspector());
\Vexo\DevTools\InspectorProtocol::register('navigation', new \Vexo\DevTools\NavigationInspector());
\Vexo\DevTools\InspectorProtocol::register('network', new \Vexo\DevTools\ApiInspector());
\Vexo\DevTools\InspectorProtocol::register('performance', new \Vexo\DevTools\PerformanceMonitor());
\Vexo\DevTools\InspectorProtocol::register('logs', new \Vexo\DevTools\Logger());
\Vexo\DevTools\InspectorProtocol::register('storage', new \Vexo\DevTools\StorageInspector());
\Vexo\DevTools\InspectorProtocol::register('theme', new \Vexo\DevTools\ThemeEditor());
\Vexo\DevTools\InspectorProtocol::register('device', new \Vexo\DevTools\DeviceSimulator());
\Vexo\DevTools\InspectorProtocol::register('timetravel', new \Vexo\DevTools\TimeTravelDebugger());

\Vexo\DevTools\DevToolsServer::handleRequest();
