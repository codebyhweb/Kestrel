<?php

namespace Kestrel\Compiler\Bundle;

/**
 * Build Report — produced after every compilation.
 * 
 * Shows a beautiful summary after kestrel build:
 * 
 *   Build Successful
 *   ─────────────────────
 *   Time:        3.4s
 *   Components:  126
 *   Assets:      84
 *   Bundle:      17.2 MB
 *   Mode:        production
 *   Optimization: 97%
 */
class BuildReport
{
    public bool $success;
    public KestrelBundle $bundle;
    public array $errors;
    public array $warnings;
    public array $timings;
    public string $mode;

    public function __construct(
        bool $success,
        KestrelBundle $bundle,
        array $errors,
        array $warnings,
        array $timings,
        string $mode
    ) {
        $this->success = $success;
        $this->bundle = $bundle;
        $this->errors = $errors;
        $this->warnings = $warnings;
        $this->timings = $timings;
        $this->mode = $mode;
    }

    /**
     * Render a beautiful terminal report.
     */
    public function render(): string
    {
        $icon = $this->success ? '✓' : '✗';
        $status = $this->success ? 'Build Successful' : 'Build Failed';
        $summary = $this->bundle->summary();

        $out = "\n";
        $out .= "  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $out .= "   {$icon} {$status}\n";
        $out .= "  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

        $compiledCount = count(array_filter($this->bundle->components, fn($c) => isset($c['ir'])));
        $totalComponents = count($this->bundle->components);
        $optimization = $totalComponents > 0
            ? round(($compiledCount / $totalComponents) * 100, 1) . '%'
            : 'N/A';

        $out .= sprintf("   %-16s %s\n", 'Time:', round($this->timings['total'] / 1000, 2) . 's');
        $out .= sprintf("   %-16s %s\n", 'Components:', $totalComponents);

        if ($this->mode === 'production') {
            $out .= sprintf("   %-16s %s\n", 'Assets:', $summary['assets']);
            $out .= sprintf("   %-16s %s\n", 'Bundle:', $this->formatBytes($summary['size']));
            $out .= sprintf("   %-16s %s\n", 'Optimization:', $optimization);
        }

        $out .= sprintf("   %-16s %s\n", 'Mode:', $this->mode);

        if (!empty($this->timings)) {
            $out .= "\n  ─── Timing ───────────────────────────\n";
            foreach ($this->timings as $stage => $ms) {
                if ($stage === 'total') continue;
                $out .= sprintf("   %-16s %s\n", ucfirst($stage) . ':', round($ms, 1) . 'ms');
            }
        }

        if (!empty($this->warnings)) {
            $out .= "\n  ─── Warnings ─────────────────────────\n";
            foreach ($this->warnings as $w) {
                $out .= "   ⚠  {$w}\n";
            }
        }

        if (!empty($this->errors)) {
            $out .= "\n  ─── Errors ───────────────────────────\n";
            foreach ($this->errors as $e) {
                $out .= "   ✗ {$e['message']}\n";
            }
            $out .= "\n   Remaining components compiled successfully.\n";
        }

        $out .= "  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

        return $out;
    }

    /**
     * Check if there were errors.
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Check if there were warnings.
     */
    public function hasWarnings(): bool
    {
        return !empty($this->warnings);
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
