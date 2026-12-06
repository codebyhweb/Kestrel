<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Pipeline Stage 1: Read — load the .vx file.
 */
class ReadStage implements PipelineStage
{
    public function name(): string { return 'Read'; }

    public function process(PipelineContext $context): void
    {
        if (!file_exists($context->sourcePath)) {
            $context->addError($this->name(), "File not found: {$context->sourcePath}");
            return;
        }

        $context->rawContent = file_get_contents($context->sourcePath);
    }
}
