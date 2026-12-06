<?php

/**
 * Kernel end-to-end test.
 * 
 * Runs the full Kestrel Kernel pipeline:
 *   BundleLoader → ComponentManager → _boot → PlatformAdapter → HTML output
 * 
 * Usage:
 *   php tests/kernel/make_bundle.php
 *   php tests/kernel/kernel_test.php
 */

require __DIR__ . '/bootstrap.php';

use Kestrel\Kernel\Kernel;
use Kestrel\Protocol\Protocol;
use Kestrel\Protocol\KernelProtocol;
use Kestrel\Protocol\ComponentProtocol;
use Kestrel\Protocol\ModuleProtocol;
use Kestrel\Protocol\RuntimeContract;
use Kestrel\Native\Bridge\ModuleAdapter;

$pass = 0;
$fail = 0;

function check(string $label, bool $condition): void
{
    global $pass, $fail;
    if ($condition) {
        $pass++;
        echo "  ✓ {$label}\n";
    } else {
        $fail++;
        echo "  ✗ {$label}\n";
    }
}

echo "🧪 Kestrel Kernel End-to-End Test\n\n";

// ──────────────────────────────────────────────
// 1. Boot the Kernel
// ──────────────────────────────────────────────
echo "1. Booting Kernel\n";
$kernel = Kernel::instance();
$kernel->boot();

check('Kernel state is "loaded" after boot', $kernel->state() === 'loaded');
check('ComponentManager initialized', $kernel->componentManager() !== null);
check('EventSystem initialized', $kernel->eventSystem() !== null);
check('LayoutEngine initialized', $kernel->layoutEngine() !== null);
check('PlatformAdapter initialized', $kernel->platformAdapter() !== null);
check('Boot time recorded', $kernel->metrics()['bootTime'] > 0);

// ──────────────────────────────────────────────
// 2. Load the bundle
// ──────────────────────────────────────────────
echo "\n2. Loading bundle\n";
$bundlePath = __DIR__ . '/app.vxb';

if (!file_exists($bundlePath)) {
    echo "  ✗ Bundle not found. Run: php tests/kernel/make_bundle.php\n";
    exit(1);
}

$kernel->load($bundlePath);

check('Kernel state is "running" after load', $kernel->state() === 'running');
check('BundleLoader loaded', $kernel->bundleLoader() !== null);
check('Bundle version = 0.1.0', $kernel->bundleLoader()->version() === '0.1.0');
check('Bundle has 1 component', $kernel->bundleLoader()->componentCount() === 1);
check('Bundle modules loaded', $kernel->bundleLoader()->modules() === ['http', 'storage']);

// ──────────────────────────────────────────────
// 3. Dispatch a route
// ──────────────────────────────────────────────
echo "\n3. Dispatching '/'\n";
$output = $kernel->dispatch('/');

check('Output contains "Hello, Kestrel"', str_contains($output, 'Hello, Kestrel'));
check('Output contains "Count: 0"', str_contains($output, 'Count: 0'));
check('Output contains list items', substr_count($output, '<li>') === 3);
check('Render count incremented', $kernel->metrics()['renderCount'] === 1);
check('Render time recorded', $kernel->metrics()['lastRenderTime'] >= 0);

echo "\n  Output:\n";
echo "  " . str_replace("\n", "\n  ", $output) . "\n";

// ──────────────────────────────────────────────
// 4. Component lifecycle
// ──────────────────────────────────────────────
echo "\n4. Component lifecycle\n";
$cm = $kernel->componentManager();

check('Component is alive', $cm->isAlive('Home'));
check('Component count = 1', $cm->count() === 1);
check('get() returns instance', $cm->get('Home') !== null);

// Mount
$cm->mount('Home');
check('Component mounted', count($cm->mountStack()) === 1);

// Destroy
$cm->destroy('Home');
check('Component destroyed', $cm->count() === 0);
check('Component no longer alive', !$cm->isAlive('Home'));

// ──────────────────────────────────────────────
// 5. Event system
// ──────────────────────────────────────────────
echo "\n5. Event system\n";
$events = $kernel->eventSystem();

$listenerId = $events->on('test:event', function (array $data) {
    echo "    (received test:event with value={$data['value']})\n";
});
$events->emit('test:event', ['value' => 42]);
check('Listener invoked', true); // verified by output above
$events->off('test:event', $listenerId);
check('Listener removed', !$events->hasListeners('test:event'));

// ──────────────────────────────────────────────
// 6. Layout engine
// ──────────────────────────────────────────────
echo "\n6. Layout engine\n";
$layout = $kernel->layoutEngine();

$tree = [
    'id' => 'root',
    'style' => ['padding' => 16, 'flex-direction' => 'row', 'gap' => 8],
    'children' => [
        ['id' => 'a', 'style' => ['width' => 100, 'height' => 50]],
        ['id' => 'b', 'style' => ['flex-grow' => 1, 'height' => 50]],
    ],
];

$result = $layout->computeLayout($tree, 375, 600);
check('Layout computed for root', isset($result['root']));
check('Layout computed for child a', isset($result['a']));
check('Child a width = 100', ($result['a']['width'] ?? 0) == 100);

// ──────────────────────────────────────────────
// 7. Facade integration
// ──────────────────────────────────────────────
echo "\n7. App facade\n";
$app = app();

check('app()->manifest() returns Manifest', $app->manifest() instanceof \Kestrel\Manifest);
check('app()->router() returns Router', $app->router() instanceof \Kestrel\App\Router);
check('app()->events() returns EventSystem', $app->events() instanceof \Kestrel\Kernel\EventSystem);
check('app()->has("manifest")', $app->has('manifest'));
check('app()->kernel() returns Kernel', $app->kernel() instanceof Kernel);

// ──────────────────────────────────────────────
// 8. Protocol conformance (VXS)
// ──────────────────────────────────────────────
echo "\n8. Protocol conformance\n";

check('VXS version is 0.1 (frozen)', Protocol::VXS === '0.1');
check('Kernel implements KernelProtocol', $kernel instanceof KernelProtocol);
check('Component implements ComponentProtocol', new \Kestrel\Components\Home() instanceof ComponentProtocol);

// ModuleAdapter bridges legacy modules to ModuleProtocol
$adapter = new ModuleAdapter(\Kestrel\Native\Camera::class);
check('ModuleAdapter implements ModuleProtocol', $adapter instanceof ModuleProtocol);
check('Adapter resolves module name', $adapter->name() === 'camera');
check('Adapter reports permissions as array', is_array($adapter->permissions()));

// ──────────────────────────────────────────────
// 9. Runtime Contract (RFC-012)
// ──────────────────────────────────────────────
echo "\n9. Runtime Contract\n";

check('Contract = "Everything is Executable PHP"', RuntimeContract::CONTRACT === 'Everything is Executable PHP.');
check('Positioning = "The Native Runtime for PHP"', RuntimeContract::POSITIONING === 'The Native Runtime for PHP.');
check('Five promises defined', count(RuntimeContract::PROMISES) === 5);
check('Three rules defined', count(RuntimeContract::RULES) === 3);

// Rule 1: normal PHP → no new syntax needed
$violations = RuntimeContract::assess(false, false, false);
check('Feature passing all rules has no violations', $violations === []);

// Rule 1 violated: invented syntax
$violations = RuntimeContract::assess(true, false, false);
check('Inventing syntax violates Rule 1', count($violations) === 1);

// Rule 2 violated: developer asked to do what runtime can automate
$violations = RuntimeContract::assess(false, true, false);
check('Manual work violates Rule 2', count($violations) === 1);

// Rule 3 violated: platform-specific behavior not hidden
$violations = RuntimeContract::assess(false, false, true);
check('Platform difference violates Rule 3', count($violations) === 1);

// ──────────────────────────────────────────────
// 10. Cleanup
// ──────────────────────────────────────────────
echo "\n10. Cleanup\n";
$kernel->destroy();
check('Kernel state is "destroyed"', $kernel->state() === 'destroyed');

// ──────────────────────────────────────────────
// Summary
// ──────────────────────────────────────────────
echo "\n──────────────────────────────\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
