<?php

/**
 * Vexo Global Helper Functions — Principle #7.
 * 
 * Native APIs should feel like PHP.
 * 
 *   camera()->capture();
 *   gps()->current();
 *   storage()->put('key', $value);
 *   clipboard()->copy('text');
 *   notification()->show('Title', 'Body');
 *   http()->get('https://...');
 *   state('app');
 */

use Vexo\State;
use Vexo\Manifest;
use Vexo\Native\Camera;
use Vexo\Native\Location;
use Vexo\Native\Storage;
use Vexo\Native\Notification;
use Vexo\Native\Http;
use Vexo\Native\Clipboard;
use Vexo\Support\Collection;
use Vexo\Support\Cache;
use Vexo\Support\Config;
use Vexo\Support\Env;

// ──────────────────────────────────────────────
// VSL Global Helpers (RFC-013)
// The Vexo Standard Library should feel like PHP itself.
// ──────────────────────────────────────────────

if (!function_exists('collect')) {
    /**
     * Create a Collection.
     * 
     *   $users = collect($users)->where('active', true)->sortBy('name');
     */
    function collect(mixed $items = []): Collection
    {
        return Collection::make($items);
    }
}

if (!function_exists('validate')) {
    /**
     * Validate data against rules.
     * Returns an array of field errors (empty = valid).
     * 
     *   $errors = validate(['email' => 'required|email'], $input);
     */
    function validate(array $data, array $rules, array $messages = []): array
    {
        return \Vexo\Support\Validator::make($data, $rules, $messages);
    }
}

if (!function_exists('env')) {
    /**
     * Get an environment variable.
     * 
     *   $mode = env('APP_ENV', 'development');
     */
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    /**
     * Get a configuration value from vexo.yaml.
     * 
     *   $port = config('server.port', 2727);
     */
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('cache')) {
    /**
     * Get a cached value or the cache facade.
     * 
     *   cache('stats', $value);        // put
     *   $stats = cache('stats');       // get
     *   cache()->remember(...);        // facade
     */
    function cache(string $key = null, mixed $value = null, int $ttl = 0): mixed
    {
        if ($key === null) {
            return new Cache();
        }
        if (func_num_args() > 1) {
            Cache::put($key, $value, $ttl);
            return null;
        }
        return Cache::get($key);
    }
}

if (!function_exists('logger')) {
    /**
     * Get the VSL Logger.
     * 
     *   logger()->info('Hello');
     *   logger()->error('Failed');
     */
    function logger(): \Vexo\Support\Logger
    {
        return new \Vexo\Support\Logger();
    }
}

if (!function_exists('state')) {
    /**
     * Get or create a global state store.
     * 
     *   $app = state("app");
     *   $app->user = $user;
     *   echo $app->user;
     */
    function state(string $name): \Vexo\StateStore
    {
        return State::get($name);
    }
}

if (!function_exists('camera')) {
    /**
     * Access the device camera.
     * 
     *   $photo = camera()->capture();
     *   $video = camera()->record(15);
     */
    function camera(): Camera
    {
        return new Camera();
    }
}

if (!function_exists('gps')) {
    /**
     * Access device GPS/location.
     * 
     *   $pos = gps()->current();
     *   $dist = gps()->distance($lat1, $lng1, $lat2, $lng2);
     */
    function gps(): Location
    {
        return new Location();
    }
}

if (!function_exists('storage')) {
    /**
     * Access persistent key-value storage.
     * 
     *   storage()->put('token', $token);
     *   $token = storage()->get('token');
     *   storage()->remove('token');
     */
    function storage(): Storage
    {
        return new Storage();
    }
}

if (!function_exists('notification')) {
    /**
     * Show device notifications.
     * 
     *   notification()->show('Hello', 'World');
     *   notification()->toast('Saved!', 'success');
     *   notification()->alert('Are you sure?');
     */
    function notification(): Notification
    {
        return new Notification();
    }
}

if (!function_exists('http')) {
    /**
     * Make HTTP requests.
     * 
     *   $res = http()->get('https://api.example.com/users');
     *   $res = http()->post('https://api.example.com/users', $data);
     */
    function http(): Http
    {
        return new Http();
    }
}

if (!function_exists('clipboard')) {
    /**
     * Access the device clipboard.
     * 
     *   clipboard()->copy('Hello');
     *   $text = clipboard()->paste();
     */
    function clipboard(): Clipboard
    {
        return new Clipboard();
    }
}

if (!function_exists('manifest')) {
    /**
     * Access the application manifest (vexo.yaml).
     * 
     *   manifest()->name();         // "My App"
     *   manifest()->version();      // "1.0.0"
     *   manifest()->hasModule('camera');  // true
     *   manifest()->permissions();  // ['camera', 'location']
     */
    function manifest(): Manifest
    {
        return app()->manifest();
    }
}

if (!function_exists('dd')) {
    /**
     * Dump and die — Vexo debug helper.
     */
    function dd(mixed ...$values): void
    {
        foreach ($values as $v) {
            var_dump($v);
        }
        exit(1);
    }
}

if (!function_exists('dumps')) {
    /**
     * Dump to the Vexo debug console (non-blocking).
     */
    function dumps(mixed ...$values): void
    {
        foreach ($values as $v) {
            echo '<!-- VEXO_DEBUG: ' . json_encode($v) . ' -->' . "\n";
        }
    }
}

if (!function_exists('app')) {
    /**
     * Get the central Vexo App facade.
     *
     * The AppFacade delegates to the Kernel while preserving the
     * stable `app()` API for developers.
     */
    function app(): \Vexo\App\AppFacade
    {
        return \Vexo\App\AppFacade::instance();
    }
}

if (!function_exists('debug')) {
    /**
     * Log a debug value to DevTools.
     * 
     *   debug($user);
     *   debug($items, 'Cart Items');
     */
    function debug(mixed $data, string $label = ''): void
    {
        \Vexo\DevTools\Logger::debug($data, $label);
    }
}

if (!function_exists('log')) {
    /**
     * Log a message to DevTools.
     * 
     *   log('Login successful');
     *   log('User updated', 'info');
     *   log('Something might be wrong', 'warn');
     *   log('Failed to connect', 'error');
     */
    function log(string $message, string $level = 'info'): void
    {
        \Vexo\DevTools\Logger::log($message, $level);
    }
}
