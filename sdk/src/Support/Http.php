<?php

namespace Vexo\Support;

/**
 * VSL: Http — HTTP client facade.
 * 
 *   $res = Http::get('https://api.example.com/users');
 *   $res = Http::post('https://api.example.com/users', ['name' => 'Ada']);
 * 
 * Delegates to the platform-native Http module.
 */
class Http
{
    public static function get(string $url, array $headers = []): mixed
    {
        return (new \Vexo\Native\Http())->get($url, $headers);
    }

    public static function post(string $url, array $data = [], array $headers = []): mixed
    {
        return (new \Vexo\Native\Http())->post($url, $data, $headers);
    }

    public static function put(string $url, array $data = [], array $headers = []): mixed
    {
        return (new \Vexo\Native\Http())->put($url, $data, $headers);
    }

    public static function patch(string $url, array $data = [], array $headers = []): mixed
    {
        return (new \Vexo\Native\Http())->patch($url, $data, $headers);
    }

    public static function delete(string $url, array $headers = []): mixed
    {
        return (new \Vexo\Native\Http())->delete($url, $headers);
    }
}
