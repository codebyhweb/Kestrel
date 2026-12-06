<?php

namespace Kestrel\Protocol;

/**
 * Asset Protocol — image, video, font, SVG, JSON all go through one loader.
 * 
 * VXS: the Kernel and renderers never care what kind of asset it is.
 * They use the same interface for every type.
 */
interface AssetProtocol
{
    /**
     * Load an asset by path into a usable resource.
     */
    public function load(string $path): mixed;

    /**
     * Resolve an asset path to a loadable URI.
     */
    public function resolve(string $path): string;

    /**
     * Get the asset type: image|video|font|svg|json|other.
     */
    public function type(string $path): string;

    /**
     * Check whether an asset exists.
     */
    public function exists(string $path): bool;
}
