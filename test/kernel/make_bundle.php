<?php

/**
 * Test bundle builder.
 * 
 * Creates a tiny .vxb bundle containing:
 *   - metadata (version, build)
 *   - routes ('/' => Home)
 *   - a compiled Home component (className + code to eval)
 *   - modules, assets, permissions
 * 
 * Usage:
 *   php tests/kernel/make_bundle.php
 * 
 * Writes: tests/kernel/app.vxb
 */

require __DIR__ . '/bootstrap.php';

// ──────────────────────────────────────────────
// 1. The compiled Home component
// ──────────────────────────────────────────────

$homeClassName = 'Kestrel\\Components\\Home';
$homeCode = <<<'PHP'
namespace Kestrel\Components;

/**
 * Compiled Home component — as produced by the Kestrel compiler.
 * The compiler wraps the class-free .vx source into this class.
 */
class Home extends \Kestrel\Component
{
    public $count = 0;
    public $name = 'Kestrel';
    public $items = ['PHP', 'Kernel', 'Bundle'];

    public function increment()
    {
        $this->count++;
    }

    public function render(): string
    {
        $html = '<div class="home">';
        $html .= '<h1>Hello, ' . htmlspecialchars($this->name) . '</h1>';
        $html .= '<p>Count: ' . $this->count . '</p>';
        $html .= '<ul>';
        foreach ($this->items as $item) {
            $html .= '<li>' . htmlspecialchars($item) . '</li>';
        }
        $html .= '</ul>';
        $html .= '</div>';
        return $html;
    }
}
PHP;

// ──────────────────────────────────────────────
// 2. Bundle payload
// ──────────────────────────────────────────────

$bundle = [
    'metadata' => [
        'version' => '0.1.0',
        'build' => 1,
        'name' => 'Kernel Test',
        'id' => 'com.kestrel.kerneltest',
        'compiler' => 'Kestrel 0.1.0',
    ],
    'routes' => [
        '/' => 'Home',
    ],
    'components' => [
        'Home' => [
            'className' => $homeClassName,
            'code' => $homeCode,
            'path' => 'pages/Home.vx',
            'source' => 'pages',
        ],
    ],
    'modules' => ['http', 'storage'],
    'assets' => [],
    'permissions' => ['camera', 'storage'],
    'dependencies' => [
        'Home' => [
            'count' => ['el-1', 'el-2'],
            'name' => ['el-1'],
        ],
    ],
    'styles' => [
        '.home' => 'padding: 1rem;',
    ],
];

// ──────────────────────────────────────────────
// 3. Serialize to .vxb format
// ──────────────────────────────────────────────

// Header: 4-byte magic "VXBB" + 1-byte version
$payload = 'VXBB' . chr(1) . serialize($bundle);

$outPath = __DIR__ . '/app.vxb';
file_put_contents($outPath, $payload);

echo "✓ Wrote bundle: {$outPath}\n";
echo "  Size: " . filesize($outPath) . " bytes\n";
echo "  Components: " . count($bundle['components']) . "\n";
echo "  Routes: " . count($bundle['routes']) . "\n";
