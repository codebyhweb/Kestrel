<?php

namespace Kestrel\Engine\IR;

/**
 * IR Node representing a text fragment.
 * 
 *   "Hello World"
 *   "Welcome {{ $name }}"
 *   "{{ $count }} items"
 * 
 * Text nodes can contain {{ expression }} interpolations.
 */
class TextNode extends IRNode
{
    /** Raw text content */
    public string $text;

    /** Extracted interpolations: [['type' => 'expr', 'value' => '$count'], ...] */
    public array $interpolations = [];

    public function __construct(string $text)
    {
        parent::__construct('text');
        $this->text = $text;
        $this->parseInterpolations();
    }

    /**
     * Parse {{ expression }} interpolations from the text.
     */
    private function parseInterpolations(): void
    {
        $this->interpolations = [];
        // Non-capturing inner group: PREG_SPLIT_DELIM_CAPTURE would otherwise
        // emit the inner variable as a duplicate literal segment.
        $parts = preg_split('/(\{\{\s*(?:.+?)\s*\}\})/', $this->text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        // Reconstruct as segments
        $i = 0;
        while ($i < count($parts)) {
            if (preg_match('/^\{\{\s*(.+?)\s*\}\}$/', $parts[$i], $m)) {
                $this->interpolations[] = [
                    'type' => 'expression',
                    'value' => trim($m[1]),
                ];
                $i++;
            } else {
                $this->interpolations[] = [
                    'type' => 'literal',
                    'value' => $parts[$i],
                ];
                $i++;
            }
        }
    }

    /**
     * Check if this text node has any dynamic expressions.
     */
    public function hasExpressions(): bool
    {
        foreach ($this->interpolations as $seg) {
            if ($seg['type'] === 'expression') return true;
        }
        return false;
    }

    public function toArray(): array
    {
        return [
            'type' => 'text',
            'text' => $this->text,
            'interpolations' => $this->interpolations,
        ];
    }

    public function dump(int $depth = 0): string
    {
        $indent = str_repeat('  ', $depth);
        $display = substr(str_replace("\n", '\\n', $this->text), 0, 60);
        return $indent . "Text(\"{$display}\")";
    }
}
