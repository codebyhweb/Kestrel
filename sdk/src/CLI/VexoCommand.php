<?php

namespace Kestrel\CLI;

use Kestrel\Application;
use Kestrel\Compiler\ComponentCompiler;

/**
 * Kestrel CLI — the `kestrel` command.
 * 
 * Principle #10: The CLI should be tiny.
 *   kestrel new       — Create a new Kestrel project
 *   kestrel run       — Start the dev server with hot reload
 *   kestrel build     — Compile all components for production
 *   kestrel doctor    — Diagnose the project setup
 *   kestrel add       — Install a Kestrel package
 *   kestrel update    — Update Kestrel and dependencies
 *   kestrel clean     — Clean build artifacts
 *   kestrel make:component <name>  — Scaffold a new .vx component
 *   kestrel list      — List all components
 */
class KestrelCommand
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
                // kestrel run [android|ios|windows|linux|macos|web] [--native]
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
                // kestrel format [path] [--check]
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
                // kestrel emulator start
                $sub = $argv[2] ?? 'start';
                if ($sub === 'start') {
                    $this->emulator('android');
                } else {
                    echo "Usage: kestrel emulator start\n";
                }
                break;

            case 'simulator':
                // kestrel simulator start
                $sub = $argv[2] ?? 'start';
                if ($sub === 'start') {
                    $this->emulator('ios');
                } else {
                    echo "Usage: kestrel simulator start\n";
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

            // ── Kestrel Hub Commands ──
            case 'add':
                $package = $argv[2] ?? null;
                if (!$package) {
                    echo "Usage: kestrel add <module>\n";
                    echo "       kestrel add camera\n";
                    echo "       kestrel add maps\n";
                    echo "       kestrel add sqlite\n";
                    exit(1);
                }
                $this->hubAdd($package);
                break;

            case 'remove':
                $package = $argv[2] ?? null;
                if (!$package) {
                    echo "Usage: kestrel remove <module>\n";
                    exit(1);
                }
                $this->hubRemove($package);
                break;

            case 'search':
                $query = $argv[2] ?? '';
                if (!$query) {
                    echo "Usage: kestrel search <query>\n";
                    echo "       kestrel search chart\n";
                    echo "       kestrel search camera\n";
                    exit(1);
                }
                $this->hubSearch($query);
                break;

            case 'info':
                $module = $argv[2] ?? null;
                if (!$module) {
                    echo "Usage: kestrel info <module>\n";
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
                    echo "Usage: kestrel platform add <android|ios|windows|linux|macos|web>\n";
                }
                break;
            case 'make:component':
                $name = $argv[2] ?? null;
                if (!$name) {
                    echo "Usage: kestrel make:component <ComponentName>\n";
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
     * Create a new Kestrel project.
     * 
     *   kestrel new todo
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

        echo "⚡ Creating new Kestrel project: {$name}\n\n";

        $dirs = [
            "{$path}/pages",
            "{$path}/components/ui",
            "{$path}/services",
            "{$path}/assets",
            "{$path}/.kestrel/cache",
        ];

        foreach ($dirs as $dir) {
            mkdir($dir, 0777, true);
            echo "   ✓ Created {$dir}\n";
        }

        file_put_contents("{$path}/composer.json", json_encode([
            'name' => "kestrel/{$name}",
            'description' => "A Kestrel application",
            'type' => 'project',
            'require' => [
                'php' => '>=8.1',
                'kestrel/runtime' => '*',
            ],
            'autoload' => [
                'psr-4' => ['Kestrel\\' => 'kestrel/src/'],
                'files' => ['kestrel/src/helpers.php'],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $yamlContent = "# Kestrel Application Manifest\n";
        $yamlContent .= "# One project. One manifest. Every platform.\n\n";
        $yamlContent .= "app:\n";
        $yamlContent .= "  name: {$name}\n";
        $yamlContent .= "  id: com.kestrel.{$name}\n";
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
        file_put_contents("{$path}/kestrel.yaml", $yamlContent);

        // Every project is a module
        $moduleYaml = "name: {$name}\nversion: 0.1.0\nauthor: ''\nlevel: community\ndescription: 'A Kestrel application'\n\nrequires:\n  kestrel: ^1.0\n\npermissions: []\n\nplatforms:\n  - web\n\nentry: main.vx\nroutes: route.vx\n";
        file_put_contents("{$path}/module.yaml", $moduleYaml);
        echo "   ✓ Created module.yaml\n";

        file_put_contents("{$path}/pages/Home.vx", <<<'VEXO'
<?php

use Kestrel\Component;

class Home extends Component
{
    public $count = 0;
    public $name = "Kestrel";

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

use Kestrel\App\Router;

Router::add('/', 'Home');
PHP
        );
        echo "   ✓ Created route.vx\n";

        file_put_contents("{$path}/main.vx", <<<'PHP'
<?php

require __DIR__ . '/vendor/autoload.php';

use Kestrel\App\Router;
use Kestrel\App\Theme;
use Kestrel\App\Environment;
use Kestrel\App\ErrorHandler;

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
echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Kestrel</title><style>' . $themeCss . '</style><script src="/assets/kestrel.js" defer></script></head><body><div id="kestrel-app">' . $output . '</div></body></html>';
PHP
        );
        echo "   ✓ Created main.vx\n";

        file_put_contents("{$path}/.gitignore", "vendor/\n.kestrel/\n.DS_Store\n");

        echo "\n🎉 Done! Created {$name}\n\n";
        echo "Next steps:\n";
        echo "  cd {$name}\n";
        echo "  composer install\n";
        echo "  kestrel run\n";
    }

    /**
     * Start the development server with hot reload.
     * 
     * kestrel run
     */
    private function runDevServer(?string $platform = null, bool $native = false): void
    {
        $port = 2727;
        $devtoolsPort = 2728;
        $livePort = 3000;
        $platform = $platform ?? \Kestrel\Native\Bridge\PlatformDetector::current();

        // Initialize Inspector Protocol with all inspectors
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

        // Show DevTools CLI panel
        \Kestrel\DevTools\DevToolsCli::header();

        $mode = $native ? 'Native Mode' : 'Live Mode';
        echo "⚡ Kestrel dev server starting...\n";
        echo "   Mode:      {$mode}  (target: {$platform})\n";
        echo "   App:       http://localhost:{$port}\n";
        echo "   DevTools:  http://localhost:{$devtoolsPort}/__kestrel\n";
        echo "   Kestrel Live: http://localhost:{$livePort}/__kestrel/live  (RFC-014)\n";
        echo "   Watching:  {$this->basePath}/pages, {$this->basePath}/components\n\n";

        // Build a bundle if none exists, so Kestrel Live has something to serve
        $bundlePath = $this->basePath . '/.kestrel/app.vxb';
        if (!file_exists($bundlePath)) {
            echo "   🔨 Building initial bundle...\n";
            try {
                $creator = new \Kestrel\Compiler\Bundle\BundleCreator($this->basePath, 'development');
                $report = $creator->build();
                $bundlePath = $creator->writeBundle($bundlePath);
            } catch (\Throwable $e) {
                echo "   ⚠ Bundle build skipped: {$e->getMessage()}\n";
                $bundlePath = '';
            }
        }
        \Kestrel\DevTools\LiveServer::$bundlePath = $bundlePath;

        // Start Kestrel Live Server (bundle streaming + hot swap)
        $liveServer = new \Kestrel\DevTools\LiveServer($livePort);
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

        \Kestrel\DevTools\DevToolsCli::routeSummary(count($manifest));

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
     * kestrel build
     */
    /**
     * List connected/discovered devices.
     * 
     * kestrel devices
     */
    private function devices(): void
    {
        echo "📱 Kestrel Devices\n\n";

        $connect = new \Kestrel\DevTools\KestrelConnect();
        $devices = $connect->discover();

        if (empty($devices)) {
            echo "   No devices found.\n";
            echo "   Start a dev server (kestrel run) and connect a device.\n";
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
     * kestrel emulator start      → Android Emulator
     * kestrel simulator start     → iOS Simulator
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
                echo "   Next: kestrel run {$platform}\n";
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
     *   kestrel format            → format the current app (pages/, components/)
     *   kestrel format <path>     → format a file or directory
     *   kestrel format --check    → report files that need formatting (exit 1)
     */
    private function format(?string $path, bool $check = false): void
    {
        $formatter = new \Kestrel\Formatter\VxFormatter();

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

    private function formatOne(\Kestrel\Formatter\VxFormatter $f, string $file, bool $check): int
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

    private function formatDir(\Kestrel\Formatter\VxFormatter $f, string $dir, bool $check): int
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
        echo "🔨 Kestrel Build\n\n";

        // 1. Generate platform manifests from kestrel.yaml
        echo "   📋 Generating platform manifests...\n";
        $manifest = \Kestrel\Manifest::load($this->basePath);
        $generator = new \Kestrel\Compiler\ManifestGenerator($manifest, $this->basePath);
        $platformFiles = $generator->generateAll();

        foreach ($platformFiles as $platform => $files) {
            echo "   ✓ {$platform}: " . count($files) . " files\n";
            $this->writePlatformFiles($platform, $files);
        }

        // 2. Compile components
        echo "\n   🔨 Compiling components...\n";
        $creator = new \Kestrel\Compiler\Bundle\BundleCreator($this->basePath, 'production');
        $report = $creator->build();
        $path = $creator->writeBundle();

        echo $report->render();
        echo "   Output: {$path}\n\n";

        if ($report->success) {
            echo "   Run: kestrel run\n";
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
     *   kestrel profile
     */
    private function profile(): void
    {
        echo "📊 Kestrel Profile\n\n";

        $creator = new \Kestrel\Compiler\Bundle\BundleCreator($this->basePath, 'profile');
        $report = $creator->build();
        $creator->writeBundle($this->basePath . '/.kestrel/profile.vxb');

        echo $report->render();

        if ($report->success) {
            echo "   📊 Profile saved to .kestrel/profile.vxb\n";
            echo "   Open DevTools for detailed performance analysis.\n";
        }
    }

    /**
     * Diagnose the project setup.
     * 
     * kestrel doctor
     */
    private function doctor(): void
    {
        echo "🩺 Kestrel Doctor\n\n";

        $checks = [
            'PHP version >= 8.1' => PHP_VERSION_ID >= 80100,
            'Pages directory (pages/) exists' => is_dir($this->basePath . '/pages'),
            'Components directory exists' => is_dir($this->componentsPath),
            'Entry point (main.vx) exists' => file_exists($this->basePath . '/main.vx'),
            'composer.json exists' => file_exists($this->basePath . '/composer.json'),
            'kestrel.yaml exists' => file_exists($this->basePath . '/kestrel.yaml'),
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
            echo "\n   ✅ All checks passed. Your Kestrel project looks great!\n";
        } else {
            echo "\n   ⚠  Some checks failed. Run `kestrel new` to create a fresh project.\n";
        }
    }

    /**
     * Install a module from Kestrel Hub.
     * 
     *   kestrel add camera    → "camera is core — already available"
     *   kestrel add maps      → composer require kestrel/maps
     *   kestrel add sqlite    → "sqlite is core — already available"
     */
    private function hubAdd(string $module): void
    {
        echo "📦 Kestrel Hub\n\n";
        $result = \Kestrel\Hub\HubRegistry::install($module);
        echo "   {$result['message']}\n";
    }

    /**
     * Remove a module.
     * 
     *   kestrel remove maps
     */
    private function hubRemove(string $module): void
    {
        echo "🗑  Kestrel Hub\n\n";
        $result = \Kestrel\Hub\HubRegistry::uninstall($module);
        echo "   {$result['message']}\n";
    }

    /**
     * Search for modules on Kestrel Hub.
     * 
     *   kestrel search chart
     */
    private function hubSearch(string $query): void
    {
        echo "🔍 Kestrel Hub — Searching '{$query}'\n\n";
        $results = \Kestrel\Hub\HubRegistry::search($query);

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
     *   kestrel info firebase
     */
    private function hubInfo(string $module): void
    {
        echo "📖 Kestrel Hub — {$module}\n\n";
        $info = \Kestrel\Hub\HubRegistry::info($module);

        if ($info === null) {
            echo "   Module '{$module}' not found.\n";
            echo "   Search: kestrel search {$module}\n";
            return;
        }

        echo "   Name:        {$info['name']}\n";
        echo "   Version:     {$info['version']}\n";
        echo "   Author:      {$info['author']}\n";
        echo "   Status:      {$info['badge']}\n";
        echo "   Description: {$info['description']}\n";
        echo "   Platforms:   " . implode(', ', $info['platforms']) . "\n";
        echo "   Kestrel:        {$info['kestrel']}\n";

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

        echo "\n   " . ($info['installed'] ? '📦 Installed' : '○ Not installed — kestrel add ' . $module) . "\n";
    }

    /**
     * Publish module to Kestrel Hub.
     * 
     *   kestrel publish
     */
    private function hubPublish(): void
    {
        echo "🚀 Kestrel Hub — Publish\n\n";
        $result = \Kestrel\Hub\HubRegistry::publish($this->basePath);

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
     *   kestrel graph
     */
    private function hubGraph(): void
    {
        echo "🕸  Kestrel Hub — Dependency Graph\n\n";
        $graph = \Kestrel\Hub\HubRegistry::dumpGraph();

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
     * Update Kestrel and all dependencies.
     */
    private function update(): void
    {
        echo "🔄 Updating Kestrel and dependencies...\n\n";
        passthru("composer update");
        echo "\n   Done! Kestrel is up to date.\n";
    }

    /**
     * Clean build artifacts.
     */
    private function clean(): void
    {
        echo "🧹 Cleaning Kestrel build artifacts...\n\n";

        $cacheDir = $this->basePath . '/.kestrel';
        if (is_dir($cacheDir)) {
            $this->rmdirRecursive($cacheDir);
            echo "   ✓ Removed .kestrel/\n";
        }

        echo "\n   Clean complete.\n";
    }

    /**
     * Scaffold a new component.
     * 
     * kestrel make:component Button
     * kestrel make:component auth/Login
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

use Kestrel\Component;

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

        echo "📦 Kestrel Components\n\n";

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
     *   kestrel platform add android
     *   kestrel platform add ios
     *   kestrel platform add web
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

        echo "📱 Kestrel Platforms\n\n";

        foreach ($all as $p) {
            $status = in_array($p, $installed, true) ? '✓' : '○';
            echo "   {$status} {$p}\n";
        }

        echo "\n   Installed: " . count($installed) . "/" . count($all) . "\n";
        echo "\n   Add a platform: kestrel platform add <name>\n";
    }

    /**
     * Show help.
     */
    private function help(): void
    {
        echo <<<HELP
⚡ Kestrel CLI

Usage: kestrel <command> [options]

── Project ──────────────────────────
  new <name>                   Create a new Kestrel project
  run                          Start the development server (dev mode)
  build                        Production build → app.vxb
  profile                      Build with performance measurements
  doctor                       Diagnose the project setup

── Kestrel Hub ────────────────────────
  add <module>                 Install a module (camera, maps, sqlite...)
  remove <module>              Remove a module
  search <query>               Search Kestrel Hub for modules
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
  update                       Update Kestrel and dependencies
  clean                        Clean build artifacts
  help                         Show this help

Examples:
  kestrel new todo
  kestrel run
  kestrel add camera
  kestrel add maps
  kestrel search chart
  kestrel info firebase
  kestrel graph
  kestrel platform add android
  kestrel make:component Button
  kestrel publish

HELP;
    }
}
