<?php

namespace Modules\Catalog\Support;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/** 🔔 جرس اللوحة للعملاء (STEP 18): استفسار جديد · بلّغني جديد · وصل صنف مطابق لطلب بلّغني */
final class StaffAlerts
{
    /** اللي يشوف الشاشة (الصلاحية) + المطوّرين — المفعّلين بس */
    public static function users(string $permission): Collection
    {
        $with = rescue(fn () => User::permission($permission)->where('is_active', true)->get(), collect(), false);
        $dev = rescue(fn () => User::role('developer')->where('is_active', true)->get(), collect(), false);

        return $with->merge($dev)->unique('id');
    }

    public static function send(string $permission, string $title, string $body, string $url, string $color = 'info'): void
    {
        rescue(function () use ($permission, $title, $body, $url, $color) {
            $users = self::users($permission);
            if ($users->isEmpty()) {
                return;
            }
            Notification::make()->title($title)->body($body)->icon('heroicon-o-user-plus')->iconColor($color)
                ->actions([Action::make('open')->label('افتح')->button()->url($url)->markAsRead()])
                ->sendToDatabase($users);
        }, report: true);
    }
}
