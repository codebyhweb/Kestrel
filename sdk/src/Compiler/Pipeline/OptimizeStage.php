<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Pipeline Stage 6: Optimize — minify, inline, tree-shake.
 */
class OptimizeStage implements PipelineStage
{
    public function name(): string { return 'Optimize'; }

    public function process(PipelineContext $context): void
    {
        $output = $context->output;

        if (($context->options['minify'] ?? true) && !empty($output)) {
            // Simple minification: remove extra whitespace
            $output = preg_replace('/\s+/', ' ', $output);
            $output = preg_replace('/>\s+</', '><', $output);
        }

        $context->optimized = $output;
    }
}
