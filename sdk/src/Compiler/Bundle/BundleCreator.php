<?php

namespace Kestrel\Compiler\Bundle;

use Kestrel\Compiler\Bundle\KestrelBundle;
use Kestrel\Compiler\Cache\CompileCache;
use Kestrel\Engine\KestrelEngine;

/**
 * Bundle Creator — compiles .vx files into .vxb bundles.
 * 
 *   .vx  →  BundleCreator  →  app.vxb
 * 
 * Handles discovery, compilation, asset pipeline, dependency graph,
 * incremental compilation, and tree shaking.
 */
class BundleCreator
{
    private string $projectPath;
    private KestrelEngine $engine;
    private CompileCache $cache;
    private KestrelBundle $bundle;

    /** Build mode: 'development', 'profile', 'production' */
    private string $mode = 'development';

    /** Compilation errors (non-fatal) */
    private array $errors = [];

    /** Compilation warnings */
    private array $warnings = [];

    /** Performance timings */
    private array $timings = [];

    public function __construct(string $projectPath, string $mode = 'development')
    {
        $this->projectPath = $projectPath;
        $this->mode = $mode;
        $this->engine = new KestrelEngine();
        $this->cache = new CompileCache($projectPath . '/.kestrel/cache');
        $this->bundle = new KestrelBundle();
    }

    /**
     * Build the complete bundle.
     * 
     * Stages:
     *   1. Discovery — find all .vx files and assets
     *   2. Validation — check for errors before compiling
     *   3. Compilation — compile each component
     *   4. Optimization — tree shake, minify
     *   5. Asset Pipeline — process images, fonts, etc.
     *   6. Bundle — create the .vxb file
     */
    public function build(): BuildReport
    {
        $start = microtime(true);

        // Stage 1: Discovery
        $t1 = microtime(true);
        $components = $this->discover();
        $this->timings['discovery'] = (microtime(true) - $t1) * 1000;

        // Stage 2: Validation
        $t2 = microtime(true);
        $this->validate($components);
        $this->timings['validation'] = (microtime(true) - $t2) * 1000;

        // Stage 3: Compilation
        $t3 = microtime(true);
        $compiled = $this->compileAll($components);
        $this->timings['compilation'] = (microtime(true) - $t3) * 1000;

        // Stage 4: Optimization / Tree Shaking
        $t4 = microtime(true);
        if ($this->mode === 'production') {
            $compiled = $this->optimize($compiled);
        }
        $this->timings['optimization'] = (microtime(true) - $t4) * 1000;

        // Stage 5: Asset Pipeline
        $t5 = microtime(true);
        $this->processAssets();
        $this->timings['assets'] = (microtime(true) - $t5) * 1000;

        // Stage 6: Finalize Bundle
        $this->bundle->metadata = [
            'mode' => $this->mode,
            'project' => basename($this->projectPath),
            'builtAt' => date('c'),
            'kestrelVersion' => '1.0.0',
        ];

        $totalTime = (microtime(true) - $start) * 1000;
        $this->timings['total'] = $totalTime;

        return new BuildReport(
            success: empty($this->errors),
            bundle: $this->bundle,
            errors: $this->errors,
            warnings: $this->warnings,
            timings: $this->timings,
            mode: $this->mode,
        );
    }

    /**
     * Stage 1: Discover all .vx files and assets.
     */
    private function discover(): array
    {
        $components = [];
        $directories = [
            $this->projectPath . '/pages',
            $this->projectPath . '/components',
        ];

        foreach ($directories as $dir) {
            if (!is_dir($dir)) continue;

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'vx') continue;

                $relativePath = $iterator->getSubPathname();
                $name = pathinfo($relativePath, PATHINFO_FILENAME);
                $path = $file->getRealPath();

                // Check cache for incremental compilation
                $hash = md5_file($path);
                $cached = $this->cache->get($name);

                $components[$name] = [
                    'name' => $name,
                    'path' => $path,
                    'relative' => $relativePath,
                    'hash' => $hash,
                    'needsRecompile' => $cached === null || $cached['hash'] !== $hash,
                ];
            }
        }

        // Also discover main.vx and route.vx
        foreach (['main.vx', 'route.vx'] as $file) {
            $path = $this->projectPath . '/' . $file;
            if (file_exists($path)) {
                $name = pathinfo($file, PATHINFO_FILENAME);
                $components[$name] = [
                    'name' => $name,
                    'path' => $path,
                    'relative' => $file,
                    'hash' => md5_file($path),
                    'needsRecompile' => true,
                ];
            }
        }

        return $components;
    }

    /**
     * Stage 2: Validate components before compiling.
     */
    private function validate(array $components): void
    {
        foreach ($components as $name => $info) {
            $content = file_get_contents($info['path']);

            // Check for basic structure
            if (!str_contains($content, '<template>') && !str_contains($content, '<?php')) {
                $this->errors[] = [
                    'component' => $name,
                    'type' => 'error',
                    'message' => "{$name}.vx has no PHP or template section.",
                ];
            }
        }
    }

    /**
     * Stage 3: Compile all components (incremental).
     */
    private function compileAll(array $components): array
    {
        $compiled = [];
        $skipped = 0;

        foreach ($components as $name => $info) {
            if (!$info['needsRecompile']) {
                // Use cached version
                $cached = $this->cache->get($name);
                $compiled[$name] = $cached['data'];
                $skipped++;
                continue;
            }

            try {
                $doc = $this->engine->compile($info['path']);
                $compiled[$name] = [
                    'name' => $name,
                    'path' => $info['path'],
                    'ir' => $doc->toArray(),
                    'styles' => $doc->rawStyles,
                    'dependencies' => $this->findDependencies($doc->phpCode),
                ];

                // Cache the compiled result
                $this->cache->put($name, [
                    'hash' => $info['hash'],
                    'data' => $compiled[$name],
                ]);

                // Add to bundle
                $this->bundle->addComponent($name, $compiled[$name]);

                // Track source hashes for incremental
                $this->bundle->sourceHashes[$info['path']] = $info['hash'];
            } catch (\Throwable $e) {
                // Error recovery: compile everything else
                $this->errors[] = [
                    'component' => $name,
                    'type' => 'error',
                    'message' => "{$name}.vx: {$e->getMessage()}",
                ];
            }
        }

        // Build dependency graph
        foreach ($compiled as $name => $data) {
            foreach ($data['dependencies'] as $dep) {
                $this->bundle->addDependency($name, $dep);
            }
        }

        return $compiled;
    }

    /**
     * Stage 4: Optimize / Tree shake.
     */
    private function optimize(array $compiled): array
    {
        // Find unused components
        $used = ['main', 'route']; // Entry points are always used
        $queue = $used;

        while (!empty($queue)) {
            $current = array_shift($queue);
            $deps = $this->bundle->dependencyGraph[$current] ?? [];
            foreach ($deps as $dep) {
                if (!in_array($dep, $used, true)) {
                    $used[] = $dep;
                    $queue[] = $dep;
                }
            }
        }

        // Remove unused components
        $optimized = [];
        foreach ($compiled as $name => $data) {
            if (in_array($name, $used, true)) {
                $optimized[$name] = $data;
            } else {
                $this->warnings[] = "Tree-shook unused component: {$name}.vx";
            }
        }

        // Rebuild bundle with only used components
        $this->bundle->components = [];
        foreach ($optimized as $name => $data) {
            $this->bundle->addComponent($name, $data);
        }

        // Minify styles in production
        if ($this->mode === 'production') {
            $this->bundle->styles = $this->minifyCss($this->bundle->styles);
        }

        return $optimized;
    }

    /**
     * Stage 5: Process assets.
     */
    private function processAssets(): void
    {
        $assetsDir = $this->projectPath . '/assets';
        if (!is_dir($assetsDir)) return;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($assetsDir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $relative = $iterator->getSubPathname();
            $content = file_get_contents($file->getRealPath());

            // Warn about large assets
            $size = strlen($content);
            if ($size > 1024 * 1024 && $this->mode === 'production') {
                $this->warnings[] = "⚠  {$relative} is {$this->formatBytes($size)}. Consider optimizing.";
            }

            $this->bundle->addAsset($relative, $content);
        }
    }

    /**
     * Write the .vxb bundle to disk.
     */
    public function writeBundle(string $outputPath = null): string
    {
        $path = $outputPath ?? $this->projectPath . '/.kestrel/app.vxb';
        $this->bundle->write($path);
        $this->cache->write();
        return $path;
    }

    /**
     * Find component dependencies from PHP code.
     */
    private function findDependencies(string $phpCode): array
    {
        $deps = [];
        preg_match_all('/use\s+(\w+);/', $phpCode, $matches);
        foreach ($matches[1] as $use) {
            // Only track capitalized names (component imports)
            if (ctype_upper($use[0])) {
                $deps[] = $use;
            }
        }
        return $deps;
    }

    /**
     * Minify CSS.
     */
    private function minifyCss(string $css): string
    {
        // Remove comments
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        // Remove whitespace
        $css = preg_replace('/\s+/', ' ', $css);
        $css = preg_replace('/\s*([{}:;,])\s*/', '$1', $css);
        return trim($css);
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 1) . $units[$i];
    }
}
