<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Pipeline Stage 3: Analyze — build dependency graph, detect errors.
 */
class AnalyzeStage implements PipelineStage
{
    public function name(): string { return 'Analyze'; }

    public function process(PipelineContext $context): void
    {
        $graph = [];
        $template = $context->template;

        // Find all {{ $var }} expressions and map them to elements
        preg_match_all('/<[^>]*data-kestrel-el="([^"]+)"[^>]*>.*?\$\{?(\w+)\}?.*?<\//s', $template, $matches, PREG_SET_ORDER);

        // Simple dependency extraction from {{ }} expressions
        preg_match_all('/\{\{\s*\$(\w+)\s*\}\}/', $template, $varMatches);

        if (!empty($varMatches[1])) {
            $graph['properties'] = array_unique($varMatches[1]);
        }

        $context->dependencyGraph = $graph;
    }
}
