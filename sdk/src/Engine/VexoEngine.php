<?php

namespace Kestrel\Engine;

use Kestrel\Engine\Parser\HtmlParser;
use Kestrel\Engine\IR\ComponentDocument;
use Kestrel\Engine\IR\StyleSheet;
use Kestrel\Engine\Renderer\WebRenderer;
use Kestrel\Engine\Renderer\AndroidRenderer;
use Kestrel\Engine\Renderer\IosRenderer;
use Kestrel\Engine\Renderer\WindowsRenderer;
use Kestrel\Engine\Renderer\LinuxRenderer;

/**
 * Kestrel Engine — the heart of Kestrel.
 * 
 * Pipeline:
 *   1. Read .vx file → extract PHP + Template + Style
 *   2. Parse Template → IR Tree (via HtmlParser)
 *   3. Parse Style → StyleSheet
 *   4. Determine target platform
 *   5. Render IR → platform-native output
 * 
 * This is what makes Kestrel a platform, not just a framework.
 */
class KestrelEngine
{
    const TARGET_WEB     = 'web';
    const TARGET_ANDROID = 'android';
    const TARGET_IOS     = 'ios';
    const TARGET_WINDOWS = 'windows';
    const TARGET_LINUX   = 'linux';

    private HtmlParser $parser;

    public function __construct()
    {
        $this->parser = new HtmlParser();
    }

    /**
     * Compile a .vx file into an IR document.
     * 
     * Step 1: Read & split
     * Step 2: Parse HTML → IR tree
     * Step 3: Parse CSS → StyleSheet
     */
    public function compile(string $sourcePath): ComponentDocument
    {
        $content = file_get_contents($sourcePath);

        // Extract sections
        $phpCode = $this->extractSection($content, 'php');
        $template = $this->extractSection($content, 'template');
        $rawStyles = $this->extractSection($content, 'style');

        // Get component name
        $componentName = $this->extractClassName($phpCode) ?: pathinfo($sourcePath, PATHINFO_FILENAME);

        // Build the document
        $doc = new ComponentDocument($componentName);
        $doc->phpCode = $phpCode;
        $doc->rawTemplate = $template;
        $doc->rawStyles = $rawStyles;
        $doc->sourcePath = $sourcePath;

        // Parse the template into an IR tree
        if (!empty(trim($template))) {
            $nodes = $this->parser->parse($template);
            $doc->templateTree = $nodes[0] ?? null;
        }

        // Parse the style sheet
        if (!empty(trim($rawStyles))) {
            $doc->styleSheet->parse($rawStyles);
        }

        return $doc;
    }

    /**
     * Render a compiled document to a target platform.
     * 
     * Step 4: Determine platform
     * Step 5: Render IR → native output
     */
    public function render(ComponentDocument $doc, string $target = self::TARGET_WEB): string
    {
        $renderer = $this->getRenderer($target);
        return $renderer->render($doc);
    }

    /**
     * Full pipeline: compile + render.
     */
    public function process(string $sourcePath, string $target = self::TARGET_WEB): string
    {
        $doc = $this->compile($sourcePath);
        return $this->render($doc, $target);
    }

    /**
     * Get the platform-specific renderer.
     */
    private function getRenderer(string $target): RendererInterface
    {
        return match ($target) {
            self::TARGET_ANDROID => new AndroidRenderer(),
            self::TARGET_IOS => new IosRenderer(),
            self::TARGET_WINDOWS => new WindowsRenderer(),
            self::TARGET_LINUX => new LinuxRenderer(),
            default => new WebRenderer(),
        };
    }

    /**
     * Extract a section from the .vx file.
     */
    private function extractSection(string $content, string $section): string
    {
        return match ($section) {
            'php' => $this->extractPhp($content),
            'template' => $this->extractTemplate($content),
            'style' => $this->extractStyles($content),
            default => '',
        };
    }

    private function extractPhp(string $content): string
    {
        preg_match('/<\?php(.*?)\?>/s', $content, $matches);
        return $matches[1] ?? '';
    }

    private function extractTemplate(string $content): string
    {
        preg_match('/<template>(.*?)<\/template>/s', $content, $matches);
        return trim($matches[1] ?? '');
    }

    private function extractStyles(string $content): string
    {
        preg_match('/<style>(.*?)<\/style>/s', $content, $matches);
        return trim($matches[1] ?? '');
    }

    /**
     * Extract PHP class name.
     */
    private function extractClassName(string $phpCode): ?string
    {
        preg_match('/class\s+(\w+)\s+extends\s+Component/i', $phpCode, $matches);
        return $matches[1] ?? null;
    }

    /**
     * Get the list of supported platforms.
     */
    public static function platforms(): array
    {
        return [
            self::TARGET_WEB,
            self::TARGET_ANDROID,
            self::TARGET_IOS,
            self::TARGET_WINDOWS,
            self::TARGET_LINUX,
        ];
    }
}
