<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\CheckboxList;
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
            Section::make('أدوات المقاسات (اقرا كاوتشك · الحاسبة · قارن مقاسين)')->columns(['default' => 1, 'md' => 2])->columnSpanFull()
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

            Section::make('اختار لعربيتك (STEP 25)')->columns(['default' => 1, 'md' => 2])->columnSpanFull()
                ->description('الصفحة /fitment وبوكس الرئيسية · الحدود دي بتحدد "يركب مباشرة / بإضافة / محتاج تأكيد"')
                ->schema([
                    Toggle::make('finder_enabled')->label('شغالة للعملاء')->inline(false)->withHelp('fit.finder'),
                    CheckboxList::make('tabs')->label('التابات في البوكس')->columnSpanFull()->columns(['default' => 1, 'sm' => 3])->gridDirection('row')->required()
                        ->options(['car' => 'بالعربية', 'tire' => 'بمقاس الكاوتش', 'rim' => 'بمقاس الجنط']),
                    Toggle::make('allow_adapters')->label('نعرض جنوط بأبعاد مختلفة "بفلانشة تغيير أبعاد"')->inline(false),
                    Toggle::make('allow_spacers')->label('نعرض جنوط أوفستها عالي "بفلانشة طرد"')->inline(false),
                    TextInput::make('offset_margin')->label('سماحية الأوفست برّه مدى العربية')->numeric()->minValue(0)->maxValue(20)->suffix('مم')->required(),
                    TextInput::make('inspect_spacer_mm')->label('فلانشة أتخن من كده ← "يُفضّل معاينة"')->numeric()->minValue(5)->maxValue(50)->suffix('مم')->required(),
                    TextInput::make('inspect_upsize')->label('تكبير الجنط بالبوصة ← "يُفضّل معاينة"')->numeric()->minValue(1)->maxValue(4)->required(),
                    Toggle::make('index_model_pages')->label('صفحات الموديلات تتأرشف في جوجل')->inline(false),
                ]),

            // FIX-69: صندوق "اختار لعربيتك" في أماكن تانية + شكله
            Section::make('صندوق "اختار لعربيتك": أماكن الظهور والشكل')->columns(['default' => 1, 'md' => 2])->columnSpanFull()
                ->description('الرئيسية (بوكس "اختار لعربيتك" في الرئيسية) و/fitment عندهم الصندوق أصلًا. هنا بتضيفه لأماكن تانية.')
                ->schema([
                    \Filament\Forms\Components\CheckboxList::make('widget_places')->label('يظهر في')->columnSpanFull()->columns(['default' => 1, 'sm' => 2])
                        ->options(\Modules\Catalog\Support\Fitment\Widget::PLACES)->withHelp('fit.widget'),
                    \Filament\Forms\Components\TagsInput::make('widget_include')->label('صفحات زيادة يظهر فوقها')->placeholder('/fleet  أو  /services/*')
                        ->helperText('اكتب مسار الصفحة بعد الدومين واضغط Enter. * = أي حاجة بعدها.'),
                    \Filament\Forms\Components\TagsInput::make('widget_exclude')->label('صفحات ممنوع يظهر فيها')->placeholder('/contact')
                        ->helperText('بتغلب على اللي فوق — حتى الزرار العائم ما يظهرش فيها.'),
                    \Filament\Forms\Components\Select::make('widget_icon')->label('حجم الأيقونات')->native(false)->selectablePlaceholder(false)->required()
                        ->options(['sm' => 'صغير', 'md' => 'متوسط', 'lg' => 'كبير']),
                    Toggle::make('widget_new_tab')->label('النتيجة تفتح في تاب جديد')->inline(false)->helperText('مقفولة = نفس الصفحة'),
                ]),
                Section::make('قفل أدوات المقاسات بباسورد')->columns(['default' => 1, 'md' => 2])   // FIX-137
                    ->description('مقفولة = الأدوات للموظفين بس: أي حد يفتحها يطلب منه الباسورد، وكل لينكاتها في الموقع بتستخبى عن العملاء.')
                    ->schema([
                        Toggle::make('tools_locked')->label('القفل شغال')->inline(false)->live()->withHelp('fit.tools_lock'),
                        \Filament\Forms\Components\Select::make('tools_unlock_hours')->label('تفضل مفتوحة على الجهاز')->native(false)->selectablePlaceholder(false)
                            ->options([1 => 'ساعة', 4 => '4 ساعات', 12 => '12 ساعة', 24 => 'يوم', 168 => 'أسبوع'])
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('tools_locked'))->withHelp('fit.tools_hours'),
                        \Filament\Forms\Components\TextInput::make('tools_password')->label(fn () => filled(app(FitmentSettings::class)->tools_password) ? 'باسورد جديد (فاضي = زي ما هو)' : 'الباسورد')
                            ->password()->revealable()->minLength(6)->maxLength(100)->autocomplete('new-password')
                            ->formatStateUsing(fn () => null)
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->dehydrateStateUsing(fn (string $state) => \Illuminate\Support\Facades\Hash::make($state))
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('tools_locked') && blank(app(FitmentSettings::class)->tools_password))
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('tools_locked'))->withHelp('fit.tools_password'),
                    ]),
                Section::make('شريط أدوات المقاسات (اقرا كاوتشك · الحاسبة · قارن مقاسين)')->columns(['default' => 1, 'md' => 2])->schema([   // FIX-70
                    \Filament\Forms\Components\CheckboxList::make('tools_tabs')->label('الأدوات اللي تظهر في الشريط')->columns(['default' => 1, 'sm' => 3])->columnSpanFull()
                        ->options(['read' => 'اقرا كاوتشك', 'calculator' => 'حاسبة المقاسات', 'compare' => 'قارن مقاسين'])->required()->withHelp('fit.tools_bar')
                        ->helperText('إخفاء أداة من الشريط مش بيقفل صفحتها. عشان الشريط ما يظهرش في الموقع: سيب الأدوات وشيل كل العلامات من "الشريط يظهر كمان في" تحت.'),
                    \Filament\Forms\Components\CheckboxList::make('tools_places')->label('الشريط يظهر كمان في')->columns(['default' => 1, 'sm' => 2])->columnSpanFull()
                        ->options(\Modules\Catalog\Support\Fitment\Widget::TOOLS_PLACES)
                        // FIX-131: قيمة قديمة ("fitbox" اتشالت في F-80) كانت مخبية ومخلية الحفظ يرفض بـ"مش صحيح"
                        ->afterStateHydrated(fn ($component, $state) => $component->state(array_values(array_intersect((array) $state, array_keys(\Modules\Catalog\Support\Fitment\Widget::TOOLS_PLACES)))))
                        ->helperText('صفحات الأدوات نفسها فيها الشريط دايمًا. "صفحات ممنوع" اللي فوق بتسري هنا كمان.'),
                    \Filament\Forms\Components\Select::make('tools_icon')->label('حجم الأيقونات')->native(false)->selectablePlaceholder(false)->required()
                        ->options(['sm' => 'صغير', 'md' => 'متوسط', 'lg' => 'كبير']),
                    Toggle::make('tools_new_tab')->label('الأداة تفتح في تاب جديد')->inline(false)->helperText('من برّه صفحات الأدوات بس — التنقل بينهم بيفضل في نفس التاب'),
                ]),

            Section::make('بيانات العربيات (STEP 23)')->columns(['default' => 1, 'md' => 2])->columnSpanFull()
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
