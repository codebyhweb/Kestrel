<?php

namespace Kestrel\Protocol;

/**
 * The Kestrel Runtime Contract — RFC-012.
 * 
 * The one-sentence contract:
 *   Everything is Executable PHP.
 * 
 * The positioning:
 *   The Native Runtime for PHP.
 * 
 * The runtime promises exactly five things (PROMISES), and every decision
 * must pass three rules (RULES). This class is the machine-readable form
 * of the constitution. Use it to document a component/API surface and to
 * validate that decisions respect the contract.
 */
final class RuntimeContract
{
    /** The one-sentence contract */
    public const CONTRACT = 'Everything is Executable PHP.';

    /** The positioning */
    public const POSITIONING = 'The Native Runtime for PHP.';

    /** The five runtime promises */
    public const PROMISES = [
        'execute_php' => 'Execute PHP. Plain PHP always works.',
        'observe_changes' => 'Observe changes. Property writes update the UI automatically.',
        'render_native_ui' => 'Render native UI. Semantic tags become native controls.',
        'call_native_apis' => 'Call native APIs. One API, every platform.',
        'preserve_state' => 'Preserve state. Navigate away and back — state survives.',
    ];

    /** The three rules (the constitution) */
    public const RULES = [
        'rule_1' => "Can this be written as normal PHP? If yes, don't invent syntax.",
        'rule_2' => 'Can the runtime do this automatically? If yes, don\'t ask the developer.',
        'rule_3' => 'Does this work the same on every platform? If no, hide the difference.',
    ];

    /** Promise keys (for programmatic checks) */
    public const P_EXECUTE = 'execute_php';
    public const P_OBSERVE = 'observe_changes';
    public const P_RENDER  = 'render_native_ui';
    public const P_CALL    = 'call_native_apis';
    public const P_STATE   = 'preserve_state';

    /** Rule keys */
    public const R_NO_SYNTAX     = 'rule_1';
    public const R_AUTOMATIC     = 'rule_2';
    public const R_HIDE_DIFF     = 'rule_3';

    /**
     * Check whether a proposed feature violates any of the Three Rules.
     * 
     * @param bool $needsNewSyntax    true if the feature invents syntax
     * @param bool $requiresManual    true if the runtime could do it automatically
     * @param bool $platformSpecific  true if behavior differs across platforms
     * @return array list of violated rules (empty = passes the constitution)
     */
    public static function assess(
        bool $needsNewSyntax = false,
        bool $requiresManual = false,
        bool $platformSpecific = false
    ): array {
        $violations = [];

        if ($needsNewSyntax) {
            $violations[] = self::RULES[self::R_NO_SYNTAX];
        }
        if ($requiresManual) {
            $violations[] = self::RULES[self::R_AUTOMATIC];
        }
        if ($platformSpecific) {
            $violations[] = self::RULES[self::R_HIDE_DIFF];
        }

        return $violations;
    }

    /**
     * Get a promise's description by key.
     */
    public static function promise(string $key): string
    {
        return self::PROMISES[$key] ?? '';
    }

    /**
     * Get a rule's text by key.
     */
    public static function rule(string $key): string
    {
        return self::RULES[$key] ?? '';
    }

    /**
     * The full contract as a structured array (for docs/DevTools).
     */
    public static function describe(): array
    {
        return [
            'contract' => self::CONTRACT,
            'positioning' => self::POSITIONING,
            'promises' => self::PROMISES,
            'rules' => self::RULES,
            'vxs' => Protocol::VXS,
        ];
    }
}
