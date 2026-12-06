<?php

namespace Kestrel\Runtime;

/**
 * DOM Patcher — produces minimal patches for the frontend runtime.
 * 
 * After the ChangeDetector identifies which elements changed,
 * the DomPatcher generates a compact patch format that the
 * frontend (kestrel.js) can apply to the live DOM.
 * 
 * Only the changed elements are sent — nothing else.
 */
class DomPatcher
{
    /**
     * Serialize patches into a compact JSON format for the frontend.
     * 
     * @param array $patches From ChangeDetector::getPatches()
     * @return string JSON payload for kestrel.js
     */
    public static function serialize(array $patches): string
    {
        $payload = [];

        foreach ($patches as $patch) {
            $payload[] = [
                'el' => $patch['elementId'],
                'h' => $patch['html'],
                'p' => $patch['property'],
                'v' => $patch['newValue'],
            ];
        }

        return json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Generate JavaScript code that applies patches to the DOM.
     * 
     * This is what gets sent to the browser in an AJAX response:
     * 
     *   kestrel.examplelyPatches([
     *       { el: "h1_count", h: "<h1>6</h1>" }
     *   ]);
     */
    public static function toJavaScript(array $patches): string
    {
        if (empty($patches)) return '';

        $json = self::serialize($patches);

        return "kestrel.examplelyPatches({$json});";
    }

    /**
     * Generate compile-time element markers.
     * 
     * During compilation, each tracked element gets a unique ID:
     *   <h1 data-kestrel-el="h1_count">{{ $count }}</h1>
     * 
     * This ID is used by the runtime to locate and patch the element.
     */
    public static function elementMarker(string $elementId): string
    {
        return 'data-kestrel-el="' . $elementId . '"';
    }

    /**
     * Generate a hash for an element's current content.
     * Used to detect if an element actually changed (avoid unnecessary patches).
     */
    public static function contentHash(string $html): string
    {
        return md5($html);
    }
}
