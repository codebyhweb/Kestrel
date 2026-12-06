<?php

namespace Vexo\Support;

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
        (new \Vexo\Native\Clipboard())->copy($text);
    }

    public static function paste(): ?string
    {
        return (new \Vexo\Native\Clipboard())->paste();
    }

    public static function clear(): void
    {
        (new \Vexo\Native\Clipboard())->clear();
    }
}
