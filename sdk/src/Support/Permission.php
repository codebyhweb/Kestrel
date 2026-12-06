<?php

namespace Kestrel\Support;

use Kestrel\Kernel\Kernel;
use Kestrel\Native\Modules\Permission as PermissionModule;

/**
 * VSL: Permission — runtime permission facade.
 * 
 *   Permission::has('camera')
 *   Permission::request('camera')
 *   Permission::camera()
 */
class Permission
{
    public static function has(string $permission): bool
    {
        return self::module()->has($permission);
    }

    public static function request(string $permission): bool
    {
        return self::module()->request($permission);
    }

    public static function camera(): bool
    {
        return self::module()->camera();
    }

    public static function location(): bool
    {
        return self::module()->location();
    }

    public static function notifications(): bool
    {
        return self::module()->notifications();
    }

    public static function storage(): bool
    {
        return self::module()->storage();
    }

    public static function microphone(): bool
    {
        return self::module()->microphone();
    }

    private static function module(): PermissionModule
    {
        $kernel = Kernel::instance();
        if ($kernel->hasService('permissions')) {
            return $kernel->service('permissions');
        }
        return new PermissionModule();
    }
}
