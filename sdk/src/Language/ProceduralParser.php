<?php

namespace Kestrel\Language;

/**
 * Procedural Parser — parses class-free .vx PHP into component metadata.
 * 
 * Instead of:
 *   class Home extends Component { public $count = 0; ... }
 * 
 * Write:
 *   $count = 0;
 *   function increment() { $count++; }
 * 
 * The compiler automatically wraps it into a Component class.
 * 
 * Parsed result:
 *   [
 *     'variables' => ['count' => ['value' => 0, 'type' => 'int']],
 *     'functions' => ['increment' => 'function increment() { ... }'],
 *     'hooks' => ['onMount' => [...], 'watch' => [...]],
 *     'uses' => ['Button', 'Card'],
 *   ]
 */
class ProceduralParser
{
    /**
     * Parse procedural PHP code into component metadata.
     */
    public static function parse(string $phpCode): array
    {
        $result = [
            'variables' => [],
            'functions' => [],
            'hooks' => [],
            'uses' => [],
            'hasClass' => false,
        ];

        // Normalize CRLF → LF. Windows files otherwise break the $ and \n
        // anchored regexes used for variable/function extraction.
        $phpCode = str_replace("\r\n", "\n", $phpCode);

        // Check if this is already a class-based component
        if (preg_match('/class\s+\w+\s+extends\s+Component/i', $phpCode)) {
            $result['hasClass'] = true;
            return $result;
        }

        // Extract use statements
        preg_match_all('/use\s+([a-zA-Z0-9_\\\\]+);/', $phpCode, $useMatches);
        foreach ($useMatches[1] as $use) {
            $parts = explode('\\', $use);
            $result['uses'][] = end($parts);
        }

        // Extract top-level variables: $name = "value";
        // These become reactive properties
        $lines = token_get_all('<?php ' . $phpCode);
        $varPattern = '/^\$([a-zA-Z_]\w*)\s*=\s*(.+);$/m';
        preg_match_all($varPattern, $phpCode, $varMatches, PREG_SET_ORDER);

        foreach ($varMatches as $m) {
            $name = $m[1];
            $valueExpr = trim($m[2]);

            // Skip if it's a function or class
            if (str_starts_with($valueExpr, 'function') || str_starts_with($valueExpr, 'class')) continue;

            $result['variables'][$name] = [
                'name' => $name,
                'expression' => $valueExpr,
                'value' => self::evaluateConstant($valueExpr),
            ];
        }

        // Extract top-level functions
        // Support both: function name() { ... } and fn() => ...
        preg_match_all('/(?:^|\n)\s*function\s+([a-zA-Z_]\w*)\s*\(/m', $phpCode, $fnMatches, PREG_SET_ORDER);

        foreach ($fnMatches as $m) {
            $name = $m[1];

            // Skip if it's a hook function
            if (in_array($name, ['onMount', 'onReady', 'onDestroy', 'onError', 'watch', 'computed'], true)) {
                continue;
            }

            $result['functions'][$name] = [
                'name' => $name,
                'body' => self::extractFunction($phpCode, $name),
            ];
        }

        // Extract hooks: onMount(function() { ... });
        $hookNames = ['onMount', 'onReady', 'onDestroy', 'onError'];
        foreach ($hookNames as $hook) {
            if (preg_match('/' . $hook . '\s*\(\s*function\s*\(\s*(.*?)\s*\)\s*\{/', $phpCode)) {
                $result['hooks'][$hook] = self::extractHookBody($phpCode, $hook);
            }
        }

        // Extract watchers: watch("email", function($new, $old) { ... });
        preg_match_all('/watch\s*\(\s*"([^"]+)"\s*,\s*function\s*\(([^)]*)\)\s*\{/', $phpCode, $watchMatches, PREG_SET_ORDER);
        foreach ($watchMatches as $m) {
            $result['hooks']['watch'][$m[1]] = [
                'property' => $m[1],
                'params' => trim($m[2]),
            ];
        }

        // Extract computed properties: computed("fullName", function() { ... });
        preg_match_all('/computed\s*\(\s*"([^"]+)"\s*,\s*function\s*\(([^)]*)\)\s*\{/', $phpCode, $compMatches, PREG_SET_ORDER);
        foreach ($compMatches as $m) {
            $result['hooks']['computed'][$m[1]] = [
                'name' => $m[1],
                'params' => trim($m[2]),
            ];
        }

        return $result;
    }

    /**
     * Generate a Component class from parsed procedural code.
     * 
     * Converts:
     *   $count = 0;
     *   function increment() { $count++; }
     * Into:
     *   public $count = 0;
     *   public function increment() { $this->count++; }
     */
    public static function generateClass(string $componentName, array $parsed, string $originalPhp): string
    {
        if ($parsed['hasClass']) {
            return $originalPhp; // Already a class, pass through
        }

        $propNames = array_keys($parsed['variables']);

        $code = "\nclass {$componentName} extends \\Kestrel\\Component\n";
        $code .= "{\n";

        // Generate properties from variables
        foreach ($parsed['variables'] as $name => $info) {
            $default = $info['expression'];
            $code .= "    public \${$name} = {$default};\n";
        }

        $code .= "\n";

        // Generate functions with variable rewriting.
        // NOTE: $info['body'] already includes the full `function name() {...}`
        // (extractFunction returns the signature + body), so we only prepend
        // the `public` visibility keyword — NOT another `function name`.
        foreach ($parsed['functions'] as $name => $info) {
            $body = $info['body'];
            // Rewrite bare $var to $this->var for component properties
            $body = self::rewriteVariables($body, $propNames);
            $code .= "    public " . $body . "\n\n";
        }

        // Generate onMount hook
        if (isset($parsed['hooks']['onMount'])) {
            $code .= "    public function mount(): void\n    {\n";
            $code .= "        {$parsed['hooks']['onMount']}\n";
            $code .= "    }\n\n";
        }

        // Generate onReady hook
        if (isset($parsed['hooks']['onReady'])) {
            $code .= "    public function ready(): void\n    {\n";
            $code .= "        {$parsed['hooks']['onReady']}\n";
            $code .= "    }\n\n";
        }

        // Generate onDestroy hook
        if (isset($parsed['hooks']['onDestroy'])) {
            $code .= "    public function destroy(): void\n    {\n";
            $code .= "        {$parsed['hooks']['onDestroy']}\n";
            $code .= "    }\n\n";
        }

        // Generate watch method
        if (isset($parsed['hooks']['watch'])) {
            $code .= "    public function watch(): array\n    {\n";
            $code .= "        return [\n";
            foreach ($parsed['hooks']['watch'] as $prop => $info) {
                $params = $info['params'] ?? '';
                $body = $info['body'] ?? '';
                $code .= "            '{$prop}' => function({$params}) {\n";
                $code .= "                {$body}\n";
                $code .= "            },\n";
            }
            $code .= "        ];\n";
            $code .= "    }\n\n";
        }

        // Generate computed properties method
        if (isset($parsed['hooks']['computed'])) {
            $code .= "    public function computedProperties(): array\n    {\n";
            $code .= "        return [\n";
            foreach ($parsed['hooks']['computed'] as $name => $info) {
                $body = $info['body'] ?? '';
                $code .= "            '{$name}' => function() {\n";
                $code .= "                {$body}\n";
                $code .= "            },\n";
            }
            $code .= "        ];\n";
            $code .= "    }\n\n";
        }

        $code .= "}\n";

        return $code;
    }

    /**
     * Evaluate a constant expression to its PHP value.
     */
    private static function evaluateConstant(string $expr): mixed
    {
        $expr = trim($expr);

        // Strings
        if ((str_starts_with($expr, '"') && str_ends_with($expr, '"')) ||
            (str_starts_with($expr, "'") && str_ends_with($expr, "'"))) {
            return substr($expr, 1, -1);
        }

        // Numbers
        if (is_numeric($expr)) {
            return str_contains($expr, '.') ? (float)$expr : (int)$expr;
        }

        // Booleans
        if (in_array($expr, ['true', 'false'], true)) return $expr === 'true';
        if ($expr === 'null') return null;

        // Arrays
        if (str_starts_with($expr, '[') && str_ends_with($expr, ']')) {
            return $expr; // Keep as expression
        }

        return $expr;
    }

    /**
     * Extract a function body from PHP code.
     */
    private static function extractFunction(string $phpCode, string $name): string
    {
        // Find the function start
        $pattern = '/function\s+' . preg_quote($name) . '\s*\(/';
        if (!preg_match($pattern, $phpCode, $m, PREG_OFFSET_CAPTURE)) {
            return "() {}";
        }

        $start = $m[0][1];
        // Find the opening parenthesis
        $pos = $start + strlen($m[0][0]);
        $parenCount = 1;
        $len = strlen($phpCode);

        // Read parameters until matching parenthesis
        while ($pos < $len && $parenCount > 0) {
            $ch = $phpCode[$pos];
            if ($ch === '(') $parenCount++;
            if ($ch === ')') $parenCount--;
            $pos++;
        }

        $signature = substr($phpCode, $start, $pos - $start);

        // Now read the body
        // Skip whitespace (space, tabs, newlines)
        while ($pos < $len && ($phpCode[$pos] === ' ' || $phpCode[$pos] === "\t" || $phpCode[$pos] === "\n" || $phpCode[$pos] === "\r")) {
            $pos++;
        }
        if ($pos < $len && $phpCode[$pos] === '{') {
            $braceCount = 1;
            $bodyStart = $pos;
            $pos++;

            while ($pos < $len && $braceCount > 0) {
                if ($phpCode[$pos] === '{') $braceCount++;
                if ($phpCode[$pos] === '}') $braceCount--;
                $pos++;
            }

            $body = substr($phpCode, $bodyStart, $pos - $bodyStart);
            return $signature . ' ' . $body;
        }

        return $signature . " {}";
    }

    /**
     * Extract a hook body.
     */
    private static function extractHookBody(string $phpCode, string $hook): string
    {
        $pattern = '/' . $hook . '\s*\(\s*function\s*\([^)]*\)\s*\{/';
        if (!preg_match($pattern, $phpCode, $m, PREG_OFFSET_CAPTURE)) {
            return '';
        }

        $start = $m[0][1];
        $pos = $start + strlen($m[0][0]);
        $braceCount = 1;
        $len = strlen($phpCode);

        while ($pos < $len && $braceCount > 0) {
            if ($phpCode[$pos] === '{') $braceCount++;
            if ($phpCode[$pos] === '}') $braceCount--;
            $pos++;
        }

        // Extract just the body (between the outer braces of the function)
        $full = substr($phpCode, $start, $pos - $start);
        // Remove the hook() wrapper, keep just the function body
        $bodyStart = strpos($full, '{');
        $bodyEnd = strrpos($full, '}');
        if ($bodyStart !== false && $bodyEnd !== false) {
            return trim(substr($full, $bodyStart + 1, $bodyEnd - $bodyStart - 1));
        }

        return '';
    }

    /**
     * Rewrite bare $variable references to $this->variable
     * for component property names inside function bodies.
     * 
     * This is what makes class-free syntax work:
     *   $count++  →  $this->count++
     * 
     * Only rewrites variables that were declared as component properties.
     * Skips $this, $GLOBALS, $_SERVER, etc.
     */
    private static function rewriteVariables(string $code, array $propNames): string
    {
        if (empty($propNames)) return $code;

        // Build a sorted list of property names (longest first to avoid partial matches)
        usort($propNames, fn($a, $b) => strlen($b) <=> strlen($a));

        foreach ($propNames as $prop) {
            // Replace $prop (but not $this->prop, $propSomething, etc.)
            // Uses word boundary assertions
            $pattern = '/(?<!\$)(?<!\$this->)(?<!\$GLOBALS\[)(?<!\$_)\$' . preg_quote($prop) . '\b(?!\()/';
            $code = preg_replace($pattern, '$this->' . $prop, $code);
        }

        // Fix double $this->$this-> (from over-rewriting)
        $code = str_replace('$this->$this->', '$this->', $code);

        return $code;
    }
}
