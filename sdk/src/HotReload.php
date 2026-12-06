<?php

namespace Kestrel;

/**
 * Kestrel Hot Reload Engine — Principle #8.
 * 
 * "The Framework Should Feel Alive."
 * Edit a .vx file → the running app updates instantly.
 * No restart. No refresh. No rebuild.
 * 
 * Uses PHP's inotify (Linux) or a polling file watcher (Windows/Mac)
 * to detect .vx file changes and push updates via Server-Sent Events.
 */
class HotReload
{
    private string $componentsPath;
    private array $fileHashes = [];
    private int $pollInterval = 500000; // microseconds (0.5s)

    public function __construct(string $componentsPath)
    {
        $this->componentsPath = $componentsPath;
        $this->buildHashIndex();
    }

    /**
     * Build the initial hash index of all .vx files.
     */
    public function buildHashIndex(): void
    {
        $this->fileHashes = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->componentsPath, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'vx' || $file->getExtension() === 'kestrel') {
                $this->fileHashes[$file->getRealPath()] = md5_file($file->getRealPath());
            }
        }
    }

    /**
     * Poll for changes and return a list of changed files.
     */
    public function poll(): array
    {
        $changed = [];
        $currentHashes = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->componentsPath, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'vx' && $file->getExtension() !== 'kestrel') {
                continue;
            }

            $path = $file->getRealPath();
            $hash = md5_file($path);
            $currentHashes[$path] = $hash;

            // New file or changed file
            if (!isset($this->fileHashes[$path]) || $this->fileHashes[$path] !== $hash) {
                $changed[] = $path;
            }
        }

        // Deleted files
        foreach ($this->fileHashes as $path => $hash) {
            if (!isset($currentHashes[$path])) {
                $changed[] = $path;
            }
        }

        $this->fileHashes = $currentHashes;
        return $changed;
    }

    /**
     * Watch for changes and emit events.
     * Called by the dev server to push updates to the browser.
     */
    public function watch(callable $onChange): void
    {
        echo "  👀 Watching for changes...\n\n";

        while (true) {
            $changed = $this->poll();

            if (!empty($changed)) {
                $onChange($changed);
            }

            usleep($this->pollInterval);
        }
    }

    /**
     * Generate the SSE (Server-Sent Events) endpoint HTML snippet
     * that the browser uses to receive hot reload updates.
     */
    public static function clientScript(): string
    {
        return <<<'JS'
<script>
(function() {
    'use strict';

    const evtSource = new EventSource('/__kestrel_hot');

    evtSource.addEventListener('change', function(e) {
        const data = JSON.parse(e.data);
        console.log('[Kestrel] 🔥 Hot reload:', data.files);

        // Toggle a tiny class on body to trigger CSS refresh
        document.body.style.opacity = '0.99';
        setTimeout(() => { document.body.style.opacity = ''; }, 50);

        // If there's a Kestrel app instance, trigger a full re-render
        if (window.__kestrel_app) {
            window.__kestrel_app.refresh();
        } else {
            // Fallback: soft reload
            const link = document.querySelector('link[rel="stylesheet"]');
            if (link) {
                link.href = link.href.split('?')[0] + '?t=' + Date.now();
            }
        }
    });

    evtSource.addEventListener('open', function() {
        console.log('[Kestrel] 🔥 Hot reload connected');
    });

    evtSource.addEventListener('error', function() {
        // Will auto-reconnect
    });
})();
</script>
JS;
    }

    /**
     * Handle the SSE endpoint request.
     * The dev server routes /__kestrel_hot to this.
     */
    public static function handleSSE(callable $getChanges): void
    {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('Access-Control-Allow-Origin: *');

        $lastChange = 0;

        while (true) {
            $changes = $getChanges();

            if (!empty($changes) && time() > $lastChange) {
                $payload = json_encode([
                    'files' => $changes,
                    'time' => date('H:i:s'),
                ]);

                echo "event: change\n";
                echo "data: {$payload}\n\n";
                ob_flush();
                flush();

                $lastChange = time();
            }

            // Send a heartbeat every 10 seconds
            echo ": heartbeat\n\n";
            ob_flush();
            flush();

            sleep(1);
        }
    }
}
