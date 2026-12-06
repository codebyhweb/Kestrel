<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * A single stage in the compiler pipeline.
 * 
 * Every stage has a name and a process method.
 * Stages can be added, removed, or reordered without changing core.
 */
interface PipelineStage
{
    /**
     * Get the stage name.
     */
    public function name(): string;

    /**
     * Process the context.
     */
    public function process(PipelineContext $context): void;
}
