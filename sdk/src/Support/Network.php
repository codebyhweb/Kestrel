<?php

namespace Kestrel\Support;

/**
 * VSL: Network — network helpers.
 * 
 *   Network::isOnline()
 *   Network::ip()
 *   Network::latency()          // ms to 8.8.8.8, or null
 *   Network::hostname()
 */
class Network
{
    /**
     * Check basic network reachability (best-effort, non-blocking-ish).
     */
    public static function isOnline(): bool
    {
        return self::latency() !== null;
    }

    /**
     * The current machine's primary IP.
     */
    public static function ip(): string
    {
        if (isset($_SERVER['SERVER_ADDR'])) {
            return (string)$_SERVER['SERVER_ADDR'];
        }
        return gethostbyname(gethostname());
    }

    /**
     * The local hostname.
     */
    public static function hostname(): string
    {
        return gethostname();
    }

    /**
     * Round-trip latency to a host in milliseconds, or null on failure.
     */
    public static function latency(string $host = '8.8.8.8', int $timeoutSeconds = 1): ?float
    {
        $start = microtime(true);
        $fp = @fsockopen($host, 80, $errno, $errstr, $timeoutSeconds);

        if ($fp === false) {
            return null;
        }

        fclose($fp);
        return round((microtime(true) - $start) * 1000, 2);
    }

    /**
     * Make a simple HTTP request (fallback when the Http module is used).
     */
    public static function request(string $url, string $method = 'GET', array $headers = [], string $body = null): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", array_map(
                    fn($k, $v) => "{$k}: {$v}",
                    array_keys($headers),
                    array_values($headers)
                )),
                'content' => $body,
                'ignore_errors' => true,
                'timeout' => 10,
            ],
        ]);

        $result = @file_get_contents($url, false, $context);

        return [
            'body' => $result === false ? '' : $result,
            'status' => $result === false ? 0 : (int)(($http_response_header[0] ?? '') === '' ? 200 : self::parseStatus($http_response_header[0] ?? '')),
        ];
    }

    private static function parseStatus(string $statusLine): int
    {
        if (preg_match('/HTTP\/\d\.\d\s+(\d+)/', $statusLine, $m)) {
            return (int)$m[1];
        }
        return 200;
    }
}
