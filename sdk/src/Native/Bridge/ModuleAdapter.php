<?php

namespace Kestrel\Native\Bridge;

use Kestrel\Protocol\ModuleProtocol;

/**
 * ModuleAdapter — bridges the legacy static Module API to the Module Protocol.
 * 
 * VXS Part VI: every module must speak the Module Protocol. Legacy modules
 * (e.g. `Camera extends Module` with static methods) are adapted so the
 * Kernel sees a uniform instance-based lifecycle:
 * 
 *   execute("capture", []) → Camera::capture()
 * 
 * This keeps the existing module ecosystem conforming without a rewrite.
 */
class ModuleAdapter implements ModuleProtocol
{
    private string $moduleClass;

    public function __construct(string $moduleClass)
    {
        $this->moduleClass = $moduleClass;
    }

    /**
     * The module's unique name.
     */
    public function name(): string
    {
        return forward_static_call([$this->moduleClass, 'name']);
    }

    /**
     * The module's semantic version.
     */
    public function version(): string
    {
        return method_exists($this->moduleClass, 'version')
            ? forward_static_call([$this->moduleClass, 'version'])
            : '0.0.0';
    }

    /**
     * Stage 1 — register adapters and permissions.
     */
    public function install(): void
    {
        if (method_exists($this->moduleClass, 'register')) {
            forward_static_call([$this->moduleClass, 'register']);
        }
    }

    /**
     * Stage 2 — load config.
     */
    public function initialize(array $config = []): void
    {
        if (method_exists($this->moduleClass, 'initialize')) {
            forward_static_call([$this->moduleClass, 'initialize'], $config);
        }
    }

    /**
     * Permissions this module requires.
     */
    public function permissions(): array
    {
        return forward_static_call([$this->moduleClass, 'permissions']);
    }

    /**
     * Stage 3 — serve public API calls.
     * 
     *   execute("capture")           → Camera::capture()
     *   execute("capture", [100, 2]) → Camera::capture(100, 2)
     */
    public function execute(string $method, array $params = []): mixed
    {
        $callable = [$this->moduleClass, $method];
        if (!is_callable($callable)) {
            throw new \BadMethodCallException(
                "Module '{$this->name()}' has no method '{$method}'."
            );
        }
        return $callable(...$params);
    }

    /**
     * Stage 4 — release resources.
     */
    public function dispose(): void
    {
        if (method_exists($this->moduleClass, 'dispose')) {
            forward_static_call([$this->moduleClass, 'dispose']);
        }
    }
}
