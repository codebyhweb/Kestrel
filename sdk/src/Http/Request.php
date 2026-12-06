<?php

namespace Kestrel\Http;

/**
 * Kestrel HTTP Request.
 * 
 * Wraps the incoming HTTP request with a clean API.
 */
class Request
{
    private array $query;
    private array $body;
    private array $files;
    private array $server;
    private array $headers;
    private array $params = [];

    public function __construct()
    {
        $this->query = $_GET;
        $this->body = $_POST;
        $this->files = $_FILES;
        $this->server = $_SERVER;
        $this->headers = $this->parseHeaders();
    }

    /**
     * Create a request from globals.
     */
    public static function capture(): self
    {
        return new self();
    }

    /**
     * Get a query parameter.
     */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Get a body parameter.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    /**
     * Get all input data.
     */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * Get a route parameter.
     */
    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    /**
     * Set route parameters.
     */
    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    /**
     * Get the request method.
     */
    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Get the request URI.
     */
    public function uri(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH);
        return '/' . trim($uri ?? '', '/');
    }

    /**
     * Get a header value.
     */
    public function header(string $key, mixed $default = null): mixed
    {
        return $this->headers[strtolower($key)] ?? $default;
    }

    /**
     * Check if the request expects JSON.
     */
    public function expectsJson(): bool
    {
        $accept = $this->header('Accept', '');
        return str_contains($accept, 'application/json');
    }

    /**
     * Get the request body as JSON.
     */
    public function json(): mixed
    {
        $raw = file_get_contents('php://input');
        return json_decode($raw, true);
    }

    /**
     * Parse headers from $_SERVER.
     */
    private function parseHeaders(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $header = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$header] = $value;
            }
        }
        return $headers;
    }
}
