<?php

namespace Kestrel\Protocol;

/**
 * Component Protocol — one lifecycle, no platform differences.
 * 
 * VXS Part III:
 * 
 *   create → mount → ready → update → sleep → resume → destroy
 * 
 * Every conforming component follows exactly this lifecycle, identical on
 * every platform. The runtime mediates all state changes (State Protocol).
 */
interface ComponentProtocol
{
    /** Lifecycle stage constants */
    public const STAGE_CREATE  = 'create';
    public const STAGE_MOUNT   = 'mount';
    public const STAGE_READY   = 'ready';
    public const STAGE_UPDATE  = 'update';
    public const STAGE_SLEEP   = 'sleep';
    public const STAGE_RESUME  = 'resume';
    public const STAGE_DESTROY = 'destroy';

    /**
     * Stage 1 — instance created, props applied, state initialized.
     */
    public function create(array $props = []);

    /**
     * Stage 2 — attached to the render tree, first layout/paint.
     */
    public function mount();

    /**
     * Stage 3 — fully interactive; watchers and timers active.
     */
    public function ready();

    /**
     * Stage 4 — a reactive change was applied to the UI.
     */
    public function update();

    /**
     * Stage 5 — app backgrounded; timers suspended.
     */
    public function sleep();

    /**
     * Stage 6 — app foregrounded; timers restored.
     */
    public function resume();

    /**
     * Stage 7 — removed; subscriptions and timers released.
     */
    public function destroy();
}
