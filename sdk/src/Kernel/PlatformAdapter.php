<?php

namespace Kestrel\Kernel;

/**
 * PlatformAdapter — interface for platform-specific adapters.
 * 
 * Implementations live in the native layer (Java/Swift/C++/JS) and
 * provide the minimal glue required to render native widgets, listen to
 * input events, and invoke platform APIs.
 */
abstract class PlatformAdapter
{
    /**
     * Create an adapter for a named platform.
     */
    public static function forPlatform(string $platform): ?PlatformAdapter
    {
        // Return a lightweight PHP stub for non-native environments
        switch ($platform) {
            case 'android':
                return new WebStubAdapter();
            case 'ios':
                return new WebStubAdapter();
            case 'windows':
                return new WebStubAdapter();
            case 'linux':
                return new WebStubAdapter();
            case 'macos':
                return new WebStubAdapter();
            case 'web':
            default:
                return new WebStubAdapter();
        }
    }

    /**
     * Render a component instance to native widgets (or HTML for web).
     */
    abstract public function render(object $instance): string;
}

/**
 * A minimal Web stub adapter that renders via the component's render().
 * This is used by PHP-only environments (dev server) and tests.
 */
class WebStubAdapter extends PlatformAdapter
{
    public function render(object $instance): string
    {
        if (method_exists($instance, 'render')) {
            return $instance->render();
        }
        return '';
    }
}
