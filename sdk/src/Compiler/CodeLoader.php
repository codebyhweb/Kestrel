<?php

namespace Kestrel\Compiler;

/**
 * CodeLoader — loads compiled component code so its classes become available.
 * 
 * Compiled .vx code is a full PHP file (with <?php tag, namespace, inline
 * HTML sections). eval() cannot parse the <?php tag, so we write the code to
 * a cache file and require() it — which handles PHP tags, namespaces, and
 * inline HTML output correctly.
 * 
 * The class name includes a per-source hash (Home_Compiled_<hash>), so each
 * recompile is a distinct class and hot-swap keeps old instances alive.
 */
class CodeLoader
{
    /** Cache directory for compiled code */
    private static ?string $cacheDir = null;

    /**
     * Set the compiled-code cache directory (defaults to .kestrel/compiled).
     */
    public static function useCacheDir(string $dir): void
    {
        self::$cacheDir = $dir;
        if (!is_dir($dir)) mkdir($dir, 0777, true);
    }

    /**
     * Load compiled code, making its classes available.
     * 
     * @param string $code The compiled PHP source
     * @param string $className The class name it defines (for dedup + file name)
     */
    public static function load(string $code, string $className): void
    {
        // Already loaded in this process?
        if (class_exists($className, false)) {
            return;
        }

        $dir = self::$cacheDir ?? sys_get_temp_dir() . '/kestrel-compiled';
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $file = $dir . '/' . str_replace('\\', '_', $className) . '.php';
        file_put_contents($file, $code);
        require $file;
    }
}
