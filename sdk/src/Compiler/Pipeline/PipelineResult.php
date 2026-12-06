<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Result of running the compiler pipeline on a file.
 */
class PipelineResult
{
    private PipelineContext $context;
    private array $stages;

    public function __construct(PipelineContext $context, array $stages)
    {
        $this->context = $context;
        $this->stages = $stages;
    }

    /**
     * Get the compiled output.
     */
    public function output(): string
    {
        return $this->context->optimized ?: $this->context->output;
    }

    /**
     * Get the pipeline context.
     */
    public function context(): PipelineContext
    {
        return $this->context;
    }

    /**
     * Get timing info per stage.
     */
    public function timing(): array
    {
        return $this->stages;
    }

    /**
     * Get all errors.
     */
    public function errors(): array
    {
        return $this->context->getErrors();
    }

    /**
     * Check if compilation succeeded.
     */
    public function success(): bool
    {
        return !$this->context->hasErrors();
    }

    /**
     * Get the component name.
     */
    public function componentName(): ?string
    {
        return $this->context->componentName;
    }
}
