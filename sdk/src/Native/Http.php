<?php

namespace Kestrel\Native;

/**
 * Kestrel Native — HTTP API.
 * 
 * Make HTTP requests from components.
 * Maps to fetch/XMLHttpRequest in the browser,
 * and native HTTP clients on mobile.
 */
class Http
{
    /**
     * Make a GET request.
     */
    public static function get(string $url, array $headers = []): Response
    {
        return self::request('GET', $url, null, $headers);
    }

    /**
     * Make a POST request.
     */
    public static function post(string $url, mixed $body = null, array $headers = []): Response
    {
        return self::request('POST', $url, $body, $headers);
    }

    /**
     * Make a PUT request.
     */
    public static function put(string $url, mixed $body = null, array $headers = []): Response
    {
        return self::request('PUT', $url, $body, $headers);
    }

    /**
     * Make a PATCH request.
     */
    public static function patch(string $url, mixed $body = null, array $headers = []): Response
    {
        return self::request('PATCH', $url, $body, $headers);
    }

    /**
     * Make a DELETE request.
     */
    public static function delete(string $url, array $headers = []): Response
    {
        return self::request('DELETE', $url, null, $headers);
    }

    /**
     * Make an HTTP request.
     */
    private static function request(string $method, string $url, mixed $body, array $headers): Response
    {
        // In production, this goes through the JS bridge or PHP's curl.
        // For now, we return a placeholder response.
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => self::formatHeaders($headers),
            CURLOPT_TIMEOUT => 30,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
        }

        $body = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return new Response($body, $statusCode, $error);
    }

    /**
     * Format headers for cURL.
     */
    private static function formatHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $key => $value) {
            $formatted[] = "{$key}: {$value}";
        }
        return $formatted;
    }
}

/**
 * Simple HTTP response wrapper.
 */
class Response
{
    private string $body;
    private int $statusCode;
    private ?string $error;

    public function __construct(string $body, int $statusCode, ?string $error = null)
    {
        $this->body = $body;
        $this->statusCode = $statusCode;
        $this->error = $error;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function json(): mixed
    {
        return json_decode($this->body, true);
    }

    public function status(): int
    {
        return $this->statusCode;
    }

    public function ok(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function error(): ?string
    {
        return $this->error;
    }
}
