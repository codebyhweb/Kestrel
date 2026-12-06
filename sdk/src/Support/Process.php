<?php

namespace Kestrel\Support;

/**
 * VSL: Process — run external processes.
 * 
 *   Process::run('php -v')            // ['exitCode' => 0, 'output' => [...]]
 *   Process::isRunning($pid)
 *   Process::kill($pid)
 */
class Process
{
    /**
     * Run a command and wait for completion.
     * 
     * @return array{exitCode: int, output: array, error: array}
     */
    public static function run(string $command): array
    {
        $output = [];
        $error = [];
        $exitCode = 0;

        $descriptor = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptor, $pipes);

        if (!is_resource($process)) {
            return ['exitCode' => 1, 'output' => [], 'error' => ["Could not start process: {$command}"]];
        }

        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($stdout !== false) {
            $output = preg_split('/\r\n|\r|\n/', trim($stdout));
            $output = array_filter($output, fn($l) => $l !== '');
        }
        if ($stderr !== false) {
            $error = preg_split('/\r\n|\r|\n/', trim($stderr));
            $error = array_filter($error, fn($l) => $l !== '');
        }

        return ['exitCode' => $exitCode, 'output' => array_values($output), 'error' => array_values($error)];
    }

    /**
     * Start a background process and return its PID.
     */
    public static function start(string $command): int
    {
        $descriptor = [
            0 => ['file', 'NUL', 'r'],
            1 => ['file', 'NUL', 'w'],
            2 => ['file', 'NUL', 'w'],
        ];

        $process = proc_open($command, $descriptor, $pipes);
        if (!is_resource($process)) {
            throw new \RuntimeException("Could not start process: {$command}");
        }

        $status = proc_get_status($process);
        $pid = $status['pid'];

        // Keep a reference so the process isn't garbage collected
        self::$processes[$pid] = $process;

        return $pid;
    }

    /** Open processes for lifecycle management */
    private static array $processes = [];

    public static function isRunning(int $pid): bool
    {
        if (!isset(self::$processes[$pid])) return false;
        $status = proc_get_status(self::$processes[$pid]);
        return $status['running'] ?? false;
    }

    public static function kill(int $pid): void
    {
        if (isset(self::$processes[$pid])) {
            proc_terminate(self::$processes[$pid]);
            unset(self::$processes[$pid]);
        }
    }

    public static function env(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
    }
}
