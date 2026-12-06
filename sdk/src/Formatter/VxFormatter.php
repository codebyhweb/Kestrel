<?php

namespace Kestrel\Formatter;

/**
 * Kestrel Formatter — `kestrel format`.
 *
 * Makes every Kestrel project look identical (like dart format / prettier).
 *
 * Normalizes a .vx file:
 *   - line endings (CRLF → LF)
 *   - trailing whitespace
 *   - `{{ expression }}` interpolation spacing
 *   - the <template> block (HTML re-indentation)
 *   - the <style> block (CSS normalization)
 *   - consistent section layout (<?php / <template> / <style>)
 *
 * The PHP logic section is left semantically untouched — only whitespace is
 * normalized, never user code.
 */
class VxFormatter
{
    /** Default indent unit */
    private string $indent = '    ';

    public function __construct(string $indent = '    ')
    {
        $this->indent = $indent;
    }

    /**
     * Format .vx source code.
     */
    public function format(string $source): string
    {
        $source = $this->normalizeLineEndings($source);
        $source = $this->stripTrailingWhitespace($source);

        [$php, $template, $styles] = $this->extractSections($source);

        $php = trim($this->formatPhp($php));
        $template = trim($this->formatTemplate($template));
        $styles = trim($this->formatStyles($styles));

        return $this->assemble($php, $template, $styles);
    }

    /**
     * Format a .vx file. Returns true if the file was (or would be) changed.
     *
     * When `$write` is false the file is left untouched — useful for
     * `--check` / dry-run.
     */
    public function formatFile(string $path, bool $write = true): bool
    {
        if (!file_exists($path)) {
            throw new \RuntimeException("File not found: {$path}");
        }

        $source = file_get_contents($path);
        $formatted = $this->format($source);

        if ($formatted !== $source) {
            if ($write) {
                file_put_contents($path, $formatted);
            }
            return true;
        }

        return false;
    }

    /**
     * Format every .vx file in a directory (recursively).
     *
     * @return array{formatted: int, unchanged: int, total: int}
     */
    public function formatDirectory(string $dir, string $extension = 'vx', bool $write = true): array
    {
        if (!is_dir($dir)) {
            throw new \RuntimeException("Directory not found: {$dir}");
        }

        $formatted = 0;
        $unchanged = 0;
        $total = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== $extension) {
                continue;
            }
            $total++;
            if ($this->formatFile($file->getPathname(), $write)) {
                $formatted++;
            } else {
                $unchanged++;
            }
        }

        return ['formatted' => $formatted, 'unchanged' => $unchanged, 'total' => $total];
    }

    // ──────────────────────────────────────────────
    // Section extraction / assembly
    // ──────────────────────────────────────────────

    /**
     * Extract the three sections (PHP, template, styles).
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function extractSections(string $source): array
    {
        $php = '';
        $template = '';
        $styles = '';

        // PHP section: between <?php and the closing tag (or to end)
        if (preg_match('/<\?php\s*(.*?)(?:\x3F>|$)/s', $source, $m)) {
            $php = $m[1];
        }

        // Template section
        if (preg_match('/<template[^>]*>\s*(.*?)\s*<\/template>/s', $source, $m)) {
            $template = $m[1];
        }

        // Style section
        if (preg_match('/<style[^>]*>\s*(.*?)\s*<\/style>/s', $source, $m)) {
            $styles = $m[1];
        }

        return [$php, $template, $styles];
    }

    /**
     * Reassemble the normalized sections into a canonical .vx layout.
     */
    private function assemble(string $php, string $template, string $styles): string
    {
        $out = "<?php\n";
        if ($php !== '') {
            $out .= $php . "\n";
            // closing PHP tag, written via escape so it can't end PHP mode here
            $out .= "\x3F>\n";
        }

        if ($template !== '') {
            $out .= "\n<template>\n";
            $out .= $this->indentBlock($template) . "\n";
            $out .= "</template>\n";
        }

        if ($styles !== '') {
            $out .= "\n<style>\n";
            $out .= $this->indentBlock($styles) . "\n";
            $out .= "</style>\n";
        }

        return rtrim($out) . "\n";
    }

    // ──────────────────────────────────────────────
    // PHP
    // ──────────────────────────────────────────────

    /**
     * Normalize the PHP logic section (whitespace only, never semantics).
     */
    private function formatPhp(string $php): string
    {
        $php = $this->normalizeLineEndings($php);
        $php = $this->stripTrailingWhitespace($php);

        // Collapse 3+ blank lines to 1
        $php = preg_replace("/\n{3,}/", "\n\n", $php) ?? $php;

        return trim($php);
    }

    // ──────────────────────────────────────────────
    // Template
    // ──────────────────────────────────────────────

    /**
     * Normalize the template: interpolation spacing + HTML re-indentation.
     */
    private function formatTemplate(string $template): string
    {
        $template = $this->normalizeInterpolations($template);
        $template = $this->normalizeLineEndings($template);
        $template = $this->stripTrailingWhitespace($template);
        return $this->reindentHtml($template);
    }

    /**
     * Collapse interpolation spacing: {{$x}} / {{  $x  }} → {{ $x }}.
     */
    private function normalizeInterpolations(string $text): string
    {
        return preg_replace_callback('/\{\{\s*(.*?)\s*\}\}/', function ($m) {
            return '{{ ' . trim($m[1]) . ' }}';
        }, $text) ?? $text;
    }

    /**
     * Lightweight HTML re-indentation based on tag nesting.
     *
     * Counts opening and closing tags per line to compute net depth, so
     * single-line elements like `<p>Hi</p>` or `<li><b>x</b></li>` don't
     * throw off the indentation.
     */
    private function reindentHtml(string $template): string
    {
        $void = ['area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr','slot'];

        $lines = explode("\n", $template);
        $out = [];
        $depth = 0;

        foreach ($lines as $raw) {
            $line = rtrim($raw);

            // Closing tags on this line
            preg_match_all('/<\/\s*[a-zA-Z][\w-]*\s*>/', $line, $m);
            $closes = count($m[0]);

            // Opening tags on this line (skip void / self-closing / closing tags)
            $opens = 0;
            if (preg_match_all('/<([a-zA-Z][\w-]*)([^>]*?)>/', $line, $m, PREG_SET_ORDER)) {
                foreach ($m as $t) {
                    $tag = strtolower($t[1]);
                    $attrs = trim($t[2]);
                    $isVoid = in_array($tag, $void, true);
                    $isSelfClosing = str_ends_with($attrs, '/');
                    if (!$isVoid && !$isSelfClosing) {
                        $opens++;
                    }
                }
            }

            // Lines that begin with a closing tag are dedented first
            $startsWithClose = preg_match('/^\s*<\//', $line) === 1;
            $indentDepth = $startsWithClose ? max(0, $depth - 1) : $depth;

            $out[] = str_repeat($this->indent, $indentDepth) . trim($line);

            $depth = max(0, $depth + $opens - $closes);
        }

        return implode("\n", $out);
    }

    // ──────────────────────────────────────────────
    // Styles
    // ──────────────────────────────────────────────

    /**
     * Normalize CSS: one declaration per line, spacing around `:` and `{`,
     * consistent indentation.
     *
     * Uses a small tokenizer so selectors (incl. pseudo-classes like
     * `li:last-child` and media queries) are never touched — only
     * declarations inside `{ }` get `:` spacing and `;` enforcement.
     */
    private function formatStyles(string $css): string
    {
        $css = $this->normalizeLineEndings($css);
        $css = $this->stripTrailingWhitespace($css);

        $out = [];
        $depth = 0;
        $buf = '';

        $tokens = preg_split('/([{};])/', $css, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($tokens as $tok) {
            if ($tok === '{') {
                $selector = trim($buf);
                if ($selector !== '') {
                    $out[] = str_repeat($this->indent, $depth) . $this->normalizeSelector($selector) . ' {';
                    $depth++;
                }
                $buf = '';
            } elseif ($tok === '}') {
                $this->flushCssDecl($out, $buf, $depth);
                $buf = '';
                $depth = max(0, $depth - 1);
                $out[] = str_repeat($this->indent, $depth) . '}';
            } elseif ($tok === ';') {
                $this->flushCssDecl($out, $buf, $depth);
                $buf = '';
            } else {
                $buf .= $tok;
            }
        }
        $this->flushCssDecl($out, $buf, $depth);

        return implode("\n", $out);
    }

    /**
     * Emit a buffered CSS declaration (prop: value;) at the given depth.
     */
    private function flushCssDecl(array &$out, string $buf, int $depth): void
    {
        $decl = trim($buf);
        if ($decl === '') {
            return;
        }
        // "prop : value" → "prop: value"
        $decl = preg_replace('/\s*:\s*/', ': ', $decl) ?? $decl;
        // Collapse all whitespace to single spaces (also joins multi-line values)
        $decl = preg_replace('/\s+/', ' ', $decl) ?? $decl;
        $out[] = str_repeat($this->indent, $depth) . $decl . ';';
    }

    /**
     * Normalize a selector: collapse whitespace, space after commas and
     * combinators. Colons (pseudo-classes, media queries) are left alone.
     */
    private function normalizeSelector(string $selector): string
    {
        $selector = preg_replace('/\s+/', ' ', $selector) ?? $selector;
        $selector = preg_replace('/\s*,\s*/', ', ', $selector) ?? $selector;
        $selector = preg_replace('/\s*([>+~])\s*/', ' $1 ', $selector) ?? $selector;
        return trim($selector);
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    private function normalizeLineEndings(string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", $text);
    }

    private function stripTrailingWhitespace(string $text): string
    {
        return preg_replace('/[ \t]+$/m', '', $text) ?? $text;
    }

    /**
     * Indent every non-empty line of a block by one unit.
     */
    private function indentBlock(string $block): string
    {
        $lines = explode("\n", $block);
        $out = [];
        foreach ($lines as $line) {
            $out[] = $line === '' ? '' : $this->indent . $line;
        }
        return implode("\n", $out);
    }
}
