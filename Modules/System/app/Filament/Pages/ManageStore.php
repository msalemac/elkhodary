<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\StoreSettings;
use Modules\System\Support\Nav;

/** 🛍️ المظهر ← الموقع والتطبيق (STEP 21b) */
class ManageStore extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges {
        afterSave as logSettingsChanges;
    }

    protected static string $settings = StoreSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الموقع والتطبيق';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('appearance');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('device-mobile');
    }

    public static function getNavigationSort(): ?int
    {
        return 6;
    }

    public function getTitle(): string
    {
        return 'الموقع والتطبيق';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('ملحوظة الشرح تحت الهيدر')->columns(2)->collapsible()
                ->description('"أي حاجة مش واضحة؟ اضغط ⓘ جنبها" + زرار "فهمت" — بتستخبى للأبد عند اللي داس "فهمت".')
                ->schema([
                    Toggle::make('help_bar_enabled')->label('تظهر')->inline(false)->withHelp('store.help_bar'),
                    TextInput::make('help_bar_text')->label('النص')->maxLength(200)
                        ->placeholder('ℹ️ أي حاجة مش واضحة؟ اضغط على علامة ⓘ جنبها وهتلاقي شرحها.'),
                ]),

            Section::make('الموبايل')->columns(2)->collapsible()
                ->schema([
                    Toggle::make('mobile_nav_enabled')->label('شريط التنقّل تحت (زي التطبيقات)')->inline(false)
                        ->helperText('العناصر من المظهر ← القوائم ← "شريط الموبايل" (لحد 5). لو فاضية: الرئيسية · المعرض · واتساب · اتصل · المزيد')
                        ->withHelp('store.mobile_nav'),
                    Toggle::make('header_tabs_mobile')->label('قايمة الهيدر ظاهرة على الموبايل')->inline(false)   // FIX-119
                        ->helperText('الرئيسية · الجنوط · الكاوتش… فوق تحت اللوجو في كل الصفحات. مقفولة = بتستخبى لما شريط التنقّل تحت يكون شغّال.'),
                    TextInput::make('review_url')->label('⭐ لينك تقييم جوجل')->url()->maxLength(300)
                        ->helperText('بيظهر في الفوتر "قيّمنا على جوجل" — فاضي = مش ظاهر'),
                ]),

            Section::make('عدد كروت الأصناف في الصف')->columns(['default' => 1, 'md' => 3])->collapsible()   // FIX-107
                ->description('في الرئيسية (وصل حديثًا) وصفحات الأقسام والمعرض.')
                ->schema([
                    \Filament\Forms\Components\Select::make('grid_mobile')->label('📱 موبايل')->native(false)->selectablePlaceholder(false)->required()
                        ->options([1 => 'كارت واحد', 2 => '2 جنب بعض'])->withHelp('store.grid'),
                    \Filament\Forms\Components\Select::make('grid_tablet')->label('تابلت')->native(false)->selectablePlaceholder(false)->required()
                        ->options([2 => '2', 3 => '3', 4 => '4']),
                    \Filament\Forms\Components\Select::make('grid_desktop')->label('🖥 كمبيوتر')->native(false)->selectablePlaceholder(false)->required()
                        ->options([3 => '3', 4 => '4', 5 => '5', 6 => '6'])
                        ->helperText('في صفحات الأقسام والمعرض (جنب الفلاتر) بحد أقصى 4 عشان الكارت ما يضيقش. الـ 5 والـ 6 بيبانوا في الرئيسية.'),
                ]),

            Section::make('شريط أيقونات الأقسام')->columns(2)->collapsible()   // FIX-115
                ->description('مربعات بأيقونة كل قسم فوق الصفحات اللي تختارها — العميل يوصل لأي قسم بضغطة.')
                ->schema([
                    \Filament\Forms\Components\CheckboxList::make('cat_bar_places')->label('يظهر في')->columns(2)->withHelp('store.cat_bar')
                        ->options(\Modules\System\Support\CatBar::PLACES)
                        ->helperText('مفيش ولا واحدة متعلّمة = الشريط مقفول. المعرض ليه أيقوناته الخاصة تحت.'),
                    \Filament\Forms\Components\CheckboxList::make('cat_bar_categories')->label('الأقسام اللي تظهر')->columns(2)
                        ->options(fn () => \Modules\Catalog\Models\Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->helperText('مفيش ولا واحد متعلّم = كل الأقسام. الأيقونة والصورة والترتيب من شاشة الأقسام.'),
                    \Filament\Forms\Components\Repeater::make('cat_bar_extra')->label('مربعات إضافية (الخدمات · شغلنا · أي رابط)')->columnSpanFull()   // FIX-117
                        ->schema([
                            \Modules\System\Filament\Forms\IconPicker::make('icon'),
                            TextInput::make('title')->label('الاسم')->required()->maxLength(30),
                            TextInput::make('url')->label('الرابط')->required()->maxLength(300)->placeholder('/services'),
                            ColorPicker::make('color')->label('اللون')->default('#D97706'),
                            Toggle::make('visible')->label('ظاهر')->default(true)->inline(false),
                        ])->columns(['default' => 1, 'md' => 2])->reorderable()->collapsible()->defaultItems(0)->maxItems(8)
                        ->itemLabel(fn (array $state) => ($state['title'] ?? null) . (($state['visible'] ?? true) ? '' : ' (مخفي)'))->addActionLabel('مربع'),
                ]),

            Section::make('المعرض — كل المنتجات (/shop)')->columns(2)->collapsible()   // FIX-106
                ->schema([
                    Toggle::make('shop_tiles')->label('أيقونات الأقسام فوق المعرض')->inline(false)->withHelp('store.shop')
                        ->helperText('مقفولة = الأقسام بتظهر كأزرار صغيرة بدل الأيقونات'),
                    \Filament\Forms\Components\CheckboxList::make('shop_categories')->label('الأقسام اللي تظهر في المعرض')->columns(2)
                        ->options(fn () => \Modules\Catalog\Models\Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->helperText('مفيش ولا واحد متعلّم = كل الأقسام. الأيقونة والصورة والترتيب من شاشة الأقسام.'),
                ]),

            Section::make('الأصناف والاستفسار')->columns(2)->collapsible()
                ->schema([
                    Radio::make('sold_mode')->label('الطقم المباع')->required()->withHelp('store.sold_mode')
                        ->options([
                            'show' => 'يفضل برابطه وعليه "اتباع" + "عايز زيه؟" (أحسن لجوجل)',
                            'hide' => 'يختفي (الصفحة مش موجودة)',
                        ]),
                    Toggle::make('callback_time_enabled')->label('"اطلب مكالمة" فيها الميعاد المناسب')->inline(false),
                ]),

            Section::make('السعر وكود التاجر للعميل')->columns(['default' => 1, 'md' => 3])->collapsible()   // PV-1
                ->description('ده الإعداد العام. القسم والماركة والصنف كل واحد ممكن يغيّره من شاشته (الأقرب يكسب).')
                ->schema([
                    Toggle::make('show_prices')->label('الأسعار تظهر للعميل')->inline(false)->withHelp('store.show_price'),
                    Toggle::make('price_date')->label('"محدّث بتاريخ…" جنب السعر')->inline(false),
                    Toggle::make('show_supplier_code')->label('كود التاجر يظهر في صفحة الصنف')->inline(false)->withHelp('store.show_supplier_code'),
                    TextInput::make('max_discount')->label('أقصى خصم عام (٪)')->numeric()->minValue(0)->maxValue(100)->step(0.5)->suffix('٪')->default(0)
                        ->withHelp('store.max_discount')->helperText('القسم أو الصنف ممكن يغيّروه'),   // F-84
                ]),

            Section::make('التطبيق (PWA)')->columns(2)->collapsible()
                ->description('الموقع يتسطّب على الموبايل بأيقونة الخضري ويفتح من غير شريط المتصفح، وفيه صفحة محترمة لو النت فاصل.')
                ->schema([
                    Toggle::make('pwa_enabled')->label('شغّال')->inline(false)->live()->withHelp('store.pwa'),
                    Toggle::make('pwa_install_prompt')->label('رسالة "سطّب التطبيق" بعد تاني زيارة')->inline(false)
                        ->visible(fn (Get $get) => $get('pwa_enabled')),
                    TextInput::make('pwa_name')->label('اسم التطبيق')->maxLength(45)->visible(fn (Get $get) => $get('pwa_enabled')),
                    TextInput::make('pwa_short_name')->label('الاسم تحت الأيقونة')->maxLength(12)
                        ->helperText('12 حرف بالكتير')->visible(fn (Get $get) => $get('pwa_enabled')),
                    ColorPicker::make('pwa_theme_color')->label('لون الشريط فوق')->required()->visible(fn (Get $get) => $get('pwa_enabled')),
                    ColorPicker::make('pwa_background_color')->label('لون شاشة البداية')->required()->visible(fn (Get $get) => $get('pwa_enabled')),
                    FileUpload::make('pwa_icon')->label('أيقونة التطبيق (PNG مربعة 512×512 أو أكبر)')
                        ->image()->disk('public')->directory('pwa')->visibility('public')
                        ->acceptedFileTypes(['image/png'])->maxSize(2048)
                        ->imageEditor()->imageEditorAspectRatios(['1:1'])
                        ->helperText('لو فاضية ← الـ favicon (ممكن ما تتسطّبش على أندرويد لو صغيرة)')
                        ->columnSpanFull()->visible(fn (Get $get) => $get('pwa_enabled')),
                ]),
        ]);
    }

    /** أيقونة جديدة ← نمسح النسخ المصغّرة القديمة عشان تتعمل من الجديدة */
    protected function afterSave(): void
    {
        $this->logSettingsChanges();
        rescue(fn () => Storage::disk('public')->delete(['pwa/icon-192.png', 'pwa/icon-512.png']), report: false);
    }
}
