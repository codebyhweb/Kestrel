<?php

/**
 * Kestrel Standard Library (VSL) test — RFC-013.
 * 
 * Usage:
 *   php tests/kernel/vsl_test.php
 */

require __DIR__ . '/bootstrap.php';

// Run against the framework app so manifest-dependent APIs (Config, App, Theme)
// resolve the real kestrel.yaml.
chdir(dirname(__DIR__, 2) . '/framework');

use Kestrel\Support\Collection;
use Kestrel\Support\Str;
use Kestrel\Support\Arr;
use Kestrel\Support\Json;
use Kestrel\Support\Date;
use Kestrel\Support\Color;
use Kestrel\Support\Crypto;
use Kestrel\Support\Validator;
use Kestrel\Support\Env;
use Kestrel\Support\Config;
use Kestrel\Support\Path;
use Kestrel\Support\File;
use Kestrel\Support\Cache;
use Kestrel\Support\Queue;
use Kestrel\Support\Theme;
use Kestrel\Support\App;
use Kestrel\Support\Platform;

$pass = 0;
$fail = 0;

function check(string $label, bool $condition): void
{
    global $pass, $fail;
    if ($condition) {
        $pass++;
        echo "  ✓ {$label}\n";
    } else {
        $fail++;
        echo "  ✗ {$label}\n";
    }
}

echo "🧰 Kestrel Standard Library (VSL) Test\n\n";

// ──────────────────────────────────────────────
// Collection
// ──────────────────────────────────────────────
echo "1. Collection\n";
$users = collect([
    ['name' => 'Ada', 'active' => true, 'age' => 36],
    ['name' => 'Bob', 'active' => false, 'age' => 25],
    ['name' => 'Cy', 'active' => true, 'age' => 41],
]);

check('collect() returns Collection', $users instanceof Collection);
check('count() = 3', $users->count() === 3);
check('where active', $users->where('active', true)->count() === 2);
check('sortBy name asc', $users->sortBy('name')->first()['name'] === 'Ada');
check('pluck names', $users->pluck('name')->all() === ['Ada', 'Bob', 'Cy']);
check('map upper', collect(['a','b'])->map(fn($v) => strtoupper($v))->all() === ['A', 'B']);
check('filter even', collect([1,2,3,4])->filter(fn($v) => $v % 2 === 0)->values()->all() === [2, 4]);
check('sum', collect([1,2,3])->sum() === 6);
check('avg', collect([2,4])->avg() === 3.0);
check('unique', collect([1,1,2,3,3])->unique()->all() === [1,2,3]);
check('firstWhere', $users->firstWhere('name', 'Bob')['age'] === 25);
check('implode', collect(['a','b','c'])->implode('-') === 'a-b-c');
check('chunk', collect([1,2,3,4])->chunk(2)->count() === 2);
check('contains', collect([1,2])->contains(2) === true);
check('isEmpty false', collect([1])->isEmpty() === false);
check('toJson', collect(['a'=>1])->toJson() === '{"a":1}');

// ──────────────────────────────────────────────
// Str
// ──────────────────────────────────────────────
echo "\n2. Str\n";
check('slug', Str::slug('Hello World') === 'hello-world');
check('camel', Str::camel('user_name') === 'userName');
check('snake', Str::snake('userName') === 'user_name');
check('studly', Str::studly('user_name') === 'UserName');
check('title', Str::title('hello world') === 'Hello World');
check('limit', Str::limit('abcdefghij', 5) === 'abcde...');
check('contains', Str::contains('hello', 'ell') === true);
check('startsWith', Str::startsWith('hello', 'he') === true);
check('random length', strlen(Str::random(24)) === 24);
check('isEmail', Str::isEmail('a@b.com') === true);

// ──────────────────────────────────────────────
// Arr
// ──────────────────────────────────────────────
echo "\n3. Arr\n";
$nested = ['server' => ['port' => 2727]];
check('dot get', Arr::get($nested, 'server.port') === 2727);
check('dot get default', Arr::get($nested, 'server.host', 'localhost') === 'localhost');
check('dot flatten', Arr::dot(['a' => ['b' => 1]]) === ['a.b' => 1]);
$undotted = ['a.b' => 1];
check('undot', Arr::undot($undotted) === ['a' => ['b' => 1]]);
check('only', Arr::only(['a'=>1,'b'=>2,'c'=>3], ['a','c']) === ['a'=>1,'c'=>3]);
check('except', Arr::except(['a'=>1,'b'=>2], ['b']) === ['a'=>1]);
check('isAssoc', Arr::isAssoc(['a'=>1]) === true);
check('wrap scalar', Arr::wrap(5) === [5]);

// ──────────────────────────────────────────────
// Json
// ──────────────────────────────────────────────
echo "\n4. Json\n";
check('encode', Json::encode(['a'=>1]) === '{"a":1}');
check('decode assoc', Json::decode('{"a":1}') === ['a'=>1]);
check('isJson true', Json::isJson('{"a":1}') === true);
check('isJson false', Json::isJson('not json') === false);
check('roundtrip', Json::decode(Json::encode(['x'=>[1,2,3]])) === ['x'=>[1,2,3]]);

// ──────────────────────────────────────────────
// Date / Time
// ──────────────────────────────────────────────
echo "\n5. Date / Time\n";
check('Date::now is DateTimeImmutable', Date::now() instanceof \DateTimeImmutable);
check('Date::format', is_string(Date::format(null, 'Y-m-d')));
check('Date::tomorrow > now', Date::tomorrow()->getTimestamp() > time());
check('Date::add', Date::add(null, '+1 day')->getTimestamp() > time());
check('Date::isFuture tomorrow', Date::isFuture(Date::tomorrow()) === true);
check('Date::isPast yesterday', Date::isPast(Date::yesterday()) === true);
check('Date::forHumans', is_string(Date::forHumans()));
check('Time::format', is_string(\Kestrel\Support\Time::format()));

// ──────────────────────────────────────────────
// Color
// ──────────────────────────────────────────────
echo "\n6. Color\n";
check('Color::blue(500) = #3B82F6', Color::blue(500) === '#3B82F6');
check('Color::red(500)', Color::red(500) === '#EF4444');
check('parse', Color::parse('#3B82F6') === ['r'=>59,'g'=>130,'b'=>246]);
check('darken changes', Color::darken('#FFFFFF', 0.5) === '#808080');
check('lighten white stays', Color::lighten('#FFFFFF', 0.5) === '#FFFFFF');
check('withOpacity', Color::withOpacity('#3B82F6', 0.5) === 'rgba(59,130,246,0.5)');
check('isLight white', Color::isLight('#FFFFFF') === true);
check('isLight black', Color::isLight('#000000') === false);
check('rgb', Color::rgb(255,0,0) === '#FF0000');

// ──────────────────────────────────────────────
// Crypto
// ──────────────────────────────────────────────
echo "\n7. Crypto\n";
check('hash', Crypto::hash('hello') === hash('sha256', 'hello'));
$pw = Crypto::hashPassword('secret');
check('password verify', Crypto::verifyPassword('secret', $pw) === true);
$key = '0123456789abcdef0123456789abcdef';
$cipher = Crypto::encrypt('top secret', $key);
check('encrypt/decrypt roundtrip', Crypto::decrypt($cipher, $key) === 'top secret');
check('uuid format', preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', Crypto::uuid()) === 1);
check('random hex length', strlen(Crypto::random(8)) === 16);

// ──────────────────────────────────────────────
// Validator
// ──────────────────────────────────────────────
echo "\n8. Validator\n";
$errors = Validator::make(['email' => 'not-an-email'], ['email' => 'required|email']);
check('invalid email caught', count($errors) > 0);
check('valid passes', Validator::passes(['email' => 'a@b.com', 'age' => '20'], ['email' => 'email', 'age' => 'numeric|min:18']) === true);
check('min fails', Validator::fails(['age' => '10'], ['age' => 'numeric|min:18']) === true);
$err = validate(['name' => ''], ['name' => 'required']);
check('global validate() helper', ($err['name'] ?? []) !== []);

// ──────────────────────────────────────────────
// Env / Config / Path / File
// ──────────────────────────────────────────────
echo "\n9. Env / Config / Path / File\n";
Env::set('VEXO_TEST', 'hello');
check('Env::get', Env::get('VEXO_TEST') === 'hello');
check('Env::bool false', Env::bool('VEXO_TEST_MISSING', false) === false);
check('env() helper', env('VEXO_TEST') === 'hello');
check('Config::name', Config::name() === 'Kestrel App');
check('Config::get app.name', Config::get('app.name') === 'Kestrel App');
check('Path::join', Path::join('a', 'b', 'c.txt') === 'a' . DIRECTORY_SEPARATOR . 'b' . DIRECTORY_SEPARATOR . 'c.txt');
check('Path::extension', Path::extension('photo.jpg') === 'jpg');
check('Path::filename', Path::filename('a/b/c.txt') === 'c');

$tmpFile = sys_get_temp_dir() . '/kestrel_test_' . uniqid() . '.txt';
check('File::write', File::write($tmpFile, 'hello') === true);
check('File::read', File::read($tmpFile) === 'hello');
check('File::exists', File::exists($tmpFile) === true);
check('File::size', File::size($tmpFile) === 5);
File::delete($tmpFile);
check('File::delete', File::exists($tmpFile) === false);

// ──────────────────────────────────────────────
// Cache / Queue
// ──────────────────────────────────────────────
echo "\n10. Cache / Queue\n";
Cache::put('key', 'value', 60);
check('Cache::get', Cache::get('key') === 'value');
check('Cache::has', Cache::has('key') === true);
check('Cache::remember', Cache::remember('computed', 60, fn() => 'result') === 'result');
check('Cache::remember cached', Cache::remember('computed', 60, fn() => 'other') === 'result');
Cache::forget('key');
check('Cache::forget', Cache::has('key') === false);

Queue::push('job1');
Queue::push('job2');
check('Queue::size', Queue::size() === 2);
$processed = 0;
Queue::process(function ($job) use (&$processed) { $processed++; });
check('Queue::process runs all', $processed === 2);
check('Queue empty after', Queue::isEmpty() === true);

// ──────────────────────────────────────────────
// Theme / App / Platform
// ──────────────────────────────────────────────
echo "\n11. Theme / App / Platform\n";
check('Theme::primary is hex', (bool)preg_match('/^#[0-9A-Fa-f]{6}$/', Theme::primary()));
check('Theme::get background', (bool)preg_match('/^#/', Theme::get('background')));
check('App::name', App::name() === 'Kestrel App');
check('App::version', App::version() === '0.1.0');
check('App::id', App::id() === 'com.kestrel.example');
check('App::environment', in_array(App::environment(), ['development', 'production', 'staging'], true));
check('Platform::current is valid', in_array(Platform::current(), Platform::all(), true));

// ──────────────────────────────────────────────
// Summary
// ──────────────────────────────────────────────
echo "\n──────────────────────────────\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
