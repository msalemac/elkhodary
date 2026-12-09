<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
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

        // دور المطوّر بيعدّي أي صلاحية (حتى اللي لسه ما اتعملتش) — في اللوحة والترمينال وأي مكان
        Gate::before(function ($user, string $ability) {
            $role = config('filament-shield.super_admin.name', 'developer');

            return method_exists($user, 'hasRole') && $user->hasRole($role) ? true : null;
        });
    }
}