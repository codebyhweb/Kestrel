<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Pipeline context — carries data through compilation stages.
 * 
 * Each stage reads from and writes to this context.
 * The final output is available after the Compile stage.
 */
class PipelineContext
{
    /** Source file path */
    public string $sourcePath;

    /** Compiler options */
    public array $options;

    /** Raw file content */
    public string $rawContent = '';

    /** Extracted PHP code */
    public string $phpCode = '';

    /** Extracted template */
    public string $template = '';

    /** Extracted styles */
    public string $styles = '';

    /** Parsed IR tree */
    public ?array $irTree = null;

    /** Dependency graph */
    public array $dependencyGraph = [];

    /** Transformed output (before final compile) */
    public string $transformed = '';

    /** Compiled output */
    public string $output = '';

    /** Optimized output */
    public string $optimized = '';

    /** Component name */
    public ?string $componentName = null;

    /** Namespace */
    public string $namespace = 'Kestrel\\Components';

    /** Errors by stage */
    private array $errors = [];

    public function __construct(string $sourcePath, array $options = [])
    {
        $this->sourcePath = $sourcePath;
        $this->options = $options;
    }

    /**
     * Add an error for a stage.
     */
    public function addError(string $stage, string $message): void
    {
        $this->errors[$stage][] = $message;
    }

    /**
     * Get errors for a stage (or all stages).
     */
    public function getErrors(?string $stage = null): array
    {
        if ($stage) {
            return $this->errors[$stage] ?? [];
        }
        return $this->errors;
    }

    /**
     * Check if there are any errors.
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }
}
