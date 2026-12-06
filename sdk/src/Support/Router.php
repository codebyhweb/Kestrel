<?php

namespace Kestrel\Support;

/**
 * VSL: Router — routing facade.
 * 
 *   Router::add('/profile', 'Profile')
 *   Router::match('/profile')     // "Profile" | null
 *   Router::navigate(Profile::class)
 *   Router::params()              // route parameters
 * 
 * Delegates to Kestrel\App\Router.
 */
class Router
{
    public static function add(string $path, string $component): void
    {
        \Kestrel\App\Router::add($path, $component);
    }

    public static function addMany(array $routes): void
    {
        \Kestrel\App\Router::addMany($routes);
    }

    public static function match(string $uri): ?string
    {
        return \Kestrel\App\Router::match($uri);
    }

    public static function navigate(string $componentClass): void
    {
        \Kestrel\App\Router::navigate($componentClass);
    }

    public static function params(): array
    {
        return \Kestrel\App\Router::params();
    }

    public static function current(): string
    {
        return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    }
}
