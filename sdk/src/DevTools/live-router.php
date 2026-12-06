<?php

/**
 * Kestrel Live Server router (RFC-014).
 * 
 * Runs under: php -S localhost:3000 kestrel/src/DevTools/live-router.php
 * Handles device pairing, bundle streaming, hot-swap patches (SSE).
 */

// Resolve the framework autoloader if not already loaded.
// When started via the CLI the autoloader is already present.
if (!class_exists(\Kestrel\DevTools\LiveServer::class, false)) {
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

\Kestrel\DevTools\LiveServer::handleRequest();
