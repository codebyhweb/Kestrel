/**
 * Kestrel Frontend Runtime
 * 
 * Client-side reactivity engine for Kestrel components.
 * Handles event binding, two-way model sync, DOM patching,
 * timers, and background tasks.
 * 
 * Only the changed element is updated — not the whole page.
 */
window.kestrel = (() => {
    'use strict';

    const store = new Map();
    let pendingUpdates = new Set();
    let updateScheduled = false;

    // ──────────────────────────────────────────
    // Change Batching
    // ──────────────────────────────────────────

    function scheduleUpdate(componentId) {
        pendingUpdates.add(componentId);
        if (!updateScheduled) {
            updateScheduled = true;
            queueMicrotask(flushUpdates);
        }
    }

    function flushUpdates() {
        for (const componentId of pendingUpdates) {
            const state = store.get(componentId);
            if (!state) continue;
            if (state.onUpdate) {
                state.onUpdate(componentId, state.props);
            }
        }
        pendingUpdates.clear();
        updateScheduled = false;
    }

    // ──────────────────────────────────────────
    // Targeted DOM Patching
    // ──────────────────────────────────────────

    /**
     * Apply patches from the server-side runtime.
     * Only the changed elements are updated — nothing else.
     */
    function applyPatches(patches) {
        if (!Array.isArray(patches) || patches.length === 0) return;

        for (const patch of patches) {
            const { el, h } = patch;
            const target = document.querySelector(`[data-kestrel-el="${el}"]`);
            if (!target) {
                console.warn(`[Kestrel] Element not found: ${el}`);
                continue;
            }

            const temp = document.createElement('div');
            temp.innerHTML = h.trim();
            const newElement = temp.firstElementChild;

            if (!newElement) {
                target.textContent = h.trim();
                continue;
            }

            target.replaceWith(newElement);

            newElement.dispatchEvent(new CustomEvent('kestrel:patched', {
                detail: patch, bubbles: true,
            }));
        }
    }

    // ──────────────────────────────────────────
    // Event Handling
    // ──────────────────────────────────────────

    function handleEvent(eventType, method, element) {
        const componentId = element?.closest('[data-kestrel-id]')?.dataset?.kestrelId;
        if (!componentId) {
            console.warn(`[Kestrel] No component found for @${eventType}="${method}"`);
            return;
        }
        const detail = { componentId, event: eventType, method };
        document.dispatchEvent(new CustomEvent('kestrel:event', { detail }));
    }

    function handleModel(prop, value) {
        const element = event?.target;
        const componentId = element?.closest('[data-kestrel-id]')?.dataset?.kestrelId;
        const detail = { componentId, prop, value };
        document.dispatchEvent(new CustomEvent('kestrel:model', { detail }));
    }

    // ──────────────────────────────────────────
    // Component Lifecycle
    // ──────────────────────────────────────────

    function init(componentId, props = {}) {
        store.set(componentId, { props, onUpdate: null });
        const el = document.querySelector(`[data-kestrel-id="${componentId}"]`);
        if (el) {
            el.dataset.kestrelReady = 'true';
            el.dispatchEvent(new CustomEvent('kestrel:mounted', { detail: { componentId } }));
        }
    }

    function onUpdate(componentId, callback) {
        const state = store.get(componentId);
        if (state) state.onUpdate = callback;
    }

    function register(componentId, props = {}) {
        init(componentId, props);
    }

    // ──────────────────────────────────────────
    // Public API
    // ──────────────────────────────────────────

    return {
        event: handleEvent,
        model: handleModel,
        init,
        register,
        onUpdate,
        scheduleUpdate,
        applyPatches,
    };
})();
