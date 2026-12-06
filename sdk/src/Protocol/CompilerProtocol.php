<?php

namespace Kestrel\Protocol;

use Kestrel\CompiledComponent;

/**
 * Compiler Protocol — transforms .vx → compiled component → .vxb bundle.
 * 
 * VXS Part II: the compiler never renders and never executes application
 * code. It produces IR and bundle payloads. Any compiler speaking this
 * protocol (human-written, future AI, third-party) is interchangeable.
 */
interface CompilerProtocol
{
    /**
     * Compile .vx source into a compiled component.
     */
    public function compile(string $source): CompiledComponent;

    /**
     * Produce a .vxb bundle payload from compiled components.
     * 
     * @param array $components Compiled component data
     * @return array Bundle payload per VXS Part VII
     */
    public function bundle(array $components): array;
}
