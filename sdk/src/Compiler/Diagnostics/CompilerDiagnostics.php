<?php

namespace Kestrel\Compiler\Diagnostics;

/**
 * Compiler Diagnostics — intelligent error messages and advice.
 * 
 * Instead of "Component not found":
 *   "Buttonn does not exist. Did you mean Button?"
 * 
 * Instead of "Undefined variable":
 *   "Unknown property $username. Did you mean $userName?"
 * 
 * Also provides performance advice and best practice warnings.
 */
class CompilerDiagnostics
{
    /**
     * Suggest a correction for a misspelled component name.
     * 
     *   suggestComponent('Buttonn') → 'Button'
     *   suggestComponent('Cardd') → 'Card'
     */
    public static function suggestComponent(string $name, array $available): ?string
    {
        $best = null;
        $bestScore = 0;

        foreach ($available as $candidate) {
            $score = levenshtein(strtolower($name), strtolower($candidate));
            $threshold = min(3, strlen($name) / 2);

            if ($score > 0 && $score <= $threshold && ($best === null || $score < $bestScore)) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * Suggest a correction for a misspelled property name.
     * 
     *   suggestProperty('username', ['userName', 'count']) → 'userName'
     */
    public static function suggestProperty(string $name, array $available): ?string
    {
        $best = null;
        $bestScore = 0;

        // Normalize: remove $ prefix, lowercase
        $search = strtolower(ltrim($name, '$'));

        foreach ($available as $candidate) {
            $candidateLower = strtolower($candidate);
            $score = levenshtein($search, $candidateLower);

            if ($score > 0 && $score <= 3 && ($best === null || $score < $bestScore)) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * Generate a friendly component error message.
     */
    public static function componentError(string $name, array $available): string
    {
        $suggestion = self::suggestComponent($name, $available);

        if ($suggestion) {
            return "'{$name}' does not exist.\n💡 Did you mean '{$suggestion}'?";
        }

        // List available components
        $list = implode(', ', array_slice($available, 0, 10));
        if (count($available) > 10) {
            $list .= ' and ' . (count($available) - 10) . ' more...';
        }

        return "'{$name}' does not exist.\nAvailable components: {$list}";
    }

    /**
     * Generate a friendly property error message.
     */
    public static function propertyError(string $property, array $available): string
    {
        $suggestion = self::suggestProperty($property, $available);
        $prop = ltrim($property, '$');

        if ($suggestion) {
            return "Unknown property \${$prop}.\n💡 Did you mean \${$suggestion}?";
        }

        return "Unknown property \${$prop}. Declare it as a public property in your component.";
    }

    /**
     * Check for large assets and suggest optimization.
     */
    public static function assetWarning(string $path, int $sizeBytes): ?string
    {
        $mb = $sizeBytes / (1024 * 1024);
        if ($mb > 1) {
            $suggested = round($mb * 0.1, 1);
            return "⚠  {$path} is {$mb} MB. Suggested size: ~{$suggested} MB.";
        }
        return null;
    }

    /**
     * Check for frequent re-renders and suggest memoization.
     */
    public static function renderWarning(string $component, int $renderCount, float $timeMs): ?string
    {
        if ($renderCount > 10 && $timeMs > 100) {
            return "⚠  {$component} rebuilds frequently ({$renderCount} renders, {$timeMs}ms). Consider memoization.";
        }
        return null;
    }

    /**
     * Check for unused modules.
     */
    public static function unusedModuleWarning(string $module): string
    {
        return "⚠  Unused module detected: {$module}. Remove it with 'kestrel remove {$module}'.";
    }

    /**
     * Format a diagnostic error for display.
     */
    public static function format(string $type, string $message, ?string $suggestion = null): string
    {
        $out = "   {$type}: {$message}\n";
        if ($suggestion) {
            $out .= "   💡 {$suggestion}\n";
        }
        return $out;
    }
}
