<?php

namespace Kestrel\Compiler\Pipeline;

/**
 * Kestrel Compiler API — a pluggable compilation pipeline.
 * 
 * Every .vx file goes through these stages:
 * 
 *   Read      → Load the file
 *   Parse     → Split into PHP / Template / Style, build IR tree
 *   Analyze   → Build dependency graph, detect errors
 *   Transform → Apply transforms (optimizations, theme injection)
 *   Compile   → Generate output code
 *   Optimize  → Minify, inline, tree-shake
 *   Run       → Execute or write output
 * 
 * Each stage is a pass that can be extended by plugins, themes,
 * AI tools, or custom compilers without changing the core.
 */
class CompilerPipeline
{
    /** Registered stages */
    private array $stages = [];

    /** Stage results accumulator */
    private array $results = [];

    public function __construct()
    {
        // Register default stages
        $this->register(new ReadStage());
        $this->register(new ParseStage());
        $this->register(new AnalyzeStage());
        $this->register(new TransformStage());
        $this->register(new CompileStage());
        $this->register(new OptimizeStage());
    }

    /**
     * Register a pipeline stage.
     */
    public function register(PipelineStage $stage): void
    {
        $this->stages[get_class($stage)] = $stage;
    }

    /**
     * Remove a stage by class name.
     */
    public function remove(string $className): void
    {
        unset($this->stages[$className]);
    }

    /**
     * Insert a stage after another stage.
     */
    public function insertAfter(string $afterClass, PipelineStage $stage): void
    {
        $stages = [];
        foreach ($this->stages as $class => $s) {
            $stages[$class] = $s;
            if ($class === $afterClass) {
                $stages[get_class($stage)] = $stage;
            }
        }
        $this->stages = $stages;
    }

    /**
     * Run the pipeline on a source file.
     * 
     * @param string $sourcePath Path to the .vx file
     * @param array  $options    Compiler options
     * @return PipelineResult
     */
    public function run(string $sourcePath, array $options = []): PipelineResult
    {
        $context = new PipelineContext($sourcePath, $options);
        $this->results = [];

        foreach ($this->stages as $stage) {
            $startTime = microtime(true);

            try {
                $stage->process($context);
            } catch (\Throwable $e) {
                $context->addError($stage->name(), $e->getMessage());
            }

            $elapsed = (microtime(true) - $startTime) * 1000;
            $this->results[$stage->name()] = [
                'time' => round($elapsed, 2) . 'ms',
                'errors' => $context->getErrors($stage->name()),
            ];

            // Stop on errors if strict mode
            if (!empty($context->getErrors($stage->name())) && ($options['strict'] ?? false)) {
                break;
            }
        }

        return new PipelineResult(
            context: $context,
            stages: $this->results
        );
    }

    /**
     * Get registered stage names.
     */
    public function getStages(): array
    {
        return array_map(fn($s) => $s->name(), $this->stages);
    }

    /**
     * Get the last pipeline results.
     */
    public function getResults(): array
    {
        return $this->results;
    }
}
