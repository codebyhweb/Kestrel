<?php

namespace Kestrel\Protocol;

/**
 * Navigation Protocol — the Kernel only knows abstract navigation.
 * 
 * VXS: instead of Android Activities, iOS ViewControllers, or Windows
 * Windows, the Kernel only knows Page/Push/Replace/Pop/Dialog/Sheet.
 * Adapters translate to platform-native navigation.
 */
interface NavigationProtocol
{
    /**
     * Push a page onto the navigation stack.
     */
    public function push(string $page, array $params = []): void;

    /**
     * Replace the current page (no history entry).
     */
    public function replace(string $page, array $params = []): void;

    /**
     * Pop the current page.
     */
    public function pop(): void;

    /**
     * Show a modal dialog.
     */
    public function showDialog(string $title, string $content = ''): void;

    /**
     * Show a modal sheet (bottom sheet on mobile).
     */
    public function showSheet(string $page): void;
}
