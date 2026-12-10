<?php

namespace Modules\System\Filament\Concerns;

use App\Models\User;
use Modules\System\Support\Roles;

/**
 * صفحات إنشاء/تعديل المستخدم: بتسجّل في سجل العمليات (users)
 * البيانات اللي اتغيّرت + الأدوار قبل وبعد. الباسورد بيتسجّل "اتغيّرت" بس.
 */
trait LogsUserChanges
{
    protected array $userBefore = [];

    protected array $rolesBefore = [];

    protected function snapshotUser(?User $user): void
    {
        $this->userBefore = $user ? $user->only(['name', 'username', 'email', 'is_active']) : [];
        $this->rolesBefore = $user ? $this->roleLabels($user) : [];
    }

    protected function roleLabels(User $user): array
    {
        return $user->roles()->pluck('name')->map(fn ($n) => Roles::label($n))->sort()->values()->all();
    }

    protected function logUserChanges(User $user, string $event, bool $passwordChanged = false): void
    {
        $user->refresh();
        $after = $user->only(['name', 'username', 'email', 'is_active']);
        $rolesAfter = $this->roleLabels($user);

        $changes = [];
        foreach ($after as $key => $new) {
            $old = $this->userBefore[$key] ?? null;
            if ($event === 'created' || $old !== $new) {
                $changes[$key] = ['old' => $event === 'created' ? null : $old, 'new' => $new];
            }
        }
        if ($rolesAfter !== $this->rolesBefore) {
            $changes['roles'] = ['old' => $this->rolesBefore, 'new' => $rolesAfter];
        }
        if ($passwordChanged) {
            $changes['password'] = ['old' => '••••', 'new' => 'اتغيّرت'];
        }

        if ($changes === []) {
            return;
        }

        activity('users')
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->withProperties(['changes' => $changes])
            ->log(($event === 'created' ? 'إضافة مستخدم: ' : 'تعديل مستخدم: ') . $user->name);
    }
}
