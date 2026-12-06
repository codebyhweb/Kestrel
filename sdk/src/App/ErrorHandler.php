<?php

namespace Kestrel\App;

/**
 * Kestrel Error Handler — beautiful, developer-friendly errors.
 * 
 * Instead of "Undefined variable..."
 * Kestrel shows:
 * 
 *   ❌ Component Error
 * 
 *   Component: Login.vx
 *   Line:      42
 *   Property:  $email
 *   Reason:    Property does not exist.
 * 
 *   💡 Did you mean: $username ?
 */
class ErrorHandler
{
    /** Whether to show detailed errors */
    private static bool $debug = true;

    /** Registered error handlers */
    private static array $handlers = [];

    /**
     * Initialize the error handler.
     * Registers PHP error/exception handlers.
     */
    public static function init(bool $debug = true): void
    {
        self::$debug = $debug;

        if ($debug) {
            set_error_handler([self::class, 'handleError']);
            set_exception_handler([self::class, 'handleException']);
        }
    }

    /**
     * Handle a PHP error.
     */
    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        // Deprecations (e.g. PHP 8.2 dynamic properties) should not abort
        // rendering — log them but keep the app running.
        if ($severity === E_DEPRECATED) {
            return true;
        }

        $error = [
            'type' => 'Error',
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'suggestion' => self::suggest($message),
        ];

        echo self::render($error);
        exit(1);
    }

    /**
     * Handle an uncaught exception.
     */
    public static function handleException(\Throwable $e): void
    {
        $error = [
            'type' => 'Exception',
            'class' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'suggestion' => self::suggest($e->getMessage()),
        ];

        echo self::render($error);
        exit(1);
    }

    /**
     * Handle a component-specific error.
     * 
     *   ErrorHandler::componentError('Login.vx', 42, '$email', 'Property does not exist', '$username');
     */
    public static function componentError(
        string $component,
        int $line,
        string $subject,
        string $reason,
        ?string $suggestion = null
    ): void {
        $error = [
            'type' => 'Component Error',
            'component' => $component,
            'line' => $line,
            'subject' => $subject,
            'reason' => $reason,
            'suggestion' => $suggestion,
        ];

        echo self::renderComponentError($error);
        exit(1);
    }

    /**
     * Render a beautiful error screen.
     */
    private static function render(array $error): string
    {
        if (!self::$debug) {
            return '<h1>Something went wrong.</h1>';
        }

        $file = $error['file'] ?? '';
        $component = $error['component'] ?? basename($file);
        $line = $error['line'] ?? 0;
        $message = $error['message'] ?? 'Unknown error';
        $suggestion = $error['suggestion'] ?? '';

        $suggestionHtml = $suggestion
            ? '<div style="margin-top:1rem;padding:0.75rem 1rem;background:#FEF3C7;border-radius:8px;border:1px solid #F59E0B;color:#92400E;">💡 <strong>Did you mean:</strong> ' . htmlspecialchars($suggestion) . ' ?</div>'
            : '';

        $traceText = $error['trace'] ?? '';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background: #0F172A;
            color: #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .error-card {
            max-width: 640px;
            width: 100%;
            background: #1E293B;
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid #334155;
        }
        .error-icon { font-size: 2rem; margin-bottom: 0.5rem; }
        .error-type {
            font-size: 0.8rem;
            color: #F87171;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
        }
        h1 { font-size: 1.25rem; margin: 0.25rem 0 1rem; }
        .detail { margin-bottom: 0.5rem; }
        .label { color: #94A3B8; font-size: 0.8rem; }
        .value {
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            background: #0F172A;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.9rem;
            display: inline-block;
        }
        .message {
            background: #0F172A;
            padding: 1rem;
            border-radius: 8px;
            margin: 0.75rem 0;
            font-family: monospace;
            font-size: 0.9rem;
            border-left: 3px solid #F87171;
            color: #FCA5A5;
        }
        .trace {
            margin-top: 1rem;
            font-size: 0.75rem;
            color: #64748B;
            max-height: 200px;
            overflow-y: auto;
        }
        .trace pre { font-family: monospace; white-space: pre-wrap; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon">❌</div>
        <div class="error-type">{$error['type']}</div>
        <h1>{$error['type']} in {$component}</h1>

        <div class="detail">
            <span class="label">Line:</span>
            <span class="value">{$line}</span>
        </div>

        <div class="message">{$message}</div>

        {$suggestionHtml}

        <div class="trace">
            <pre>{$traceText}</pre>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Render a component-specific error.
     */
    private static function renderComponentError(array $error): string
    {
        $suggestionHtml = isset($error['suggestion'])
            ? '<div style="margin-top:1rem;padding:0.75rem 1rem;background:#FEF3C7;border-radius:8px;border:1px solid #F59E0B;color:#92400E;">💡 <strong>Did you mean:</strong> ' . htmlspecialchars($error['suggestion']) . ' ?</div>'
            : '';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background: #0F172A;
            color: #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .error-card {
            max-width: 640px;
            width: 100%;
            background: #1E293B;
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid #334155;
        }
        .error-icon { font-size: 2rem; }
        .error-type { color: #F87171; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.05em; font-weight: 600; margin-top: 0.5rem; }
        h1 { font-size: 1.25rem; margin: 0.25rem 0 1rem; }
        .detail { margin-bottom: 0.5rem; }
        .label { color: #94A3B8; font-size: 0.8rem; }
        .value { font-family: monospace; background: #0F172A; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.9rem; display: inline-block; }
        .reason { background: #0F172A; padding: 1rem; border-radius: 8px; margin: 0.75rem 0; font-family: monospace; border-left: 3px solid #F87171; color: #FCA5A5; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon">❌</div>
        <div class="error-type">Component Error</div>
        <h1>Error in {$error['component']}</h1>
        <div class="detail"><span class="label">Line:</span> <span class="value">{$error['line']}</span></div>
        <div class="detail"><span class="label">Subject:</span> <span class="value">{$error['subject']}</span></div>
        <div class="reason">{$error['reason']}</div>
        {$suggestionHtml}
    </div>
</body>
</html>
HTML;
    }

    /**
     * Suggest a fix for common errors.
     */
    private static function suggest(string $message): ?string
    {
        // Undefined variable suggestions
        if (preg_match("/Undefined variable:?\s*\\$?(\w+)/i", $message, $m)) {
            return "Check that \${$m[1]} is declared as a public property in your component.";
        }

        // Undefined property suggestions
        if (preg_match("/Undefined property:.*::\\$(\w+)/i", $message, $m)) {
            return "Add 'public \${$m[1]};' to your component class.";
        }

        // Class not found
        if (preg_match("/Class\s+\"([^\"]+)\"\s+not\s+found/i", $message, $m)) {
            return "Create a component at components/{$m[1]}.vx or check the namespace.";
        }

        // Method not found
        if (preg_match("/Call to undefined method.*::(\w+)\(/i", $message, $m)) {
            return "Define a public function {$m[1]}() in your component.";
        }

        return null;
    }

    /**
     * Register a custom error handler.
     */
    public static function register(string $name, callable $handler): void
    {
        self::$handlers[$name] = $handler;
    }

    /**
     * Toggle debug mode.
     */
    public static function setDebug(bool $debug): void
    {
        self::$debug = $debug;
    }
}
