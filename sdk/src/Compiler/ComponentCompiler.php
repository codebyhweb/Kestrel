<?php

namespace Kestrel\Compiler;

use Kestrel\CompiledComponent;
use Kestrel\Engine\KestrelEngine;
use Kestrel\Engine\Renderer\WebRenderer;

/**
 * Kestrel .vx File Compiler.
 * 
 * Parses a .vx file (PHP + Template + Style in one file)
 * and generates a compiled PHP class.
 * 
 * Uses the Kestrel Engine pipeline internally:
 *   1. HTML Parser → IR Tree
 *   2. Web Renderer → compiled HTML/PHP
 *   3. Wrap in compiled PHP class
 * 
 * Supports:
 *  - Component tags: <Button text="..." />
 *  - Dynamic props:  :data="$items"
 *  - Slots:          <slot />
 *  - Directives:     @click, @model, @if, @foreach, etc.
 */
class ComponentCompiler
{
    private string $sourcePath;
    private string $sourceDir;
    private string $componentsPath;
    private KestrelEngine $engine;

    /**
     * Standard HTML tags — used to distinguish native tags from Kestrel components.
     */
    const HTML_TAGS = [
        'div', 'span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'button', 'input', 'textarea', 'select', 'option',
        'img', 'video', 'audio', 'source', 'picture',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'form', 'label', 'fieldset', 'legend',
        'header', 'footer', 'nav', 'main', 'section', 'article', 'aside',
        'figure', 'figcaption', 'details', 'summary',
        'mark', 'code', 'pre', 'blockquote', 'cite',
        'strong', 'em', 'b', 'i', 'u', 's', 'small', 'sub', 'sup',
        'br', 'hr', 'wbr',
        'iframe', 'canvas', 'svg', 'math',
        'template', 'slot',
    ];

    public function __construct(string $sourcePath, string $componentsPath = null)
    {
        $this->sourcePath = $sourcePath;
        $this->sourceDir = dirname($sourcePath);
        $this->componentsPath = $componentsPath ?? dirname($sourcePath, 2) . '/components';
        $this->engine = new KestrelEngine();
    }

    /**
     * Compile the .vx file into a CompiledComponent.
     * 
     * Uses the Kestrel Engine IR pipeline:
     *   1. Compile .vx → ComponentDocument (IR tree)
     *   2. Render IR → Web output (HTML + PHP expressions)
     *   3. Wrap in compiled PHP class
     */
    public function compile(): CompiledComponent
    {
        $content = file_get_contents($this->sourcePath);

        $phpCode = $this->extractPhp($content);
        $template = $this->extractTemplate($content);
        $styles = $this->extractStyles($content);

        $componentName = $this->getComponentName($phpCode);
        $namespace = $this->getNamespace($phpCode);
        $className = $componentName ?: $this->generateClassName();
        $fullNamespace = $namespace ?: 'Kestrel\\Components';

        // Support class-free syntax: variables and functions become component class
        // "Write PHP, not framework code."
        $parsed = \Kestrel\Language\ProceduralParser::parse($phpCode);
        if (!$parsed['hasClass']) {
            // Generate the Component class from procedural code
            $generatedClass = \Kestrel\Language\ProceduralParser::generateClass($className, $parsed, $phpCode);
            // Prepend use statements and namespace
            $phpCode = "\n\n" . $generatedClass;
        }

        // Step 1: Compile via the Kestrel Engine (IR pipeline)
        $doc = $this->engine->compile($this->sourcePath);

        // Step 2: Render via the Web Renderer (produces HTML with PHP echo tags)
        $renderer = new WebRenderer();
        $rendered = $renderer->render($doc);

        // Step 3: Wrap the rendered output into a render() method body
        $renderBody = $this->wrapRenderedOutput($rendered);

        // Build the full PHP class
        $compiledCode = $this->buildCompiledClass(
            $fullNamespace,
            $className,
            $phpCode,
            $renderBody,
            $styles,
            []
        );

        $imports = $this->buildImportMap($phpCode);

        return new CompiledComponent(
            $className,
            $fullNamespace,
            $compiledCode,
            $template,
            $styles,
            $imports,
            $this->sourcePath
        );
    }

    /**
     * Wrap the rendered output into a render() method body.
     * The web renderer produces HTML with PHP echo tags.
     * We need to wrap it so it returns the string properly.
     */
    private function wrapRenderedOutput(string $rendered): string
    {
        // Remove <style> block from render (it's handled separately via _styles())
        $rendered = preg_replace('/<style>.*?<\/style>/s', '', $rendered);
        $rendered = trim($rendered);

        if (empty($rendered)) {
            return "return '';";
        }

        // The rendered output already contains PHP echo tags and plain HTML.
        // We use output buffering to capture it.
        return "ob_start(); ?>{$rendered}<?php return ob_get_clean();";
    }

    /**
     * Extract the PHP section (opening and closing PHP tags).
     */
    private function extractPhp(string $content): string
    {
        preg_match('/<\?php(.*?)\?>/s', $content, $matches);
        return $matches[1] ?? '';
    }

    /**
     * Extract the template section (<template>...</template>).
     */
    private function extractTemplate(string $content): string
    {
        preg_match('/<template>(.*?)<\/template>/s', $content, $matches);
        return trim($matches[1] ?? '');
    }

    /**
     * Extract the style section (<style>...</style>).
     */
    private function extractStyles(string $content): string
    {
        preg_match('/<style>(.*?)<\/style>/s', $content, $matches);
        return trim($matches[1] ?? '');
    }

    /**
     * Get the class name from the PHP code.
     */
    private function getComponentName(string $phpCode): ?string
    {
        preg_match('/class\s+(\w+)\s+extends\s+Component/i', $phpCode, $matches);
        return $matches[1] ?? null;
    }

    /**
     * Get the namespace from the PHP code.
     */
    private function getNamespace(string $phpCode): ?string
    {
        preg_match('/namespace\s+([^;]+);/', $phpCode, $matches);
        return $matches[1] ?? null;
    }

    /**
     * Generate a class name from the file name.
     */
    private function generateClassName(): string
    {
        $filename = pathinfo($this->sourcePath, PATHINFO_FILENAME);
        return preg_replace('/[^a-zA-Z0-9_]/', '', $filename) ?: 'Component';
    }

    /**
     * Build the import map from the PHP code.
     */
    private function buildImportMap(string $phpCode): array
    {
        preg_match_all('/use\s+([^;]+);/', $phpCode, $matches);
        return $matches[1] ?? [];
    }

    // ──────────────────────────────────────────────
    // Compiled Class Generation
    // ──────────────────────────────────────────────

    /**
     * Build the full compiled PHP class.
     */
    private function buildCompiledClass(
        string $namespace,
        string $className,
        string $phpCode,
        string $renderBody,
        string $styles,
        array $usedComponents
    ): string {
        $compiledClassName = $className; // keep the natural class name
        $hasClass = preg_match('/class\s+' . $className . '/', $phpCode);

        $code = "<?php\n\n";
        $code .= "namespace {$namespace};\n\n";
        $code .= "use Kestrel\\Component;\n\n";
        // RFC-013: namespaces without ceremony — the VSL is always available.
        $code .= self::vslImports();

        if ($hasClass) {
            // Class-based component: take the user's class, drop their own
            // `use Kestrel\Component` (we add it above), and strip the trailing
            // "}" so we can inject render()/_styles() inside the class.
            $classBody = preg_replace(
                '/^use\s+Kestrel\\\\Component\s*;.*$/m',
                '',
                $phpCode
            );
            $classBody = rtrim($classBody);
            if (substr($classBody, -1) === '}') {
                $classBody = substr($classBody, 0, -1);
            }
            $code .= $classBody . "\n";
        } else {
            // Class-free component: ProceduralParser generated the class body.
            // Strip the trailing "}" to inject render()/_styles() inside.
            $classBody = rtrim($phpCode);
            if (substr($classBody, -1) === '}') {
                $classBody = substr($classBody, 0, -1);
            }
            $code .= $classBody . "\n";
        }

        $code .= "    /**\n";
        $code .= "     * Compiled render method.\n";
        $code .= "     * Source: {$this->sourcePath}\n";
        $code .= "     */\n";
        $code .= "    public function render(): string\n";
        $code .= "    {\n";
        $code .= "        {$renderBody}\n";
        $code .= "    }\n";

        if ($styles) {
            $escapedStyles = addslashes($styles);
            $code .= "\n";
            $code .= "    public function _styles(): string\n";
            $code .= "    {\n";
            $code .= "        return '{$escapedStyles}';\n";
            $code .= "    }\n";
        }

        $code .= "}\n";

        return $code;
    }

    /**
     * RFC-013: the VSL classes auto-exposed in every .vx component.
     * Developers use Http::get(), collect(), Date::now() etc. without `use`.
     */
    public static function vslImports(): string
    {
        $classes = [
            'App', 'Http', 'Storage', 'Cache', 'Config', 'Router',
            'Event', 'Logger', 'File', 'Path', 'Image', 'Json',
            'Date', 'Time', 'Timer', 'Process', 'Queue', 'Collection',
            'Validator', 'Crypto', 'Device', 'Platform', 'Permission',
            'Clipboard', 'Notification', 'Animation', 'Color', 'Theme',
            'Network',
        ];

        $imports = '';
        foreach ($classes as $class) {
            $imports .= "use Kestrel\\Support\\{$class};\n";
        }
        return $imports . "\n";
    }

    /**
     * Wrap the original PHP code, renaming the class.
     */
    private function wrapPhpCode(string $phpCode, string $originalName, string $newName): string
    {
        $modified = preg_replace(
            '/class\s+' . preg_quote($originalName) . '\s+extends\s+Component/i',
            "class {$newName} extends \\{$originalName}",
            $phpCode
        );

        if ($modified === $phpCode) {
            $modified = preg_replace(
                '/class\s+' . preg_quote($originalName) . '/',
                "class {$newName}",
                $phpCode
            );
        }

        return $modified . "\n\n";
    }

    /**
     * Get the dependency graph for hot reload tracking.
     */
    public function getDependencyGraph(string $compiledPath): array
    {
        $content = file_get_contents($this->sourcePath);
        $phpCode = $this->extractPhp($content);

        $deps = [];
        preg_match_all('/use\s+Kestrel\\\\Components\\\\([^;]+);/', $phpCode, $matches);
        foreach ($matches[1] as $component) {
            $deps[] = trim($component);
        }

        return $deps;
    }
}
