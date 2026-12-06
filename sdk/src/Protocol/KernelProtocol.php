<?php

namespace Kestrel\Protocol;

/**
 * Kernel Protocol — the portable execution core.
 * 
 * VXS Part IV: the Kernel does one thing — execute a .vxb bundle.
 * It does not compile. It does not edit code. It only runs.
 * 
 * Any Kernel implementation speaking this protocol is interchangeable.
 */
interface KernelProtocol
{
    /**
     * Boot the Kernel — initialize sub-systems and PlatformAdapter.
     */
    public function boot(): void;

    /**
     * Load a .vxb bundle into the Kernel.
     */
    public function load(string $bundlePath): void;

    /**
     * Dispatch a URI to a rendered component.
     */
    public function dispatch(string $uri): string;

    /**
     * Render a component through the Kernel pipeline.
     */
    public function render(string $component): string;

    /**
     * Suspend the Kernel (app backgrounded).
     */
    public function suspend(): void;

    /**
     * Resume the Kernel (app foregrounded).
     */
    public function resume(): void;

    /**
     * Destroy the Kernel — release all resources.
     */
    public function destroy(): void;
}
