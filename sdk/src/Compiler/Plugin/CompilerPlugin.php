<?php

namespace Kestrel\Compiler\Plugin;

/**
 * Compiler Plugin Interface — extend the compiler pipeline.
 * 
 * Plugins hook into specific stages:
 *   - afterRead: After file is read
 *   - afterParse: After .vx is parsed
 *   - afterAnalyze: After dependency analysis
 *   - beforeCompile: Before code generation
 *   - afterCompile: After code generation
 *   - beforeOptimize: Before optimization
 *   - afterOptimize: After optimization
 * 
 * This allows:
 *   - AI code generation
 *   - Localization extraction
 *   - Accessibility checks
 *   - Security scanning
 *   - Design system validation
 *   - Custom code generation
 */
interface CompilerPlugin
{
    /**
     * Get the plugin name.
     */
    public function name(): string;

    /**
     * Get the stage this plugin hooks into.
     */
    public function stage(): string;

    /**
     * Execute the plugin.
     * 
     * @param array $context The current compiler context
     * @return array Modified context
     */
    public function execute(array $context): array;
}
