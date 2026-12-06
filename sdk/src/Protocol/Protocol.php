<?php

namespace Kestrel\Protocol;

/**
 * Kestrel Protocol — version registry.
 * 
 * Every protocol in Kestrel is versioned. This class declares the versions
 * this implementation conforms to, per the VXS specification.
 * 
 * A version bump is breaking; a minor is additive.
 * Bundles declare which protocol versions they require (Part VII).
 */
final class Protocol
{
    /** VXS specification version this implementation follows (frozen at 0.1) */
    public const VXS = '0.1';

    /** Parser protocol version */
    public const PARSER = 1;

    /** Compiler protocol version */
    public const COMPILER = 1;

    /** Kernel protocol version */
    public const KERNEL = 1;

    /** Renderer protocol version */
    public const RENDERER = 1;

    /** Native Bridge protocol version */
    public const BRIDGE = 1;

    /** Component lifecycle protocol version */
    public const COMPONENT = 1;

    /** State protocol version */
    public const STATE = 1;

    /** Module protocol version */
    public const MODULE = 1;

    /** Asset protocol version */
    public const ASSET = 1;

    /** Theme protocol version */
    public const THEME = 1;

    /** Navigation protocol version */
    public const NAVIGATION = 1;

    /**
     * All implemented protocol versions, keyed by name.
     */
    public static function versions(): array
    {
        return [
            'vxs' => self::VXS,
            'parser' => self::PARSER,
            'compiler' => self::COMPILER,
            'kernel' => self::KERNEL,
            'renderer' => self::RENDERER,
            'bridge' => self::BRIDGE,
            'component' => self::COMPONENT,
            'state' => self::STATE,
            'module' => self::MODULE,
            'asset' => self::ASSET,
            'theme' => self::THEME,
            'navigation' => self::NAVIGATION,
        ];
    }

    /**
     * Check that a required protocol version is satisfied.
     */
    public static function satisfies(string $name, int $required): bool
    {
        $versions = self::versions();
        $current = $versions[$name] ?? 0;
        return $current >= $required;
    }
}
