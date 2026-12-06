<?php

/**
 * Kestrel Compiler test — validates the class-free .vx → class pipeline.
 * 
 * These tests pin down the compiler fixes:
 *   - CRLF-safe variable/function extraction
 *   - No double "function" keyword in generated methods
 *   - $this-> variable rewriting
 *   - Valid compiled class structure (render() inside the class)
 *   - Text interpolation (no duplicate variable)
 *   - @if/@foreach with $this- rewriting
 *   - Component tags (uppercase) → component instantiation
 * 
 * Usage:
 *   php tests/kernel/compiler_test.php
 */

require __DIR__ . '/bootstrap.php';

use Kestrel\Compiler\ComponentCompiler;
use Kestrel\Compiler\CodeLoader;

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

echo "🔬 Kestrel Compiler Test\n\n";

$root = dirname(__DIR__, 2) . '/framework'; // the framework starter app

// ──────────────────────────────────────────────
// 1. Class-free component compilation
// ──────────────────────────────────────────────
echo "1. Class-free Home.vx\n";
CodeLoader::useCacheDir(sys_get_temp_dir() . '/kestrel-compiled-test');

$compiler = new ComponentCompiler($root . '/pages/Home.vx', $root . '/components');
$compiled = $compiler->compile();

check('className is Home', $compiled->getClassName() === 'Home');
check('FQCN is Kestrel\Components\Home', $compiled->getFullyQualifiedClassName() === 'Kestrel\\Components\\Home');

$code = $compiled->getCode();
check('has public $count property', str_contains($code, 'public $count = 0;'));
check('has public $items property', str_contains($code, 'public $items ='));
check('no double function keyword', !str_contains($code, 'function incrementfunction'));
check('method has $this->count++', str_contains($code, '$this->count++'));
check('conditional uses $this->count', str_contains($code, 'if($this->count >= 10)'));
check('loop uses $this->items', str_contains($code, 'foreach($this->items as $item)'));
check('no duplicate interpolation ($count after ?> )', !preg_match('/_e\(\\$this->count\) \?>\\$count/', $code));
check('component tag emits new Button', str_contains($code, 'new \\Kestrel\\Components\\Button()'));

// Load the child Button component first (mirrors main.vx render_vx),
// then load + render Home.
$buttonCompiler = new ComponentCompiler($root . '/components/ui/Button.vx', $root . '/components');
$buttonCompiled = $buttonCompiler->compile();
CodeLoader::load($buttonCompiled->getCode(), $buttonCompiled->getFullyQualifiedClassName());

CodeLoader::load($compiled->getCode(), $compiled->getFullyQualifiedClassName());
$instance = new \Kestrel\Components\Home();
$instance->_boot();
$html = $instance->render();

check('renders "Counter: 0"', str_contains($html, 'Counter: 0'));
check('renders hero title Kestrel', str_contains($html, 'Kestrel'));
check('renders 4 list items', substr_count($html, '<li>') === 4);
check('conditional hidden (count < 10)', !str_contains($html, 'You reached 10!'));

// ──────────────────────────────────────────────
// 2. Class-based component compilation (Button)
// ──────────────────────────────────────────────
echo "\n2. Class-based ui/Button.vx\n";
$button = new ComponentCompiler($root . '/components/ui/Button.vx', $root . '/components');
$buttonCompiled = $button->compile();

check('Button className', $buttonCompiled->getClassName() === 'Button');
$buttonCode = $buttonCompiled->getCode();
check('Button keeps extends Component', str_contains($buttonCode, 'extends Component'));
check('Button render method present', str_contains($buttonCode, 'public function render(): string'));
check('Button getClasses method present', str_contains($buttonCode, 'function getClasses'));
check('no duplicate use Kestrel\Component', substr_count($buttonCode, 'use Kestrel\\Component') <= 1);

CodeLoader::load($buttonCompiled->getCode(), $buttonCompiled->getFullyQualifiedClassName());
$btn = new \Kestrel\Components\Button();
$btn->_boot();
$btn->_applyProps(['text' => 'Save', 'variant' => 'primary']);
$btnHtml = $btn->render();
check('Button renders label', str_contains($btnHtml, 'Button') || str_contains($btnHtml, 'Save'));

// ──────────────────────────────────────────────
// 3. End-to-end: Home renders its Button children
// ──────────────────────────────────────────────
echo "\n3. Home renders Button children\n";
check('Home output references Button rendering', str_contains($html, '<button') || str_contains($html, 'kestrel-btn'));

// ──────────────────────────────────────────────
// Summary
// ──────────────────────────────────────────────
echo "\n──────────────────────────────\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
