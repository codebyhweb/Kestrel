<?php

namespace Kestrel\App;

use Kestrel\Component;

/**
 * Router Component — renders the matched route's component.
 * 
 * Used inside <App>:
 *   <App>
 *       <Router/>
 *   </App>
 * 
 * Routes are defined declaratively in route.vx:
 *   "/" => Home
 *   "/login" => Login
 */
class Router extends Component
{
    /** Registered routes: ['/' => 'Home', '/login' => 'Login'] */
    private static array $routes = [];

    /** Current matched component instance */
    private static ?Component $currentComponent = null;

    /** Current route params */
    private static array $currentParams = [];

    /**
     * Add a route.
     * 
     *   Router::add('/', 'Home');
     *   Router::add('/user/{id}', 'Profile');
     */
    public static function add(string $path, string $component): void
    {
        self::$routes[$path] = $component;
    }

    /**
     * Add multiple routes at once.
     */
    public static function addMany(array $routes): void
    {
        foreach ($routes as $path => $component) {
            self::$add($path, $component);
        }
    }

    /**
     * Navigate to a component (type-safe).
     * 
     *   navigate(Profile::class);
     *   navigate(Home::class);
     * 
     * Instead of:
     *   navigate("/profile");
     */
    public static function navigate(string $componentClass): void
    {
        // Find the route that maps to this component
        foreach (self::$routes as $path => $component) {
            if ($component === $componentClass || str_ends_with($component, $componentClass)) {
                // In web context, navigate via URL
                if (php_sapi_name() !== 'cli') {
                    header('Location: ' . $path);
                    exit;
                }
                return;
            }
        }
    }

    /**
     * Match a URI to a component name (without rendering).
     * 
     * Returns the component name, or null if no route matches.
     * Used by the Kernel to route through its own render pipeline.
     */
    public static function match(string $uri): ?string
    {
        $uri = '/' . trim($uri, '/');

        // Direct match
        if (isset(self::$routes[$uri])) {
            return self::$routes[$uri];
        }

        // Parameterised match: /user/{id}
        foreach (self::$routes as $route => $component) {
            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                self::$currentParams = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return $component;
            }
        }

        return null;
    }

    /**
     * Dispatch a URI to the matching component.
     * Returns the rendered component output.
     */
    public static function dispatch(string $uri): string
    {
        $component = self::match($uri);

        if ($component === null) {
            return '<h1>404 — Not Found</h1>';
        }

        return self::renderComponent($component);
    }

    /**
     * Instantiate and render a component by name.
     */
    private static function renderComponent(string $name): string
    {
        $namespace = 'Kestrel\\Components\\';
        $className = $namespace . str_replace('/', '\\', $name);

        if (!class_exists($className)) {
            return '<h1>404 — Component ' . $name . ' not found</h1>';
        }

        $component = new $className();
        $component->_boot();

        self::$currentComponent = $component;

        return $component->render();
    }

    /**
     * Get the current route parameters.
     */
    public static function params(): array
    {
        return self::$currentParams;
    }

    /**
     * Get all registered routes.
     */
    public static function all(): array
    {
        return self::$routes;
    }

    /**
     * Clear all routes (for testing).
     */
    public static function clear(): void
    {
        self::$routes = [];
        self::$currentComponent = null;
        self::$currentParams = [];
    }

    public function render(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        return self::dispatch($uri);
    }
}
