<?php

namespace App\Providers;

use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // موديل الأدوار من spatie (بره app/Models) — لازم يتربط بالـ Policy يدويًا
        Gate::policy(Role::class, RolePolicy::class);
        // سجل العمليات (موديل spatie) — الـ Policy عملها shield:generate
        Gate::policy(Activity::class, ActivityPolicy::class);

        $developer = static fn (): string => (string) config('filament-shield.super_admin.name', 'developer');

        Gate::before(function ($user, string $ability, array $arguments = []) use ($developer) {
            // 🔒 دور المطوّر نفسه: ما يتعدّلش ولا يتمسح ولا يتنسخ — حتى من المطوّر
            $target = $arguments[0] ?? null;
            if ($target instanceof Role
                && $target->name === $developer()
                && in_array($ability, ['update', 'delete', 'forceDelete', 'restore', 'replicate'], true)) {
                return false;
            }

            // المطوّر بيعدّي أي صلاحية — حتى الشاشات اللي هتتعمل بعدين — في اللوحة والترمينال والـ cron
            return method_exists($user, 'hasRole') && $user->hasRole($developer()) ? true : null;
        });

        // حماية على مستوى قاعدة البيانات (تغطي أي طريق تاني زي الحذف الجماعي أو الكود)
        Role::updating(function (Role $role) use ($developer) {
            if ($role->getOriginal('name') === $developer() && $role->isDirty('name')) {
                return false;
            }
        });

        Role::deleting(function (Role $role) use ($developer) {
            if ($role->name === $developer()) {
                return false;
            }
        });
    }
}
