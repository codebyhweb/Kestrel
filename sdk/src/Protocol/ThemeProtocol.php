<?php

namespace Kestrel\Protocol;

/**
 * Theme Protocol — the renderer receives a theme object.
 * 
 * VXS: the renderer never knows whether the theme is light, dark, system,
 * or custom. It simply receives a resolved theme and renders with its tokens.
 */
interface ThemeProtocol
{
    /**
     * Resolve the light theme.
     */
    public function light(): array;

    /**
     * Resolve the dark theme.
     */
    public function dark(): array;

    /**
     * Resolve the current system theme (auto).
     */
    public function system(): array;

    /**
     * Resolve a named custom theme.
     */
    public function custom(string $name): array;

    /**
     * Get a single design token by name (e.g. "color.primary").
     */
    public function token(string $name): mixed;
}
