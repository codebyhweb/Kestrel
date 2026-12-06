<?php

namespace Vexo\CLI;

use Vexo\Application;
use Vexo\Compiler\ComponentCompiler;

/**
 * Vexo CLI — the `vexo` command.
 * 
 * Principle #10: The CLI should be tiny.
 *   vexo new       — Create a new Vexo project
 *   vexo run       — Start the dev server with hot reload
 *   vexo build     — Compile all components for production
 *   vexo doctor    — Diagnose the project setup
 *   vexo add       — Install a Vexo package
 *   vexo update    — Update Vexo and dependencies
 *   vexo clean     — Clean build artifacts
 *   vexo make:component <name>  — Scaffold a new .vx component
 *   vexo list      — List all components
 */
class VexoCommand
{
    private string $basePath;
    private string $componentsPath;

    public function __construct(string $basePath = null)
    {
        $this->basePath = $basePath ?? getcwd();
        $this->componentsPath = $this->basePath . '/components';
    }

    /**
     * Run the command based on argv.
     */
    public function run(array $argv): void
    {
        $command = $argv[1] ?? 'run';

        switch ($command) {
            case 'new':
                $name = $argv[2] ?? 'my-app';
                $this->newProject($name);
                break;
            case 'run':
                // vexo run [android|ios|windows|linux|macos|web] [--native]
                $platform = null;
                $native = false;
                foreach (array_slice($argv, 2) as $arg) {
                    if ($arg === '--native') {
                        $native = true;
                    } elseif (!str_starts_with($arg, '-')) {
                        $platform = $arg;
                    }
                }
                $this->runDevServer($platform, $native);
                break;

            case 'devices':
                $this->devices();
                break;

            case 'format':
                // vexo format [path] [--check]
                $path = null;
                $check = false;
                foreach (array_slice($argv, 2) as $arg) {
                    if ($arg === '--check') {
                        $check = true;
                    } elseif (!str_starts_with($arg, '-')) {
                        $path = $arg;
                    }
                }
                $this->format($path, $check);
                break;

            case 'emulator':
                // vexo emulator start
                $sub = $argv[2] ?? 'start';
                if ($sub === 'start') {
                    $this->emulator('android');
                } else {
                    echo "Usage: vexo emulator start\n";
                }
                break;

            case 'simulator':
                // vexo simulator start
                $sub = $argv[2] ?? 'start';
                if ($sub === 'start') {
                    $this->emulator('ios');
                } else {
                    echo "Usage: vexo simulator start\n";
                }
                break;

            case 'build':
                $this->build();
                break;
            case 'profile':
                $this->profile();
                break;
            case 'doctor':
                $this->doctor();
                break;

            // ── Vexo Hub Commands ──
            case 'add':
                $package = $argv[2] ?? null;
                if (!$package) {
                    echo "Usage: vexo add <module>\n";
                    echo "       vexo add camera\n";
                    echo "       vexo add maps\n";
                    echo "       vexo add sqlite\n";
                    exit(1);
                }
                $this->hubAdd($package);
                break;

            case 'remove':
                $package = $argv[2] ?? null;
                if (!$package) {
                    echo "Usage: vexo remove <module>\n";
                    exit(1);
                }
                $this->hubRemove($package);
                break;

            case 'search':
                $query = $argv[2] ?? '';
                if (!$query) {
                    echo "Usage: vexo search <query>\n";
                    echo "       vexo search chart\n";
                    echo "       vexo search camera\n";
                    exit(1);
                }
                $this->hubSearch($query);
                break;

            case 'info':
                $module = $argv[2] ?? null;
                if (!$module) {
                    echo "Usage: vexo info <module>\n";
                    exit(1);
                }
                $this->hubInfo($module);
                break;

            case 'publish':
                $this->hubPublish();
                break;

            case 'graph':
                $this->hubGraph();
                break;

            case 'update':
                $this->update();
                break;
            case 'clean':
                $this->clean();
                break;
            case 'platform':
                $sub = $argv[2] ?? 'list';
                $platform = $argv[3] ?? '';
                if ($sub === 'add' && $platform) {
                    $this->platformAdd($platform);
                } elseif ($sub === 'list') {
                    $this->platformList();
                } else {
                    echo "Usage: vexo platform add <android|ios|windows|linux|macos|web>\n";
                }
                break;
            case 'make:component':
                $name = $argv[2] ?? null;
                if (!$name) {
                    echo "Usage: vexo make:component <ComponentName>\n";
                    exit(1);
                }
                $this->makeComponent($name);
                break;
            case 'list':
                $this->listComponents();
                break;
            case 'help':
            default:
                $this->help();
                break;
        }
    }

    /**
     * Create a new Vexo project.
     * 
     *   vexo new todo
     * 
     * Principle #3: Zero Configuration.
     */
    private function newProject(string $name): void
    {
        $path = getcwd() . '/' . $name;

        if (is_dir($path)) {
            echo "⚠  Directory already exists: {$path}\n";
            exit(1);
        }

        echo "⚡ Creating new Vexo project: {$name}\n\n";

        $dirs = [
            "{$path}/pages",
            "{$path}/components/ui",
            "{$path}/services",
            "{$path}/assets",
            "{$path}/.vexo/cache",
        ];

        foreach ($dirs as $dir) {
            mkdir($dir, 0777, true);
            echo "   ✓ Created {$dir}\n";
        }

        file_put_contents("{$path}/composer.json", json_encode([
            'name' => "vexo/{$name}",
            'description' => "A Vexo application",
            'type' => 'project',
            'require' => [
                'php' => '>=8.1',
                'vexo/runtime' => '*',
            ],
            'autoload' => [
                'psr-4' => ['Vexo\\' => 'vexo/src/'],
                'files' => ['vexo/src/helpers.php'],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $yamlContent = "# Vexo Application Manifest\n";
        $yamlContent .= "# One project. One manifest. Every platform.\n\n";
        $yamlContent .= "app:\n";
        $yamlContent .= "  name: {$name}\n";
        $yamlContent .= "  id: com.vexo.{$name}\n";
        $yamlContent .= "  version: 0.1.0\n";
        $yamlContent .= "  build: 1\n\n";
        $yamlContent .= "entry:\n";
        $yamlContent .= "  main: main.vx\n";
        $yamlContent .= "  routes: route.vx\n\n";
        $yamlContent .= "platforms:\n";
        $yamlContent .= "  - web\n\n";
        $yamlContent .= "runtime:\n";
        $yamlContent .= "  hot_reload: true\n";
        $yamlContent .= "  cache: true\n";
        $yamlContent .= "  inspector: true\n";
        $yamlContent .= "  production: false\n\n";
        $yamlContent .= "theme:\n";
        $yamlContent .= "  primary: \"#3B82F6\"\n";
        $yamlContent .= "  dark: false\n";
        $yamlContent .= "  radius: md\n\n";
        $yamlContent .= "modules:\n";
        $yamlContent .= "  http: true\n";
        $yamlContent .= "  storage: true\n";
        $yamlContent .= "  camera: false\n";
        $yamlContent .= "  location: false\n";
        $yamlContent .= "  notifications: false\n";
        file_put_contents("{$path}/vexo.yaml", $yamlContent);

        // Every project is a module
        $moduleYaml = "name: {$name}\nversion: 0.1.0\nauthor: ''\nlevel: community\ndescription: 'A Vexo application'\n\nrequires:\n  vexo: ^1.0\n\npermissions: []\n\nplatforms:\n  - web\n\nentry: main.vx\nroutes: route.vx\n";
        file_put_contents("{$path}/module.yaml", $moduleYaml);
        echo "   ✓ Created module.yaml\n";

        file_put_contents("{$path}/pages/Home.vx", <<<'VEXO'
<?php

use Vexo\Component;

class Home extends Component
{
    public $count = 0;
    public $name = "Vexo";

    public function increment()
    {
        $this->count++;
    }
}

?>

<template>

<div class="container">
    <h1>⚡ {{ $name }}</h1>
    <p>Counter: {{ $count }}</p>
    <button @click="increment">+</button>
</div>

</template>

<style>
.container { padding: 2rem; font-family: system-ui; }
button { padding: 0.5rem 1rem; background: #000; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
</style>
VEXO
        );
        echo "   ✓ Created pages/Home.vx\n";

        file_put_contents("{$path}/route.vx", <<<'PHP'
<?php

use Vexo\App\Router;

Router::add('/', 'Home');
PHP
        );
        echo "   ✓ Created route.vx\n";

        file_put_contents("{$path}/main.vx", <<<'PHP'
<?php

require __DIR__ . '/vendor/autoload.php';

use Vexo\App\Router;
use Vexo\App\Theme;
use Vexo\App\Environment;
use Vexo\App\ErrorHandler;

ErrorHandler::init(true);
Environment::load(__DIR__);

Theme::light([
    'primary' => '#2563EB',
    'danger' => '#EF4444',
]);

require __DIR__ . '/route.vx';

$output = Router::dispatch(
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)
);

$themeCss = Theme::toCss();
echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Vexo</title><style>' . $themeCss . '</style><script src="/assets/vexo.js" defer></script></head><body><div id="vexo-app">' . $output . '</div></body></html>';
PHP
        );
        echo "   ✓ Created main.vx\n";

        file_put_contents("{$path}/.gitignore", "vendor/\n.vexo/\n.DS_Store\n");

        echo "\n🎉 Done! Created {$name}\n\n";
        echo "Next steps:\n";
        echo "  cd {$name}\n";
        echo "  composer install\n";
        echo "  vexo run\n";
    }

    /**
     * Start the development server with hot reload.
     * 
     * vexo run
     */
    private function runDevServer(?string $platform = null, bool $native = false): void
    {
        $port = 2727;
        $devtoolsPort = 2728;
        $livePort = 3000;
        $platform = $platform ?? \Vexo\Native\Bridge\PlatformDetector::current();

        // Initialize Inspector Protocol with all inspectors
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

        // Show DevTools CLI panel
        \Vexo\DevTools\DevToolsCli::header();

        $mode = $native ? 'Native Mode' : 'Live Mode';
        echo "⚡ Vexo dev server starting...\n";
        echo "   Mode:      {$mode}  (target: {$platform})\n";
        echo "   App:       http://localhost:{$port}\n";
        echo "   DevTools:  http://localhost:{$devtoolsPort}/__vexo\n";
        echo "   Vexo Live: http://localhost:{$livePort}/__vexo/live  (RFC-014)\n";
        echo "   Watching:  {$this->basePath}/pages, {$this->basePath}/components\n\n";

        // Build a bundle if none exists, so Vexo Live has something to serve
        $bundlePath = $this->basePath . '/.vexo/app.vxb';
        if (!file_exists($bundlePath)) {
            echo "   🔨 Building initial bundle...\n";
            try {
                $creator = new \Vexo\Compiler\Bundle\BundleCreator($this->basePath, 'development');
                $report = $creator->build();
                $bundlePath = $creator->writeBundle($bundlePath);
            } catch (\Throwable $e) {
                echo "   ⚠ Bundle build skipped: {$e->getMessage()}\n";
                $bundlePath = '';
            }
        }
        \Vexo\DevTools\LiveServer::$bundlePath = $bundlePath;

        // Start Vexo Live Server (bundle streaming + hot swap)
        $liveServer = new \Vexo\DevTools\LiveServer($livePort);
        $liveCmd = sprintf(
            'php -S %s:%d "%s"',
            $liveServer::$host,
            $livePort,
            dirname(__DIR__, 2) . '/src/DevTools/live-router.php'
        );
        $liveProcess = proc_open($liveCmd, [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ], $livePipes);

        $app = new Application(
            pagesPath: $this->basePath . '/pages',
            componentsPath: $this->basePath . '/components'
        );
        $manifest = $app->buildManifest();

        \Vexo\DevTools\DevToolsCli::routeSummary(count($manifest));

        $entryPoint = $this->basePath . '/main.vx';

        // Start DevTools server in background
        $devtoolsCmd = sprintf(
            'php -S localhost:%d "%s"',
            $devtoolsPort,
            dirname(__DIR__, 2) . '/src/DevTools/devtools-router.php'
        );

        $devtoolsProcess = proc_open($devtoolsCmd, [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ], $devtoolsPipes);

        // Start main app server
        $cmd = sprintf(
            'php -S localhost:%d "%s"',
            $port,
            $entryPoint
        );

        echo "   Running:\n";
        echo "     {$cmd}\n\n";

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
     * Compile all components for production.
     * 
     * vexo build
     */
    /**
     * List connected/discovered devices.
     * 
     * vexo devices
     */
    private function devices(): void
    {
        echo "📱 Vexo Devices\n\n";

        $connect = new \Vexo\DevTools\VexoConnect();
        $devices = $connect->discover();

        if (empty($devices)) {
            echo "   No devices found.\n";
            echo "   Start a dev server (vexo run) and connect a device.\n";
            return;
        }

        foreach ($devices as $device) {
            $platform = $device['platform'] ?? '?';
            $name = $device['name'] ?? 'Unknown';
            $address = $device['address'] ?? '?';
            echo "   ✓ {$platform}: {$name}  ({$address})\n";
        }
    }

    /**
     * Start a platform emulator/simulator.
     * 
     * vexo emulator start      → Android Emulator
     * vexo simulator start     → iOS Simulator
     */
    private function emulator(string $platform): void
    {
        echo "🖥  Starting {$platform} emulator/simulator...\n\n";

        $command = match ($platform) {
            'android' => $this->findCommand('emulator')
                ? 'emulator -avd ' . ($this->firstAvd() ?: 'default')
                : 'echo "Android emulator not found. Install via Android Studio or sdkmanager."',
            'ios' => $this->findCommand('xcrun')
                ? 'xcrun simctl boot "iPhone 17" 2>/dev/null || open -a Simulator'
                : 'echo "iOS Simulator requires macOS with Xcode."',
            default => 'echo "No emulator configured for ' . $platform . '."',
        };

        echo "   Running: {$command}\n\n";

        $process = proc_open($command, [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ], $pipes);

        if ($process) {
            $status = proc_get_status($process);
            if ($status['running']) {
                echo "   ✓ {$platform} emulator started.\n";
                echo "   Next: vexo run {$platform}\n";
            }
            proc_close($process);
        }
    }

    /**
     * Check whether a command exists on PATH.
     */
    private function findCommand(string $name): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $result = shell_exec("where {$name} 2>NUL");
        } else {
            $result = shell_exec("which {$name} 2>/dev/null");
        }
        return !empty($result);
    }

    /**
     * Get the first available Android AVD name.
     */
    private function firstAvd(): string
    {
        $out = shell_exec('emulator -list-avds 2>/dev/null');
        if ($out === null) return '';
        $lines = array_filter(array_map('trim', explode("\n", $out)));
        return reset($lines) ?: '';
    }

    /**
     * Format .vx files.
     * 
     *   vexo format            → format the current app (pages/, components/)
     *   vexo format <path>     → format a file or directory
     *   vexo format --check    → report files that need formatting (exit 1)
     */
    private function format(?string $path, bool $check = false): void
    {
        $formatter = new \Vexo\Formatter\VxFormatter();

        if ($path !== null) {
            if (is_file($path)) {
                $this->formatOne($formatter, $path, $check);
                return;
            }
            if (is_dir($path)) {
                $this->formatDir($formatter, $path, $check);
                return;
            }
            echo "⚠  Not found: {$path}\n";
            exit(1);
        }

        // Default: the current app (pages + components)
        $root = getcwd();
        $formatted = 0;
        foreach (['pages', 'components'] as $dir) {
            $appDir = $root . '/' . $dir;
            if (is_dir($appDir)) {
                $result = $this->formatDir($formatter, $appDir, $check);
                $formatted += $result;
            }
        }
        if ($formatted === 0 && !$check) {
            echo "✓ No .vx files needed formatting.\n";
        }
    }

    private function formatOne(\Vexo\Formatter\VxFormatter $f, string $file, bool $check): int
    {
        $name = basename($file);
        $changed = $f->formatFile($file, !$check);

        if ($changed) {
            echo ($check ? "⚠  Would format: {$name}\n" : "✓ Formatted:    {$name}\n");
            return 1;
        }
        echo "   Already clean: {$name}\n";
        return 0;
    }

    private function formatDir(\Vexo\Formatter\VxFormatter $f, string $dir, bool $check): int
    {
        $result = $f->formatDirectory($dir, 'vx', !$check);
        $changed = $result['formatted'];

        if ($result['total'] === 0) {
            echo "   No .vx files in {$dir}\n";
            return 0;
        }

        echo "   {$dir}: {$result['formatted']} formatted, {$result['unchanged']} unchanged\n";
        if ($changed > 0 && $check) {
            echo "   ⚠  {$changed} file(s) would change.\n";
        }
        return $changed;
    }

    private function build(): void
    {
        echo "🔨 Vexo Build\n\n";

        // 1. Generate platform manifests from vexo.yaml
        echo "   📋 Generating platform manifests...\n";
        $manifest = \Vexo\Manifest::load($this->basePath);
        $generator = new \Vexo\Compiler\ManifestGenerator($manifest, $this->basePath);
        $platformFiles = $generator->generateAll();

        foreach ($platformFiles as $platform => $files) {
            echo "   ✓ {$platform}: " . count($files) . " files\n";
            $this->writePlatformFiles($platform, $files);
        }

        // 2. Compile components
        echo "\n   🔨 Compiling components...\n";
        $creator = new \Vexo\Compiler\Bundle\BundleCreator($this->basePath, 'production');
        $report = $creator->build();
        $path = $creator->writeBundle();

        echo $report->render();
        echo "   Output: {$path}\n\n";

        if ($report->success) {
            echo "   Run: vexo run\n";
        }
    }

    /**
     * Write generated platform files to disk.
     */
    private function writePlatformFiles(string $platform, array $files): void
    {
        $platformDir = $this->basePath . '/' . $platform;

        foreach ($files as $filename => $content) {
            $filePath = $platformDir . '/' . $filename;
            $dir = dirname($filePath);

            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            file_put_contents($filePath, $content);
        }
    }

    /**
     * Profile mode — build with performance measurements.
     * 
     *   vexo profile
     */
    private function profile(): void
    {
        echo "📊 Vexo Profile\n\n";

        $creator = new \Vexo\Compiler\Bundle\BundleCreator($this->basePath, 'profile');
        $report = $creator->build();
        $creator->writeBundle($this->basePath . '/.vexo/profile.vxb');

        echo $report->render();

        if ($report->success) {
            echo "   📊 Profile saved to .vexo/profile.vxb\n";
            echo "   Open DevTools for detailed performance analysis.\n";
        }
    }

    /**
     * Diagnose the project setup.
     * 
     * vexo doctor
     */
    private function doctor(): void
    {
        echo "🩺 Vexo Doctor\n\n";

        $checks = [
            'PHP version >= 8.1' => PHP_VERSION_ID >= 80100,
            'Pages directory (pages/) exists' => is_dir($this->basePath . '/pages'),
            'Components directory exists' => is_dir($this->componentsPath),
            'Entry point (main.vx) exists' => file_exists($this->basePath . '/main.vx'),
            'composer.json exists' => file_exists($this->basePath . '/composer.json'),
            'vexo.yaml exists' => file_exists($this->basePath . '/vexo.yaml'),
            '.vx components found' => count(glob($this->componentsPath . '/**/*.vx') ?: []) > 0,
        ];

        $allOk = true;
        foreach ($checks as $check => $result) {
            $icon = $result ? '✓' : '✗';
            $status = $result ? 'OK' : 'FAIL';
            if (!$result) $allOk = false;
            echo "   {$icon} {$check}: {$status}\n";
        }

        if ($allOk) {
            echo "\n   ✅ All checks passed. Your Vexo project looks great!\n";
        } else {
            echo "\n   ⚠  Some checks failed. Run `vexo new` to create a fresh project.\n";
        }
    }

    /**
     * Install a module from Vexo Hub.
     * 
     *   vexo add camera    → "camera is core — already available"
     *   vexo add maps      → composer require vexo/maps
     *   vexo add sqlite    → "sqlite is core — already available"
     */
    private function hubAdd(string $module): void
    {
        echo "📦 Vexo Hub\n\n";
        $result = \Vexo\Hub\HubRegistry::install($module);
        echo "   {$result['message']}\n";
    }

    /**
     * Remove a module.
     * 
     *   vexo remove maps
     */
    private function hubRemove(string $module): void
    {
        echo "🗑  Vexo Hub\n\n";
        $result = \Vexo\Hub\HubRegistry::uninstall($module);
        echo "   {$result['message']}\n";
    }

    /**
     * Search for modules on Vexo Hub.
     * 
     *   vexo search chart
     */
    private function hubSearch(string $query): void
    {
        echo "🔍 Vexo Hub — Searching '{$query}'\n\n";
        $results = \Vexo\Hub\HubRegistry::search($query);

        if (empty($results)) {
            echo "   No results found for '{$query}'.\n";
            return;
        }

        foreach ($results as $r) {
            $status = $r['installed'] ? '📦' : '○';
            echo "   {$status} {$r['name']}\n";
            echo "     {$r['badge']}  v{$r['version']}\n";
            echo "     {$r['description']}\n";
            echo "     Platforms: " . implode(', ', $r['platforms']) . "\n\n";
        }
    }

    /**
     * Get detailed info about a module.
     * 
     *   vexo info firebase
     */
    private function hubInfo(string $module): void
    {
        echo "📖 Vexo Hub — {$module}\n\n";
        $info = \Vexo\Hub\HubRegistry::info($module);

        if ($info === null) {
            echo "   Module '{$module}' not found.\n";
            echo "   Search: vexo search {$module}\n";
            return;
        }

        echo "   Name:        {$info['name']}\n";
        echo "   Version:     {$info['version']}\n";
        echo "   Author:      {$info['author']}\n";
        echo "   Status:      {$info['badge']}\n";
        echo "   Description: {$info['description']}\n";
        echo "   Platforms:   " . implode(', ', $info['platforms']) . "\n";
        echo "   Vexo:        {$info['vexo']}\n";

        if (!empty($info['permissions'])) {
            echo "\n   Permissions:\n";
            foreach ($info['permissions'] as $perm) {
                foreach ($perm as $platform => $p) {
                    echo "     {$platform}: {$p}\n";
                }
            }
        }

        if (!empty($info['dependencies'])) {
            echo "\n   Dependencies:\n";
            foreach ($info['dependencies'] as $dep => $ver) {
                echo "     {$dep}: {$ver}\n";
            }
        }

        echo "\n   " . ($info['installed'] ? '📦 Installed' : '○ Not installed — vexo add ' . $module) . "\n";
    }

    /**
     * Publish module to Vexo Hub.
     * 
     *   vexo publish
     */
    private function hubPublish(): void
    {
        echo "🚀 Vexo Hub — Publish\n\n";
        $result = \Vexo\Hub\HubRegistry::publish($this->basePath);

        if ($result['success']) {
            echo "   {$result['message']}\n";
        } else {
            echo "   {$result['message']}\n";
            if (!empty($result['errors'])) {
                foreach ($result['errors'] as $e) {
                    echo "     ✗ {$e}\n";
                }
            }
        }
    }

    /**
     * Show module dependency graph.
     * 
     *   vexo graph
     */
    private function hubGraph(): void
    {
        echo "🕸  Vexo Hub — Dependency Graph\n\n";
        $graph = \Vexo\Hub\HubRegistry::dumpGraph();

        if (empty($graph['modules'])) {
            echo "   No module dependencies found.\n";
            return;
        }

        $root = $graph['root'] ?? 'app';
        echo "   {$root}\n";

        foreach ($graph['modules'] as $name => $node) {
            if ($name === $root) continue;
            $deps = !empty($node['dependencies']) ? ' [' . implode(', ', array_keys($node['dependencies'])) . ']' : '';
            echo "   ├── {$name} v{$node['version']}{$deps}\n";
        }

        echo "\n   " . count($graph['modules']) . " modules\n";
    }

    /**
     * Update Vexo and all dependencies.
     */
    private function update(): void
    {
        echo "🔄 Updating Vexo and dependencies...\n\n";
        passthru("composer update");
        echo "\n   Done! Vexo is up to date.\n";
    }

    /**
     * Clean build artifacts.
     */
    private function clean(): void
    {
        echo "🧹 Cleaning Vexo build artifacts...\n\n";

        $cacheDir = $this->basePath . '/.vexo';
        if (is_dir($cacheDir)) {
            $this->rmdirRecursive($cacheDir);
            echo "   ✓ Removed .vexo/\n";
        }

        echo "\n   Clean complete.\n";
    }

    /**
     * Scaffold a new component.
     * 
     * vexo make:component Button
     * vexo make:component auth/Login
     */
    private function makeComponent(string $name): void
    {
        $parts = explode('/', $name);
        $componentName = array_pop($parts);
        $subFolder = !empty($parts) ? implode('/', $parts) : '';

        $dir = $this->componentsPath . ($subFolder ? '/' . $subFolder : '');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $path = $dir . '/' . $componentName . '.vx';

        if (file_exists($path)) {
            echo "⚠  Component already exists: {$path}\n";
            exit(1);
        }

        $stub = <<<VEXO
<?php

use Vexo\Component;

class {$componentName} extends Component
{
    public \$count = 0;

    public function increment()
    {
        \$this->count++;
    }
}

?>

<template>

<div class="p-4">

    <h1>{{ \$count }}</h1>

    <button @click="increment">
        Increment
    </button>

</div>

</template>

<style>

.p-4 {
    padding: 1rem;
}

</style>
VEXO;

        file_put_contents($path, $stub);
        echo "✓ Created: {$path}\n";
    }

    /**
     * List all discovered components.
     */
    private function listComponents(): void
    {
        $app = new Application(
            pagesPath: $this->basePath . '/pages',
            componentsPath: $this->basePath . '/components'
        );
        $manifest = $app->buildManifest();

        echo "📦 Vexo Components\n\n";

        if (empty($manifest)) {
            echo "   No components found in: {$this->componentsPath}\n";
            return;
        }

        foreach ($manifest as $name => $info) {
            echo "   {$name}.vx\n";
            echo "     └─ {$info['relative']}\n";
        }

        echo "\n   Total: " . count($manifest) . " components\n";
    }

    /**
     * Recursively remove a directory.
     */
    private function rmdirRecursive(string $dir): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getRealPath());
            } else {
                unlink($item->getRealPath());
            }
        }

        rmdir($dir);
    }

    /**
     * Add a platform to the project.
     * 
     *   vexo platform add android
     *   vexo platform add ios
     *   vexo platform add web
     */
    private function platformAdd(string $platform): void
    {
        $platform = strtolower($platform);
        $valid = ['android', 'ios', 'windows', 'linux', 'macos', 'web'];

        if (!in_array($platform, $valid, true)) {
            echo "⚠ Unknown platform: {$platform}\n";
            echo "   Valid platforms: " . implode(', ', $valid) . "\n";
            return;
        }

        $dir = $this->basePath . '/' . $platform;

        if (is_dir($dir)) {
            echo "✓ Platform '{$platform}' is already initialized.\n";
            return;
        }

        mkdir($dir, 0777, true);

        // Create platform-specific README
        $readme = match ($platform) {
            'android' => "Android native code goes here.\n\nPlace Gradle files, Kotlin/Java source, and AndroidManifest.xml in this directory.",
            'ios' => "iOS native code goes here.\n\nPlace Swift files, Xcode project files, and Info.plist in this directory.",
            'windows' => "Windows native code goes here.\n\nPlace WinUI XAML files and C# source in this directory.",
            'linux' => "Linux native code goes here.\n\nPlace GTK source files and Meson build files in this directory.",
            'macos' => "macOS native code goes here.\n\nPlace Swift files and Xcode project files in this directory.",
            'web' => "Web-specific files go here.\n\nPlace custom HTML shell, PWA manifest, and service workers here.",
        };

        file_put_contents($dir . '/README.md', "# {$platform}\n\n{$readme}\n");

        echo "✓ Added platform: {$platform}\n";
        echo "  {$dir}/\n";
    }

    /**
     * List available and installed platforms.
     */
    private function platformList(): void
    {
        $all = ['android', 'ios', 'windows', 'linux', 'macos', 'web'];
        $installed = [];

        foreach ($all as $p) {
            if (is_dir($this->basePath . '/' . $p)) {
                $installed[] = $p;
            }
        }

        echo "📱 Vexo Platforms\n\n";

        foreach ($all as $p) {
            $status = in_array($p, $installed, true) ? '✓' : '○';
            echo "   {$status} {$p}\n";
        }

        echo "\n   Installed: " . count($installed) . "/" . count($all) . "\n";
        echo "\n   Add a platform: vexo platform add <name>\n";
    }

    /**
     * Show help.
     */
    private function help(): void
    {
        echo <<<HELP
⚡ Vexo CLI

Usage: vexo <command> [options]

── Project ──────────────────────────
  new <name>                   Create a new Vexo project
  run                          Start the development server (dev mode)
  build                        Production build → app.vxb
  profile                      Build with performance measurements
  doctor                       Diagnose the project setup

── Vexo Hub ────────────────────────
  add <module>                 Install a module (camera, maps, sqlite...)
  remove <module>              Remove a module
  search <query>               Search Vexo Hub for modules
  info <module>                Show module details
  publish                      Publish this project as a module
  graph                        Show module dependency graph

── Platform ────────────────────────
  platform add <name>          Add a platform (android/ios/windows/linux/macos/web)
  platform list                List available platforms

── Components ──────────────────────
  make:component <name>        Scaffold a new .vx component
  list                         List all components

── System ──────────────────────────
  update                       Update Vexo and dependencies
  clean                        Clean build artifacts
  help                         Show this help

Examples:
  vexo new todo
  vexo run
  vexo add camera
  vexo add maps
  vexo search chart
  vexo info firebase
  vexo graph
  vexo platform add android
  vexo make:component Button
  vexo publish

HELP;
    }
}
