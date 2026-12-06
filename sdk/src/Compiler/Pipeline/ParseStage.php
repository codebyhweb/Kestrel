<?php

namespace Kestrel\Compiler\Pipeline;

use Kestrel\Engine\Parser\HtmlParser;

/**
 * Pipeline Stage 2: Parse — split into PHP/Template/Style, build IR tree.
 */
class ParseStage implements PipelineStage
{
    public function name(): string { return 'Parse'; }

    public function process(PipelineContext $context): void
    {
        $content = $context->rawContent;

        // Extract PHP
        preg_match('/<\?php(.*?)\?>/s', $content, $phpMatches);
        $context->phpCode = $phpMatches[1] ?? '';

        // Extract template
        preg_match('/<template>(.*?)<\/template>/s', $content, $templateMatches);
        $context->template = trim($templateMatches[1] ?? '');

        // Extract styles
        preg_match('/<style>(.*?)<\/style>/s', $content, $styleMatches);
        $context->styles = trim($styleMatches[1] ?? '');

        // Get component name from PHP
        if (preg_match('/class\s+(\w+)\s+extends\s+Component/i', $context->phpCode, $classMatch)) {
            $context->componentName = $classMatch[1];
        }

        if (empty($context->componentName)) {
            $context->componentName = pathinfo($context->sourcePath, PATHINFO_FILENAME);
        }

        // Parse template into IR tree
        if (!empty($context->template)) {
            $parser = new HtmlParser();
            $nodes = $parser->parse($context->template);
            $context->irTree = array_map(fn($n) => $n->toArray(), $nodes);
        }
    }
}
