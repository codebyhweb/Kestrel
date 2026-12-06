<?php
/**
 * Kestrel Formatter test suite.
 *
 * Verifies the Kestrel\Formatter\VxFormatter:
 *   - interpolation spacing  {{$count}}  →  {{ $count }}
 *   - trailing whitespace removed
 *   - CRLF → LF line endings
 *   - style block normalization (spacing, missing semicolons, indentation)
 *   - template re-indentation
 *   - section reassembly (<?php / <template> / <style>)
 *   - formatFile() returns bool, formatDirectory() returns counts
 */

require __DIR__ . '/bootstrap.php';

use Kestrel\Formatter\VxFormatter;

$f = new VxFormatter();
$pass = 0;
$fail = 0;

function check(string $label, bool $cond): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "  ✓ {$label}\n";
    } else {
        $fail++;
        echo "  ✗ {$label}\n";
    }
}

// Helper: format just a template fragment inside a minimal .vx shell
function fmtTemplate(VxFormatter $f, string $body): string
{
    return $f->format("<?php\n\$x = 1;\n?>\n<template>\n{$body}\n</template>\n");
}

// Helper: format just a style fragment
function fmtStyle(VxFormatter $f, string $css): string
{
    return $f->format("<?php\n\$x = 1;\n?>\n<style>\n{$css}\n</style>\n");
}

echo "== Kestrel Formatter ==\n";

// ── 1. Interpolation spacing ──────────────────────────────────────────────
echo "\n-- interpolation spacing --\n";
check('{{$count}} → {{ $count }}', str_contains(fmtTemplate($f, '<p>{{$count}}</p>'), '{{ $count }}'));
check('{{  $x  }} → {{ $x }}', str_contains(fmtTemplate($f, '<p>{{  $x  }}</p>'), '{{ $x }}'));
check('{{$items[$i]->name}} → spaced', str_contains(fmtTemplate($f, '<p>{{$items[$i]->name}}</p>'), '{{ $items[$i]->name }}'));
check('already clean stays clean', str_contains(fmtTemplate($f, '<p>{{ count($items) }}</p>'), '{{ count($items) }}'));
check('ternary inside interpolation', str_contains(fmtTemplate($f, '<p>{{$a > $b ? $a : $b}}</p>'), '{{ $a > $b ? $a : $b }}'));

// ── 2. Line endings + trailing whitespace ─────────────────────────────────
echo "\n-- line endings / whitespace --\n";
$crlf = "<?php\r\n\$count=0;\r\n?\x3F>\r\n<template>\r\n<p>{{ \$count }}</p>\r\n</template>\r\n";
check('format() converts CRLF → LF', !str_contains($f->format($crlf), "\r"));

$trailing = "<?php\n\$count=0;   \n?>\n<template>\n<p>hi</p>   \n</template>\n";
check('format() strips trailing whitespace', !preg_match('/[ \t]$/m', $f->format($trailing)));

// ── 3. HTML re-indent ─────────────────────────────────────────────────────
echo "\n-- template re-indent --\n";
$html = fmtTemplate($f, "<div>\n<p>Hi</p>\n</div>");
check('indents nested children', str_contains($html, "    <div>\n        <p>Hi</p>\n    </div>"));

$list = fmtTemplate($f, "<ul>\n<li>A</li>\n<li>B</li>\n</ul>");
check('indents list items', str_contains($list, "        <li>A</li>\n        <li>B</li>"));

$cleanHtml = fmtTemplate($f, "    <div>\n        <p>already</p>\n    </div>");
check('idempotent on clean html', $f->format($cleanHtml) === $cleanHtml);

// ── 4. Style normalization ────────────────────────────────────────────────
echo "\n-- style normalize --\n";
$css = fmtStyle($f, ".card{\npadding:4px;\ncolor : red\n}\n.hero { color: blue; }");
check('space before { normalized', str_contains($css, ".card {\n"));
check('prop : value → prop: value', str_contains($css, 'color: red;'));
check('missing semicolon added', str_contains($css, 'color: red;'));
check('declarations indented', str_contains($css, "    padding: 4px;"));
check('multiple rules kept', substr_count($css, '{') >= 2);

// pseudo-class selectors must NOT be mangled
$pseudo = fmtStyle($f, ".list li:last-child {\nborder-bottom:none;\n}\n.card:hover { color: red; }");
check('pseudo-class colon preserved', str_contains($pseudo, '.list li:last-child {'));
check('hover pseudo-class preserved', str_contains($pseudo, '.card:hover {'));
check('declaration after pseudo selector normalized', str_contains($pseudo, '    border-bottom: none;'));

// media query colons preserved
$media = fmtStyle($f, "@media (max-width:600px) {\n.hide{display:none}\n}");
check('media query colon preserved', str_contains($media, '@media (max-width:600px) {'));

// ── 5. Section layout ─────────────────────────────────────────────────────
echo "\n-- section layout --\n";
$full = $f->format($crlf);
check('keeps one <?php opener', substr_count($full, '<?php') === 1);
check('keeps template markers', str_contains($full, '<template>') && str_contains($full, '</template>'));
check('no stray ?> gap issues', str_contains($full, "?>\n\n<template>"));

// ── 6. Idempotence ────────────────────────────────────────────────────────
echo "\n-- idempotence --\n";
$messy = "<?php\r\n\$count=0;   \r\nfunction inc(){ \$count++; }\r\n?>\r\n<template>\r\n<div>\r\n<p>{{ \$count }}  </p>\r\n</div>\r\n</template>\r\n<style>\r\n.card{\r\npadding:4px;\r\ncolor : red  \r\n}\r\n</style>\r\n";
$once = $f->format($messy);
$twice = $f->format($once);
check('format() is idempotent', $once === $twice);

// ── 7. formatFile / formatDirectory ───────────────────────────────────────
echo "\n-- formatFile / formatDirectory --\n";
$tmp = sys_get_temp_dir() . '/kestrel_fmt_' . uniqid();
mkdir($tmp, 0777, true);

$canonicalVx = "<?php\n\$x = 1;\n?>\n\n<template>\n    <p>{{ \$x }}</p>\n</template>\n";
file_put_contents($tmp . '/clean.vx', $canonicalVx);
file_put_contents($tmp . '/dirty.vx', "<?php\r\n\$x=1;   \r\n?>\r\n<template>\r\n<p>{{ \$x }}</p>\r\n</template>\r\n");
file_put_contents($tmp . '/ignore.txt', "not a vx file");

check('formatFile false when already clean', $f->formatFile($tmp . '/clean.vx') === false);
check('formatFile true when changed', $f->formatFile($tmp . '/dirty.vx') === true);
check('formatFile stable on second pass', $f->formatFile($tmp . '/dirty.vx') === false);

// Re-dirty the file, then formatDirectory should fix exactly one
file_put_contents($tmp . '/dirty.vx', "<?php\r\n\$x=1;   \r\n?>\r\n<template>\r\n<p>{{ \$x }}</p>\r\n</template>\r\n");

$result = $f->formatDirectory($tmp);
check('formatDirectory formatted == 1', $result['formatted'] === 1);
check('formatDirectory unchanged == 1', $result['unchanged'] === 1);
check('formatDirectory total == 2 (skips .txt)', $result['total'] === 2);

check('dirty.vx now normalized on disk', !str_contains(file_get_contents($tmp . '/dirty.vx'), "\r"));
check('clean.vx untouched on disk', str_contains(file_get_contents($tmp . '/clean.vx'), '{{ $x }}'));

// ── 8. Dry-run (write = false) ────────────────────────────────────────────
echo "\n-- dry-run --\n";
file_put_contents($tmp . '/dirty.vx', "<?php\r\n\$x=1;   \r\n?>\r\n<template>\r\n<p>{{ \$x }}</p>\r\n</template>\r\n");
$wasDirty = file_get_contents($tmp . '/dirty.vx');

check('formatFile dry-run reports change', $f->formatFile($tmp . '/dirty.vx', false) === true);
check('formatFile dry-run leaves file untouched', file_get_contents($tmp . '/dirty.vx') === $wasDirty);

$dry = $f->formatDirectory($tmp, 'vx', false);
check('formatDirectory dry-run counts 1', $dry['formatted'] === 1);
check('formatDirectory dry-run does not write', file_get_contents($tmp . '/dirty.vx') === $wasDirty);

// cleanup
foreach (glob($tmp . '/*') as $file) unlink($file);
rmdir($tmp);

// ── summary ───────────────────────────────────────────────────────────────
echo "\n-- summary --\n";
echo "{$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
