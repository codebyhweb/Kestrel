<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Pipeline Stage 4: Transform — apply optimizations, theme injection.
 * 
 * This is where plugins, themes, and AI tools hook in.
 */
class TransformStage implements PipelineStage
{
    /** Registered transforms */
    private static array $transforms = [];

    public function name(): string { return 'Transform'; }

    public function process(PipelineContext $context): void
    {
        $output = $context->template;

        // Apply all registered transforms
        foreach (self::$transforms as $name => $callback) {
            $output = $callback($output, $context);
        }

        $context->transformed = $output;
    }

    /**
     * Register a transform callback.
     * 
     *   TransformStage::register('minify-html', fn($html) => ...);
     */
    public static function register(string $name, callable $callback): void
    {
        self::$transforms[$name] = $callback;
    }

    /**
     * Remove a transform.
     */
    public static function remove(string $name): void
    {
        unset(self::$transforms[$name]);
    }
}
