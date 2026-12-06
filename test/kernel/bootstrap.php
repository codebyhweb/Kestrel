<?php

/**
 * Test bootstrap — minimal PSR-4 autoloader for the Kestrel framework.
 * 
 * Used by the Kernel test scripts so they can run without composer.
 * (The framework itself has zero runtime dependencies.)
 */

spl_autoload_register(function (string $class): void {
    // PSR-4: Kestrel\ → sdk/src/
    $prefix = 'Kestrel\\';
    $baseDir = __DIR__ . '/../../sdk/src/';

    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});

// Global helpers
require_once __DIR__ . '/../../sdk/src/helpers.php';
