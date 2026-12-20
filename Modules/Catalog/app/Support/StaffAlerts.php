<?php

namespace Modules\Catalog\Support;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Modules\System\Mail\SystemMessage;
use Modules\System\Settings\StaffNotificationSettings;

/**
 * 🔔 إشعارات الموظفين (STEP 18 → N-1).
 * كل حدث ليه مفتاح (الصلاحية اللي بيتبعت بيها). من النظام ← إشعارات الموظفين بتختار لكل حدث:
 *   مين: الافتراضي (اللي يشوف الشاشة + المطوّر) · أدوار معيّنة · أشخاص بعينهم · مقفول
 *   إزاي: الجرس في اللوحة و/أو الإيميل
 */
final class StaffAlerts
{
    /** مفتاح الحدث => [الاسم، الشرح] — المفتاح = الصلاحية اللي الحدث بيتبعت بيها في الكود */
    public const EVENTS = [
        'ViewAny:Inquiry' => ['📞 استفسار جديد', 'عميل بعت استفسار أو طلب مكالمة من الموقع'],
        'ViewAny:NotifyRequest' => ['🔔 بلّغني', 'طلب "بلّغني" جديد · وصل صنف مطابق لطلبات بلّغني'],
        'ViewAny:Booking' => ['📅 طلب حجز', 'طلب حجز ميعاد جديد من الموقع'],
        'ViewAny:FleetRequest' => ['🚚 طلب أسطول', 'شركة بعتت طلب من صفحة الأساطيل'],
        'ViewAny:TradeIn' => ['♻️ بيع طقم قديم', 'عميل بعت طقمه للتقييم'],
        'item.publish' => ['🕒 صنف مستني مراجعة', 'موظف الإدخال بعت صنف للمراجعة (اللي أضافه بيوصله رجوع/نشر صنفه دايمًا)'],
        'ViewAny:ItemVariant' => ['📦 قلة مخزون', 'أصناف وصلت حد التنبيه (كل يوم)'],
        'View:VariantCard' => ['⚠ التكلفة قرّبت من السعر', 'تكلفة نسخة قرّبت من سعر بيعها'],
        'View:ManagePriceMode' => ['🔒 وضع الأسعار', 'وضع الأسعار اتقفل بعد محاولات غلط'],
        'Update:Car' => ['🚗 بيانات العربيات', 'تحديث ANKUSI: فيه جديد · اتحدّث · فشل'],
    ];

    public static function rule(string $event): array
    {
        $r = rescue(fn () => app(StaffNotificationSettings::class)->rules[$event] ?? [], [], false);

        return array_merge(['who' => 'default', 'roles' => [], 'users' => [], 'bell' => true, 'mail' => false], (array) $r);
    }

    /** اللي هيستلم الحدث ده — المفعّلين بس */
    public static function users(string $permission): Collection
    {
        $r = self::rule($permission);
        $active = fn ($q) => $q->where('is_active', true);
        $users = match ($r['who']) {
            'off' => collect(),
            'roles' => $r['roles'] ? rescue(fn () => $active(User::role($r['roles']))->get(), collect(), false) : collect(),
            'users' => $active(User::query()->whereIn('id', array_map('intval', (array) $r['users'])))->get(),
            default => rescue(fn () => $active(User::permission($permission))->get(), collect(), false)
                ->merge(rescue(fn () => $active(User::role('developer'))->get(), collect(), false)),
        };

        return $users->unique('id')->values();
    }

    public static function send(string $permission, string $title, string $body, string $url, string $color = 'info'): void
    {
        rescue(function () use ($permission, $title, $body, $url, $color) {
            $r = self::rule($permission);
            $users = self::users($permission);
            if ($users->isEmpty()) {
                return;
            }
            if ($r['bell']) {
                Notification::make()->title($title)->body($body)->icon('heroicon-o-bell-alert')->iconColor($color)
                    ->actions([Action::make('open')->label('افتح')->button()->url($url)->markAsRead()])
                    ->sendToDatabase($users);
            }
            if ($r['mail']) {
                foreach ($users->pluck('email')->filter()->unique() as $email) {
                    rescue(fn () => Mail::to($email)->queue(new SystemMessage($title, $title, [$body], 'افتح في اللوحة', $url)), report: true);
                }
            }
        }, report: true);
    }
}
