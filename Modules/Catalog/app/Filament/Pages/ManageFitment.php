<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** ⚙️ الإعدادات ← اختار لعربيتك (STEP 22: الأدوات · STEP 23: مصدر البيانات وآخر تحديث) — 02 §28 */
class ManageFitment extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = FitmentSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'اختار لعربيتك';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('steering-wheel');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'اختار لعربيتك والمقاسات';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('أدوات المقاسات (اقرا كاوتشك · الحاسبة · قارن مقاسين)')->columns(2)
                ->description('الروابط: /fitment/read-your-tire · /fitment/calculator · /fitment/compare')
                ->schema([
                    Toggle::make('tools_enabled')->label('الأدوات شغالة في الموقع')->inline(false),
                    Toggle::make('show_stock')->label('جنب كل مقاس "متاح عندنا" أو "بلّغني"')->inline(false),
                    TextInput::make('tolerance_excellent')->label('فرق القطر "ممتاز" لحد')->numeric()->minValue(0.5)->maxValue(5)->step(0.1)->suffix('%')->required()
                        ->withHelp('fit.tolerance'),
                    TextInput::make('tolerance_max')->label('فرق القطر "مقبول" لحد')->numeric()->minValue(1)->maxValue(6)->step(0.1)->suffix('%')->required()
                        ->gte('tolerance_excellent'),
                    TextInput::make('width_range')->label('البدائل: عرض الكاوتش ± كام مم')->numeric()->minValue(10)->maxValue(100)->step(10)->suffix('مم')->required(),
                ]),

            Section::make('بيانات العربيات (STEP 23)')->columns(2)
                ->description('الجدول نفسه: اختار لعربيتك ← بيانات العربيات · التحديث: زرار 🔄 هناك أو php artisan fitment:import-ankusi')
                ->schema([
                    Select::make('data_source')->label('مصدر البيانات')->native(false)->required()
                        ->options(['ankusi' => 'ANKUSI (مجاني — CC BY 4.0)', 'wheel_size' => 'Wheel-Size API (مدفوع — مستقبلًا)'])
                        ->disableOptionWhen(fn (string $value) => $value === 'wheel_size')->withHelp('fit.data_source'),
                    Toggle::make('show_credit')->label('سطر "مصدر البيانات" في صفحة الأداة')->inline(false)
                        ->helperText('شرط ترخيص ANKUSI (CC BY 4.0) — يفضل مفعّل'),
                    Placeholder::make('last')->label('آخر تحديث')->columnSpanFull()
                        ->content(fn () => ($s = app(FitmentSettings::class))->last_import_at
                            ? $s->last_import_at . ' · النسخة ' . $s->last_import_version . ' · ' . collect((array) $s->last_import_summary)->only(['total', 'added', 'updated', 'locked'])->map(fn ($v, $k) => ['total' => 'في الملف', 'added' => 'اتضاف', 'updated' => 'اتحدث', 'locked' => 'مقفول'][$k] . ' ' . $v)->implode(' · ')
                            : 'لسه ما اتعملش'),
                ]),
        ]);
    }
}
