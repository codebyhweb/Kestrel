<?php

namespace Kestrel;

use Kestrel\Router;
use Kestrel\Manifest;
use Kestrel\Compiler\ComponentCompiler;

/**
 * Kestrel Application Kernel.
 * 
 * Bootstraps the framework, loads components from pages/ and components/,
 * and dispatches the request to the matched page component.
 * 
 *   pages/       ← Route-dispatched components
 *   components/  ← Reusable UI components
 *   services/    ← Business logic
 *   android/     ← Android native code
 *   ios/         ← iOS native code
 *   web/         ← Web-specific assets
 *   kestrel.yaml    ← Configuration (or kestrel.json)
 */
class Application
{
    private Router $router;
    private string $pagesPath;
    private string $componentsPath;
    private array $componentManifest = [];
    private ?Manifest $kestrelManifest = null;

    public function __construct(string $pagesPath = null, string $componentsPath = null)
    {
        $base = getcwd();
        $this->kestrelManifest = Manifest::load($base);
        $this->pagesPath = $pagesPath ?? $base . '/pages';
        $this->componentsPath = $componentsPath ?? $base . '/components';
        $this->router = new Router();
    }

    /**
     * Get the Kestrel Application Manifest (kestrel.yaml).
     */
    public function manifest(): ?Manifest
    {
        return $this->kestrelManifest;
    }

    /**
     * Get the router instance.
     */
    public function router(): Router
    {
        return $this->router;
    }

    /**
     * Register routes from a kestrel.json or inline array.
     */
    public function withRoutes(array $routes): self
    {
        foreach ($routes as $uri => $component) {
            $this->router->add($uri, $component);
        }
        return $this;
    }

    /**
     * Build the component manifest.
     * Scans both pages/ and components/ directories for .vx files.
     * Pages take priority for route resolution.
     */
    public function buildManifest(): array
    {
        $this->componentManifest = [];
        $this->scanDirectory($this->pagesPath);
        $this->scanDirectory($this->componentsPath);
        return $this->componentManifest;
    }

    /**
     * Scan a directory for .vx files and add to manifest.
     */
    private function scanDirectory(string $path): void
    {
        if (!is_dir($path)) return;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'vx' || $file->getExtension() === 'kestrel') {
                $relativePath = $iterator->getSubPathname();
                $componentName = pathinfo($relativePath, PATHINFO_FILENAME);

                // Don't overwrite if already registered (pages have priority)
                if (!isset($this->componentManifest[$componentName])) {
                    $this->componentManifest[$componentName] = [
                        'path' => $file->getRealPath(),
                        'relative' => $relativePath,
                        'source' => str_contains($file->getRealPath(), $this->pagesPath) ? 'pages' : 'components',
                        'compiled' => false,
                    ];
                }
            }
        }
    }

    /**
     * Compile a specific component by name.
     */
    public function compile(string $componentName): ?CompiledComponent
    {
        $manifest = $this->componentManifest ?: $this->buildManifest();

        if (!isset($manifest[$componentName])) {
            throw new \RuntimeException("Component '{$componentName}' not found. Searched pages/ and components/.");
        }

        $compiler = new ComponentCompiler($manifest[$componentName]['path'], $this->componentsPath);
        $compiled = $compiler->compile();

        $this->componentManifest[$componentName]['compiled'] = true;

        return $compiled;
    }

    /**
     * Compile all components in the manifest.
     */
    public function compileAll(): array
    {
        $this->buildManifest();
        $compiled = [];

        foreach ($this->componentManifest as $name => $info) {
            $compiled[$name] = $this->compile($name);
        }

        return $compiled;
    }

    /**
     * Resolve a component name to its compiled class name.
     */
    public function resolveComponent(string $name): string
    {
        $name = str_replace('/', '\\', $name);
        return "Kestrel\\Components\\{$name}";
    }

    /**
     * Run the application — match the request and render the component.
     */
    public function run(string $method = 'GET', string $uri = '/'): string
    {
        $this->buildManifest();

        $handler = $this->router->dispatch($method, $uri);

        if ($handler === null) {
            return $this->renderNotFound();
        }

        $compiled = $this->compile($handler);
        $className = $compiled->getClassName();

        if (!class_exists($className, false)) {
            eval($compiled->getCode());
        }

        $component = new $className();
        $component->_boot();

        return $component->render();
    }

    /**
     * Render a 404 page.
     */
    private function renderNotFound(): string
    {
        return '<h1>404 — Component Not Found</h1>';
    }

    /**
     * Get the manifest.
     */
    public function getComponentManifest(): array
    {
        return $this->componentManifest;
    }

    /**
     * Get the pages path.
     */
    public function getPagesPath(): string
    {
        return $this->pagesPath;
    }

    /**
     * Get the components path.
     */
    public function getComponentsPath(): string
    {
        return $this->componentsPath;
    }
}
