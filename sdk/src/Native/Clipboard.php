<?php

namespace Kestrel\Native;

/**
 * Kestrel Native — Clipboard API.
 * 
 *   clipboard()->copy('Hello');
 *   $text = clipboard()->paste();
 */
class Clipboard
{
    /**
     * Copy text to clipboard.
     */
    public function copy(string $text): void
    {
        self::bridge('copy', ['text' => $text]);
    }

    /**
     * Paste text from clipboard.
     */
    public function paste(): ?string
    {
        return self::bridge('paste');
    }

    /**
     * Clear clipboard contents.
     */
    public function clear(): void
    {
        self::bridge('clear');
    }

    private static function bridge(string $action, array $params = []): mixed
    {
        return "kestrel://clipboard/{$action}?" . http_build_query($params);
    }
}
