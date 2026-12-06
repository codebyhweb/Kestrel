<?php

namespace Kestrel\Engine\IR;

/**
 * The complete IR document for a single .vx component.
 * 
 * This is the root object produced by the Kestrel Parser.
 * Platform renderers consume this to produce native UI.
 * 
 *   ComponentDocument {
 *     componentName: "Home"
 *     php: "..."
 *     styleSheet: { ... }
 *     templateTree: IRNode tree
 *   }
 */
class ComponentDocument
{
    /** The component's class name */
    public string $componentName;

    /** The PHP class code (extracted from <?php ... ?>) */
    public string $phpCode = '';

    /** The parsed style sheet */
    public StyleSheet $styleSheet;

    /** The root IR node of the template tree */
    public ?IRNode $templateTree = null;

    /** Raw template string (for reference) */
    public string $rawTemplate = '';

    /** Raw styles string */
    public string $rawStyles = '';

    /** Source file path */
    public string $sourcePath = '';

    /** Import map from PHP code */
    public array $imports = [];

    public function __construct(string $componentName)
    {
        $this->componentName = $componentName;
        $this->styleSheet = new StyleSheet();
    }

    /**
     * Dump the entire document for debugging.
     */
    public function dump(): string
    {
        $out = "ComponentDocument({$this->componentName})\n";
        $out .= "├── PHP: " . strlen($this->phpCode) . " bytes\n";
        $out .= "├── Styles: " . count($this->styleSheet->rules) . " rules\n";
        $out .= "└── Template:\n";

        if ($this->templateTree) {
            foreach (explode("\n", $this->templateTree->dump(1)) as $line) {
                $out .= "    {$line}\n";
            }
        }

        return $out;
    }

    public function toArray(): array
    {
        return [
            'componentName' => $this->componentName,
            'phpCode' => $this->phpCode,
            'styleSheet' => $this->styleSheet->toArray(),
            'templateTree' => $this->templateTree?->toArray(),
            'sourcePath' => $this->sourcePath,
        ];
    }
}
