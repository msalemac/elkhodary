<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * الصلاحيات — نفس موديل spatie، مع حماية واحدة:
 * الحارس (guard_name) لازم يكون حارس حقيقي من config/auth.php، وإلا بيبقى web.
 * (Shield بيعمل الصلاحيات بالحارس اللي اتكتب في فورم الدور — docs/05 #34)
 * متسجّل كموديل الصلاحيات في AppServiceProvider::register.
 */
class Permission extends SpatiePermission
{
    public static function validGuard(?string $guard): string
    {
        return array_key_exists((string) $guard, (array) config('auth.guards'))
            ? (string) $guard
            : (string) config('auth.defaults.guard', 'web');
    }

    /** Shield بيستدعي Permission::firstOrCreate(['name' => ..., 'guard_name' => ...]) */
    public static function firstOrCreate(array $attributes = [], array $values = [])
    {
        if (array_key_exists('guard_name', $attributes)) {
            $attributes['guard_name'] = static::validGuard($attributes['guard_name']);
        }

        return static::query()->firstOrCreate($attributes, $values);
    }

    protected static function booted(): void
    {
        static::saving(function (Permission $permission) {
            $permission->guard_name = static::validGuard($permission->guard_name);
        });
    }
}
