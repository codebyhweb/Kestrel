<?php

namespace Kestrel;

/**
 * Represents the result of compiling a .vx file.
 * 
 * Holds the generated PHP code, metadata about the template,
 * styles, and dependency information.
 */
class CompiledComponent
{
    private string $className;
    private string $namespace;
    private string $code;
    private string $template;
    private string $styles;
    private array $imports;
    private string $sourcePath;

    public function __construct(
        string $className,
        string $namespace,
        string $code,
        string $template,
        string $styles,
        array $imports,
        string $sourcePath
    ) {
        $this->className = $className;
        $this->namespace = $namespace;
        $this->code = $code;
        $this->template = $template;
        $this->styles = $styles;
        $this->imports = $imports;
        $this->sourcePath = $sourcePath;
    }

    /**
     * Get the fully qualified class name.
     */
    public function getFullyQualifiedClassName(): string
    {
        return $this->namespace . '\\' . $this->className;
    }

    /**
     * Get the short class name.
     */
    public function getClassName(): string
    {
        return $this->className;
    }

    /**
     * Get the namespace.
     */
    public function getNamespace(): string
    {
        return $this->namespace;
    }

    /**
     * Get the compiled PHP code.
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Get the raw template string.
     */
    public function getTemplate(): string
    {
        return $this->template;
    }

    /**
     * Get the styles string.
     */
    public function getStyles(): string
    {
        return $this->styles;
    }

    /**
     * Get the component's imports.
     */
    public function getImports(): array
    {
        return $this->imports;
    }

    /**
     * Get the source file path.
     */
    public function getSourcePath(): string
    {
        return $this->sourcePath;
    }
}
