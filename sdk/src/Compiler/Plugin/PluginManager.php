<?php

namespace Kestrel\Compiler\Plugin;

/**
 * Plugin Manager — registers and executes compiler plugins.
 * 
 *   PluginManager::register(new AICodeGenerator());
 *   PluginManager::register(new LocalizationExtractor());
 *   PluginManager::register(new AccessibilityChecker());
 * 
 * Plugins run at their specified stage in the pipeline.
 */
class PluginManager
{
    /** Registered plugins grouped by stage */
    private static array $plugins = [];

    /**
     * Register a compiler plugin.
     */
    public static function register(CompilerPlugin $plugin): void
    {
        self::$plugins[$plugin->stage()][] = $plugin;
    }

    /**
     * Execute all plugins for a given stage.
     * 
     * @param string $stage  The pipeline stage
     * @param array  $context The current compiler context
     * @return array Modified context
     */
    public static function execute(string $stage, array $context): array
    {
        if (!isset(self::$plugins[$stage])) return $context;

        foreach (self::$plugins[$stage] as $plugin) {
            try {
                $context = $plugin->execute($context);
            } catch (\Throwable $e) {
                $context['errors'][] = [
                    'plugin' => $plugin->name(),
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $context;
    }

    /**
     * Get all registered plugins.
     */
    public static function all(): array
    {
        $result = [];
        foreach (self::$plugins as $stage => $plugins) {
            foreach ($plugins as $plugin) {
                $result[] = [
                    'name' => $plugin->name(),
                    'stage' => $stage,
                ];
            }
        }
        return $result;
    }

    /**
     * Get plugins for a specific stage.
     */
    public static function forStage(string $stage): array
    {
        return self::$plugins[$stage] ?? [];
    }

    /**
     * Remove a plugin by name.
     */
    public static function remove(string $name): void
    {
        foreach (self::$plugins as $stage => &$plugins) {
            foreach ($plugins as $i => $plugin) {
                if ($plugin->name() === $name) {
                    unset($plugins[$i]);
                }
            }
        }
    }

    /**
     * Clear all plugins.
     */
    public static function clear(): void
    {
        self::$plugins = [];
    }
}
