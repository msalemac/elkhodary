<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\System\Support\Roles;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * دخول اللوحة: حساب مفعّل + عنده دور.
     * بيتفحص مع الدخول ومع كل طلب، فالإيقاف بيطلّع المستخدم فورًا.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->roles()->exists();
    }

    public function isDeveloper(): bool
    {
        return $this->hasRole(Roles::developer());
    }

    /** عدد المطوّرين المفعّلين (عشان حماية آخر مطوّر) */
    public static function activeDevelopersCount(): int
    {
        return static::role(Roles::developer())->where('is_active', true)->count();
    }

    /** ده آخر مطوّر مفعّل؟ */
    public function isLastActiveDeveloper(): bool
    {
        return $this->is_active && $this->isDeveloper() && static::activeDevelopersCount() <= 1;
    }

    protected static function booted(): void
    {
        // 🔒 حماية على مستوى الموديل (أي طريق: اللوحة، الحذف الجماعي، الكود):
        // آخر مطوّر مفعّل ما يتمسحش وما يتوقفش.
        static::deleting(function (User $user) {
            if ($user->isLastActiveDeveloper()) {
                return false;
            }
        });

        static::updating(function (User $user) {
            if ($user->isDirty('is_active') && ! $user->is_active
                && $user->getOriginal('is_active') && $user->isDeveloper()
                && static::activeDevelopersCount() <= 1) {
                return false;
            }
        });
    }
}
