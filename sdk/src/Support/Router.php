<?php

namespace Vexo\Support;

/**
 * VSL: Router — routing facade.
 * 
 *   Router::add('/profile', 'Profile')
 *   Router::match('/profile')     // "Profile" | null
 *   Router::navigate(Profile::class)
 *   Router::params()              // route parameters
 * 
 * Delegates to Vexo\App\Router.
 */
class Router
{
    public static function add(string $path, string $component): void
    {
        \Vexo\App\Router::add($path, $component);
    }

    public static function addMany(array $routes): void
    {
        \Vexo\App\Router::addMany($routes);
    }

    public static function match(string $uri): ?string
    {
        return \Vexo\App\Router::match($uri);
    }

    public static function navigate(string $componentClass): void
    {
        \Vexo\App\Router::navigate($componentClass);
    }

    public static function params(): array
    {
        return \Vexo\App\Router::params();
    }

    public static function current(): string
    {
        return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    }
}
