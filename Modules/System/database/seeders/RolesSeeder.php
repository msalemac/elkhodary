<?php

namespace Modules\System\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\System\Support\Roles;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * الأدوار الأساسية وصلاحياتها الافتراضية.
 *
 *   php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
 *
 * آمن تشغّله أكتر من مرة (بعد أي shield:generate لصفحات جديدة):
 *  - بيعمل الأدوار لو مش موجودة.
 *  - بيـ"ضيف" الصلاحيات الافتراضية الناقصة بس — **عمره ما بيشيل** صلاحية
 *    اتضافت أو اتعدّلت من اللوحة.
 *  - دور المطوّر ما بيتلمسش (بيعدّي كل حاجة من Gate::before).
 */
class RolesSeeder extends Seeder
{
    /**
     * القواعد: الصلاحية شكلها "Action:Subject" (زي Update:User أو View:ManageMail).
     *   include: Subjects مسموحة ('*' = كله) · exclude: Subjects ممنوعة
     *   deny_actions: أفعال ممنوعة حتى لو الـ Subject مسموح
     */
    public static function defaults(): array
    {
        return [
            Roles::MANAGER => [
                'include' => ['*'],
                'exclude' => ['Role'],                       // الأدوار والصلاحيات: للمطوّر بس
                'deny_actions' => [],
            ],
            Roles::DATA_ENTRY => [
                // إدخال الأصناف بس (الأقسام والخصائص والماركات بيظبطها المدير)
                // الأسماء هتتأكد أول ما شاشات الأصناف تتعمل (STEP 09)
                'include' => ['Item', 'ItemVariant', 'Media'],
                'exclude' => [],
                'deny_actions' => ['Delete', 'DeleteAny', 'ForceDelete', 'ForceDeleteAny', 'Restore', 'RestoreAny'],
            ],
        ];
    }

    /**
     * صلاحيات "الخانات" (مش شاشات): مين يشوف الحاجات الحساسة جوه الشاشة.
     * المطوّر بيعدّي الكل. التعديل بعدين من: إدارة الوصول ← الأدوار ← تاب "صلاحيات مخصصة".
     */
    public static function fieldPermissions(): array
    {
        return [
            ...\Modules\System\Support\Fields::defaults(),   // F-1: التاجر · التكلفة · الربح · تعديل السعر
            'item.publish' => [Roles::MANAGER],                              // نشر الصنف والموافقة عليه (من غيرها: مسودة / مراجعة بس)
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $guard = config('auth.defaults.guard', 'web');

        foreach (static::fieldPermissions() as $permission => $roles) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => $guard]);
        }

        $all = Permission::where('guard_name', $guard)->pluck('name');

        foreach (static::defaults() as $roleName => $rule) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => $guard]);

            $wanted = $all->filter(function (string $permission) use ($rule) {
                [$action, $subject] = array_pad(explode(':', $permission, 2), 2, '');

                $included = in_array('*', $rule['include'], true) || in_array($subject, $rule['include'], true);
                $excluded = in_array($subject, $rule['exclude'], true);
                $denied = in_array($action, $rule['deny_actions'], true);

                return $included && ! $excluded && ! $denied;
            });

            // صلاحيات الخانات المتحددة للدور ده
            $wanted = $wanted->merge(collect(static::fieldPermissions())
                ->filter(fn ($roles) => in_array($roleName, $roles, true))->keys())->unique();
            $wanted = $wanted->reject(fn ($p) => str_starts_with($p, 'field.')
                && ! in_array($roleName, static::fieldPermissions()[$p] ?? [], true));

            $missing = $wanted->diff($role->permissions()->pluck('name'));
            if ($missing->isNotEmpty()) {
                $role->givePermissionTo($missing->all());
            }

            $this->command?->info(sprintf(
                '%s (%s): %d صلاحية — اتضاف %d',
                Roles::label($roleName),
                $roleName,
                $role->permissions()->count(),
                $missing->count()
            ));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
