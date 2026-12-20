<?php

namespace Modules\System\Filament\Pages;

use App\Models\User;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Catalog\Support\StaffAlerts;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\StaffNotificationSettings;
use Modules\System\Support\Nav;
use Modules\System\Support\Roles;
use Spatie\Permission\Models\Role;

/** N-1: النظام ← إشعارات الموظفين — لكل حدث مين يستلم وإزاي */
class ManageStaffNotifications extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = StaffNotificationSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'إشعارات الموظفين';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('bell-ringing');
    }

    public static function getNavigationSort(): ?int
    {
        return 6;
    }

    public function getTitle(): string
    {
        return 'إشعارات الموظفين';
    }

    public function getSubheading(): ?string
    {
        return 'لكل حدث: مين يستلم (الافتراضي = اللي يقدر يفتح الشاشة + المطوّر) وإزاي (الجرس في اللوحة و/أو الإيميل).';
    }

    /** الحالة المحفوظة + الافتراضي لأي حدث جديد */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (array_keys(StaffAlerts::EVENTS) as $e) {
            $data['rules'][self::k($e)] = array_merge(['who' => 'default', 'roles' => [], 'users' => [], 'bell' => true, 'mail' => false], (array) ($data['rules'][$e] ?? []));
        }
        foreach (array_keys($data['rules']) as $k) {
            if (! str_starts_with($k, 'e_')) {
                unset($data['rules'][$k]);
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rules = [];
        foreach (array_keys(StaffAlerts::EVENTS) as $e) {
            $r = $data['rules'][self::k($e)] ?? [];
            $rules[$e] = ['who' => $r['who'] ?? 'default', 'roles' => array_values($r['roles'] ?? []), 'users' => array_map('intval', $r['users'] ?? []),
                'bell' => (bool) ($r['bell'] ?? true), 'mail' => (bool) ($r['mail'] ?? false)];
        }

        return ['rules' => $rules];
    }

    /** مفتاح آمن للفورم (الصلاحيات فيها ":" و".") */
    private static function k(string $event): string
    {
        return 'e_' . md5($event);
    }

    public function form(Schema $schema): Schema
    {
        $roles = fn () => Role::query()->pluck('name', 'name')->mapWithKeys(fn ($n) => [$n => Roles::label($n)])->all();
        $users = fn () => User::query()->where('is_active', true)->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => $u->name . ($u->username ? " ({$u->username})" : '')])->all();

        return $schema->components(collect(StaffAlerts::EVENTS)->map(function ($e, $key) use ($roles, $users) {
            $p = 'rules.' . self::k($key);

            return Section::make($e[0])->description($e[1])->compact()->collapsible()->columns(['default' => 1, 'md' => 2])->schema([
                Radio::make("{$p}.who")->label('مين يستلم')->live()->withHelp('system.staff_notifications')
                    ->options(['default' => 'الافتراضي (اللي يفتح الشاشة + المطوّر)', 'roles' => 'أدوار معيّنة', 'users' => 'أشخاص بعينهم', 'off' => 'محدش (مقفول)']),
                Section::make()->compact()->schema([
                    CheckboxList::make("{$p}.roles")->label('الأدوار')->options($roles)->visible(fn (Get $get) => $get("{$p}.who") === 'roles')->required(fn (Get $get) => $get("{$p}.who") === 'roles'),
                    Select::make("{$p}.users")->label('الأشخاص')->multiple()->options($users)->searchable()->visible(fn (Get $get) => $get("{$p}.who") === 'users')->required(fn (Get $get) => $get("{$p}.who") === 'users'),
                    Toggle::make("{$p}.bell")->label('🔔 الجرس في اللوحة')->withHelp('system.staff_notifications.channels')->inline(false)->visible(fn (Get $get) => $get("{$p}.who") !== 'off'),
                    Toggle::make("{$p}.mail")->label('✉️ إيميل كمان')->inline(false)->visible(fn (Get $get) => $get("{$p}.who") !== 'off')
                        ->helperText('بيتبعت على إيميل كل مستلم — لازم إعدادات الإيميل تكون شغالة (الإعدادات ← الإيميل).'),
                ]),
            ]);
        })->values()->all());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('جرّب إشعار')->icon('heroicon-o-paper-airplane')->color('gray')
                ->schema([Select::make('event')->label('الحدث')->options(collect(StaffAlerts::EVENTS)->map(fn ($e) => $e[0]))->required()->native(false)])
                ->action(function (array $data) {
                    $n = StaffAlerts::users($data['event'])->count();
                    StaffAlerts::send($data['event'], '🧪 تجربة: ' . StaffAlerts::EVENTS[$data['event']][0], 'ده إشعار تجربة من إشعارات الموظفين.', static::getUrl());
                    Notification::make()->success()->title("اتبعت لـ {$n} شخص")->body($n ? 'حسب الإعداد المحفوظ (احفظ الأول لو غيّرت حاجة).' : 'مفيش مستلمين للحدث ده.')->send();
                }),
        ];
    }
}
