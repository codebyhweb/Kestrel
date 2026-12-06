<?php

namespace Kestrel\Engine\IR;

/**
 * Parsed style sheet — extracted from <style> blocks.
 * 
 * Rules are converted to a platform-agnostic representation
 * that each platform renderer can translate to native styles.
 */
class StyleSheet
{
    /** Style rules: [['selector' => 'button', 'properties' => ['color' => 'red', ...]], ...] */
    public array $rules = [];

    /** Key-value map from parsed CSS */
    public array $flat = [];

    /**
     * Parse raw CSS text into rules.
     * 
     *   button { background: blue; border-radius: 10; }
     *   .container { padding: 2rem; }
     */
    public function parse(string $css): void
    {
        $this->rules = [];
        $this->flat = [];

        // Remove comments
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);

        // Split into rule blocks
        preg_match_all('/([^{]+)\{([^}]+)\}/', $css, $matches, PREG_SET_ORDER);

        foreach ($matches as $m) {
            $selector = trim($m[1]);
            $body = trim($m[2]);

            $properties = [];
            foreach (explode(';', $body) as $decl) {
                $decl = trim($decl);
                if (empty($decl)) continue;
                $parts = explode(':', $decl, 2);
                if (count($parts) === 2) {
                    $prop = trim($parts[0]);
                    $value = trim($parts[1]);
                    $properties[$prop] = $value;
                    $this->flat["{$selector}.{$prop}"] = $value;
                }
            }

            $this->rules[] = [
                'selector' => $selector,
                'properties' => $properties,
            ];
        }
    }

    /**
     * Get all properties that match a given selector.
     */
    public function getProperties(string $selector): array
    {
        foreach ($this->rules as $rule) {
            if ($rule['selector'] === $selector) {
                return $rule['properties'];
            }
        }
        return [];
    }

    /**
     * Merge properties from all matching selectors.
     */
    public function getMergedProperties(string $tag, array $classes = []): array
    {
        $result = [];

        // Tag selector: button { ... }
        $result = array_merge($result, $this->getProperties($tag));

        // Class selectors: .container { ... }
        foreach ($classes as $class) {
            $result = array_merge($result, $this->getProperties(".{$class}"));
        }

        return $result;
    }

    public function toArray(): array
    {
        return [
            'rules' => $this->rules,
            'flat' => $this->flat,
        ];
    }
}
