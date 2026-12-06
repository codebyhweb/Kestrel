<?php

namespace Kestrel\Protocol;

/**
 * Module Protocol — every module looks identical to the Kernel.
 * 
 * VXS Part VI:
 * 
 *   module.yaml → install → initialize → execute → dispose
 * 
 * The Kernel never cares what the module does (camera, sqlite, AI, maps).
 * It only cares that the module follows the protocol.
 */
interface ModuleProtocol
{
    /**
     * The module's unique name (e.g. "camera").
     */
    public function name(): string;

    /**
     * The module's semantic version.
     */
    public function version(): string;

    /**
     * Stage 1 — register adapters and permissions with the system.
     */
    public function install(): void;

    /**
     * Stage 2 — load config, acquire native resources.
     */
    public function initialize(array $config = []): void;

    /**
     * Permissions this module requires (Part VI section 3).
     */
    public function permissions(): array;

    /**
     * Stage 3 — serve public API calls (any number).
     */
    public function execute(string $method, array $params = []): mixed;

    /**
     * Stage 4 — release all resources.
     */
    public function dispose(): void;
}
