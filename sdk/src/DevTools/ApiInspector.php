<?php

namespace Kestrel\DevTools;

/**
 * API Inspector — intercept and inspect all HTTP requests.
 * 
 *   network.requests → All captured requests
 *   network.request  → Detail of a specific request
 *   network.clear    → Clear request log
 *   network.simulate → Set network condition
 */
class ApiInspector implements InspectorInterface
{
    /** Captured requests */
    private static array $requests = [];

    /** Max stored requests */
    private static int $maxRequests = 200;

    /** Network condition: 'online', '3g', '4g', 'offline' */
    private static string $networkCondition = 'online';

    public function name(): string { return 'Network'; }

    public function actions(): array
    {
        return ['requests', 'request', 'clear', 'simulate', 'condition'];
    }

    /**
     * Capture an HTTP request.
     */
    public static function capture(string $method, string $url, int $status, float $duration, ?array $requestHeaders = null, ?string $responseBody = null): void
    {
        self::$requests[] = [
            'id' => uniqid('req_', true),
            'method' => $method,
            'url' => $url,
            'status' => $status,
            'duration' => round($duration * 1000, 1) . 'ms',
            'requestHeaders' => $requestHeaders,
            'responseBody' => $responseBody ? substr($responseBody, 0, 10000) : null,
            'time' => date('H:i:s'),
        ];

        if (count(self::$requests) > self::$maxRequests) {
            array_shift(self::$requests);
        }

        InspectorProtocol::emit('network.request', end(self::$requests));
    }

    public function handle(string $action, array $params = []): mixed
    {
        return match ($action) {
            'requests' => self::$requests,
            'request' => $this->getRequest($params['id'] ?? ''),
            'clear' => self::$requests = [],
            'simulate' => $this->setCondition($params['condition'] ?? 'online'),
            'condition' => self::$networkCondition,
            default => ['error' => "Unknown action: {$action}"],
        };
    }

    private function getRequest(string $id): ?array
    {
        foreach (self::$requests as $req) {
            if ($req['id'] === $id) return $req;
        }
        return null;
    }

    private function setCondition(string $condition): array
    {
        $valid = ['online', '3g', '4g', '5g', 'wifi', 'offline'];
        if (!in_array($condition, $valid, true)) {
            return ['error' => "Invalid condition. Valid: " . implode(', ', $valid)];
        }

        self::$networkCondition = $condition;
        return ['success' => true, 'condition' => $condition];
    }
}
