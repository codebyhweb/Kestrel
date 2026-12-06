<?php

namespace Kestrel\Support;

/**
 * VSL: Clipboard — device clipboard facade.
 * 
 *   Clipboard::copy('Hello')
 *   $text = Clipboard::paste()
 */
class Clipboard
{
    public static function copy(string $text): void
    {
        (new \Kestrel\Native\Clipboard())->copy($text);
    }

    public static function paste(): ?string
    {
        return (new \Kestrel\Native\Clipboard())->paste();
    }

    public static function clear(): void
    {
        (new \Kestrel\Native\Clipboard())->clear();
    }
}
