<?php

namespace Kestrel\Hub;

/**
 * Module Manifest — parses module.yaml files.
 * 
 * Every Kestrel module has a module.yaml at its root:
 * 
 *   name: camera
 *   version: 1.0.0
 *   author: Kestrel Team
 *   level: core
 *   description: Capture photos and record videos.
 *   
 *   requires:
 *     kestrel: ^1.0
 *   
 *   permissions:
 *     - android: android.permission.CAMERA
 *     - ios: NSCameraUsageDescription
 *   
 *   platforms:
 *     - android
 *     - ios
 *     - web
 * 
 * Every Kestrel project is also a module — same format.
 */
class ModuleManifest
{
    /** Module name */
    public string $name = '';

    /** Module version */
    public string $version = '0.1.0';

    /** Module author */
    public string $author = '';

    /** Module level: core, partner, community */
    public string $level = 'community';

    /** Description */
    public string $description = '';

    /** Kestrel version requirement */
    public string $kestrelVersion = '^1.0';

    /** Required permissions: [['android' => '...', 'ios' => '...']] */
    public array $permissions = [];

    /** Supported platforms */
    public array $platforms = ['web'];

    /** Module dependencies: ['dependency' => 'version'] */
    public array $dependencies = [];

    /** Entry file (for app modules) */
    public string $entry = '';

    /** Routes file (for app modules) */
    public string $routes = '';

    /** Source path of this manifest */
    public string $sourcePath = '';

    /**
     * Load a module.yaml file.
     */
    public static function load(string $path): ?self
    {
        if (!file_exists($path)) return null;

        $yaml = file_get_contents($path);
        $data = self::parseYaml($yaml);

        $manifest = new self();
        $manifest->name = $data['name'] ?? '';
        $manifest->version = $data['version'] ?? '0.1.0';
        $manifest->author = $data['author'] ?? '';
        $manifest->level = $data['level'] ?? 'community';
        $manifest->description = $data['description'] ?? '';
        $manifest->kestrelVersion = $data['requires']['kestrel'] ?? '^1.0';
        $manifest->permissions = $data['permissions'] ?? [];
        $manifest->platforms = $data['platforms'] ?? ['web'];
        $manifest->dependencies = $data['dependencies'] ?? [];
        $manifest->entry = $data['entry'] ?? '';
        $manifest->routes = $data['routes'] ?? '';
        $manifest->sourcePath = $path;

        return $manifest;
    }

    /**
     * Get the module directory.
     */
    public function getDir(): string
    {
        return dirname($this->sourcePath);
    }

    /**
     * Check if this module supports a platform.
     */
    public function supports(string $platform): bool
    {
        return in_array($platform, $this->platforms, true);
    }

    /**
     * Get verification badge.
     */
    public function badge(): string
    {
        return match ($this->level) {
            'core' => '✓ Official',
            'partner' => '✓ Verified',
            default => '○ Community',
        };
    }

    /**
     * Simple YAML parser for module.yaml.
     */
    private static function parseYaml(string $yaml): array
    {
        $result = [];
        $lines = explode("\n", $yaml);
        $stack = [&$result];
        $indentStack = [0];

        foreach ($lines as $line) {
            if (trim($line) === '' || preg_match('/^\s*#/', $line)) continue;

            $indent = strlen($line) - strlen(ltrim($line));
            $content = trim($line);

            while (count($indentStack) > 1 && $indent <= end($indentStack)) {
                array_pop($stack);
                array_pop($indentStack);
            }

            $current = &$stack[count($stack) - 1];

            if (preg_match('/^-\s+(.+)/', $content, $m)) {
                $current[] = self::parseValue($m[1]);
                continue;
            }

            if (preg_match('/^-\s*$/', $content)) {
                $current[] = [];
                $stack[] = &$current[count($current) - 1];
                $indentStack[] = $indent;
                continue;
            }

            if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*):\s*(.*)$/', $content, $m)) {
                $key = $m[1];
                $value = trim($m[2]);

                if ($value === '') {
                    $current[$key] = [];
                    $stack[] = &$current[$key];
                    $indentStack[] = $indent;
                } else {
                    $current[$key] = self::parseValue($value);
                }
            }
        }

        return $result;
    }

    private static function parseValue(string $value): mixed
    {
        $value = trim($value);
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            return substr($value, 1, -1);
        }
        if (in_array(strtolower($value), ['true', 'yes'], true)) return true;
        if (in_array(strtolower($value), ['false', 'no'], true)) return false;
        if (strtolower($value) === 'null') return null;
        if (is_numeric($value)) return str_contains($value, '.') ? (float)$value : (int)$value;
        return $value;
    }

    /**
     * Generate a module.yaml template.
     */
    public static function template(string $name, string $level = 'community'): string
    {
        return <<<YAML
name: {$name}
version: 0.1.0
author: ''
level: {$level}
description: ''

requires:
  kestrel: ^1.0

permissions: []

platforms:
  - web

dependencies: []

YAML;
    }
}
