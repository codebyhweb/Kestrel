<?php

namespace Kestrel\Native\Modules;

use Kestrel\Native\Bridge\Module;
use Kestrel\Native\Bridge\NativeBridge;

/**
 * Contacts Module — access device contacts.
 * 
 *   $contacts = Contacts::all();
 *   $contact = Contacts::get(1);
 *   Contacts::create(['name' => 'Alice', 'phone' => '+1234567890']);
 */
class Contacts extends Module
{
    const DESCRIPTION = 'Access and manage device contacts.';

    public static function name(): string { return 'contacts'; }
    public static function level(): string { return self::LEVEL_CORE; }

    public static function permissions(): array
    {
        return [
            ['android' => 'android.permission.READ_CONTACTS', 'ios' => 'NSContactsUsageDescription'],
        ];
    }

    public static function all(): array { return self::bridge('all'); }
    public static function get(int $id): ?array { return self::bridge('get', ['id' => $id]); }
    public static function search(string $query): array { return self::bridge('search', ['query' => $query]); }
    public static function create(array $data): ?array { return self::bridge('create', ['data' => $data]); }
    public static function update(int $id, array $data): bool { return self::bridge('update', ['id' => $id, 'data' => $data]); }
    public static function delete(int $id): bool { return self::bridge('delete', ['id' => $id]); }
    public static function count(): int { return self::bridge('count'); }

    private static function bridge(string $method, array $params = []): mixed
    {
        return NativeBridge::call('contacts', $method, $params);
    }
}
