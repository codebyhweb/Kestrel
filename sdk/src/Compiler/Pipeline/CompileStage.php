<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Pipeline Stage 5: Compile — generate output code.
 */
class CompileStage implements PipelineStage
{
    public function name(): string { return 'Compile'; }

    public function process(PipelineContext $context): void
    {
        $template = $context->transformed ?: $context->template;

        // Simple compile: wrap in render method
        $compiled = '<?php' . "\n\n";
        $compiled .= '// Compiled: ' . basename($context->sourcePath) . "\n";
        $compiled .= '// Component: ' . $context->componentName . "\n\n";
        $compiled .= 'public function render(): string' . "\n";
        $compiled .= '{' . "\n";
        $compiled .= '    return \'' . addslashes($template) . "';\n";
        $compiled .= '}' . "\n";

        $context->output = $compiled;
    }
}
