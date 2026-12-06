<?php

namespace Kestrel;

/**
 * Kestrel Router.
 * 
 * Maps URIs to component names.
 * Supports simple string routes and parameterised routes.
 */
class Router
{
    /**
     * Registered routes: ['/' => 'Home', '/login' => 'Login', ...]
     */
    private array $routes = [];

    /**
     * Add a route.
     * 
     * Route::get("/", "Home");
     * Route::get("/", Home::class);
     */
    public function add(string $uri, string $component): self
    {
        $uri = '/' . trim($uri, '/');
        $this->routes[$uri] = $component;
        return $this;
    }

    /**
     * Dispatch a method + URI to a component name.
     * Returns the component name or null if no match.
     */
    public function dispatch(string $method, string $uri): ?string
    {
        $uri = '/' . trim($uri, '/');

        // Direct match
        if (isset($this->routes[$uri])) {
            return $this->routes[$uri];
        }

        // Parameterised match — support /user/{id}
        foreach ($this->routes as $route => $component) {
            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                // Store params for the component
                $_REQUEST['_route_params'] = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return $component;
            }
        }

        return null;
    }

    /**
     * Get all registered routes.
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
