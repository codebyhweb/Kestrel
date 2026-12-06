<?php

/**
 * Kestrel Live / Hot Swap test — RFC-014.
 * 
 * Validates the launch workflow:
 *   DeviceRegistry, HotSwap patches, KestrelConnect, LiveServer state.
 * 
 * Usage:
 *   php tests/kernel/live_test.php
 */

require __DIR__ . '/bootstrap.php';

use Kestrel\DevTools\DeviceRegistry;
use Kestrel\DevTools\HotSwap;
use Kestrel\DevTools\KestrelConnect;
use Kestrel\DevTools\LiveServer;
use Kestrel\CompiledComponent;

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

echo "🚀 Kestrel Live / Hot Swap Test (RFC-014)\n\n";

// ──────────────────────────────────────────────
// 1. DeviceRegistry
// ──────────────────────────────────────────────
echo "1. DeviceRegistry\n";
$registry = new DeviceRegistry();

$id1 = $registry->register('android', 'Pixel 10', '192.168.1.20:3000');
$id2 = $registry->register('ios', 'iPhone 17', '192.168.1.21:3000');
$id3 = $registry->register('web', 'Chrome', 'localhost:3000');

check('register returns device id', $id1 === 'device-1');
check('count = 3', $registry->count() === 3);
check('byPlatform android', count($registry->byPlatform('android')) === 1);
check('get returns device', $registry->get($id1)['name'] === 'Pixel 10');

// Reconnect same address reuses id
$id1again = $registry->register('android', 'Pixel 10 Pro', '192.168.1.20:3000');
check('reconnect reuses id', $id1again === $id1);
check('name updated on reconnect', $registry->get($id1)['name'] === 'Pixel 10 Pro');

$registry->disconnect($id2);
check('disconnect marks offline', ($registry->get($id2)['disconnectedAt'] ?? 0) > 0);
$registry->forget($id3);
check('forget removes', $registry->get($id3) === null);

// File persistence survives the stateless dev server
$stateFile = sys_get_temp_dir() . '/kestrel_devices_' . uniqid() . '.json';
DeviceRegistry::useFile($stateFile);
$r2 = new DeviceRegistry();
$r2->register('android', 'Pixel 10', '10.0.0.5:3000');
$r3 = new DeviceRegistry();
check('state loads from file', $r3->count() === 1);
check('state persists platform', $r3->all()[0]['platform'] === 'android');
// Reconnect to same address updates and persists
$r3->register('android', 'Pixel 10 Pro', '10.0.0.5:3000');
$r4 = new DeviceRegistry();
check('reconnect persists update', $r4->all()[0]['name'] === 'Pixel 10 Pro');
unlink($stateFile);

// ──────────────────────────────────────────────
// 2. HotSwap patches
// ──────────────────────────────────────────────
echo "\n2. HotSwap\n";

$component = new CompiledComponent(
    'Home',
    'Kestrel\\Components',
    "class Home extends \\Kestrel\\Component { public function render(): string { return '<h1>Hello</h1>'; } }",
    '<h1>Hello</h1>',
    'h1 { color: red; }',
    [],
    'pages/Home.vx'
);

$patch = HotSwap::patch($component);
check('patch type is hot-swap', $patch['type'] === 'hot-swap');
check('patch has component name', $patch['component'] === 'Home');
check('patch has revision', $patch['revision'] > 0);
check('patch carries code', str_contains($patch['compiled']['code'], 'class Home'));
check('patch carries template', $patch['compiled']['template'] === '<h1>Hello</h1>');
check('revision increments', HotSwap::patch($component)['revision'] === $patch['revision'] + 1);

$remove = HotSwap::remove('Home');
check('remove patch type', $remove['type'] === 'hot-swap-remove');

// Apply a patch to a component map
$components = ['Home' => 'old'];
$updated = HotSwap::apply($components, $patch);
check('apply swaps component', $updated['Home'] === $patch['compiled']);
$removed = HotSwap::apply($updated, $remove);
check('apply removes component', !isset($removed['Home']));

// Diff
$newComponent = new CompiledComponent(
    'Home',
    'Kestrel\\Components',
    "class Home extends \\Kestrel\\Component { public function render(): string { return '<h1>Updated</h1>'; } }",
    '<h1>Updated</h1>',
    'h1 { color: red; }',
    [],
    'pages/Home.vx'
);
$diff = HotSwap::diff($component, $newComponent);
check('diff detects code change', isset($diff['code']));
check('diff detects template change', isset($diff['template']));
check('diff omits unchanged styles', !isset($diff['styles']));

// SSE frame
$event = HotSwap::toEvent($patch);
check('SSE event has header', str_starts_with($event, 'event: hot-swap'));
check('SSE event has data', str_contains($event, 'data: {'));

// ──────────────────────────────────────────────
// 3. LiveServer state
// ──────────────────────────────────────────────
echo "\n3. LiveServer\n";
LiveServer::pushPatch($patch);
LiveServer::pushPatch($remove);

check('patches queued', count(LiveServer::$patches) === 2);
check('patchesSince returns newer', count(LiveServer::patchesSince(0)) === 2);
check('patchesSince respects revision', count(LiveServer::patchesSince($patch['revision'])) === 1);

// ──────────────────────────────────────────────
// 4. KestrelConnect
// ──────────────────────────────────────────────
echo "\n4. KestrelConnect\n";
$connect = new KestrelConnect($registry);

$pair = $connect->pair('android', 'Pixel 10', '192.168.1.20:3000');
check('pair ok', $pair['ok'] === true);
check('pair has token', strlen($pair['token']) === 16);
check('pair has deviceId', $pair['deviceId'] === $id1);

$sent = $connect->sendPatch($id1, $patch);
check('sendPatch to known device', $sent === true);
$sentUnknown = $connect->sendPatch('device-999', $patch);
check('sendPatch to unknown device fails', $sentUnknown === false);

$broadcast = $connect->broadcastPatch($patch);
check('broadcastPatch targets devices', $broadcast >= 1);
check('discover returns devices', count($connect->discover()) >= 1);
check('bundleInfo null when unset', $connect->bundleInfo() === null);

// ──────────────────────────────────────────────
// Summary
// ──────────────────────────────────────────────
echo "\n──────────────────────────────\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
