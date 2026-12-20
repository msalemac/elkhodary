<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Settings\SeoSettings;
use Modules\System\Support\Nav;

class ManageSeo extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = SeoSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'السيو والتتبع';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('seo');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('magnifying-glass');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return 'السيو والتتبع';
    }

    /** لو اتلزق وسم meta كامل، ناخد قيمة content بس */
    protected static function metaContent(?string $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) {
            $value = $m[1];
        }

        return $value === '' ? null : $value;
    }

    protected static function upper(?string $value): ?string
    {
        $value = strtoupper(trim((string) $value));

        return $value === '' ? null : $value;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('العناوين والوصف الافتراضي')
                ->description('أي صفحة ليها عنوان أو وصف خاص بيتقدّم على القيم دي')
                ->columns(2)
                ->schema([
                    TextInput::make('title_format')->label('شكل عنوان الصفحات')->required()->maxLength(100)
                        ->helperText('{page} = اسم الصفحة · {site} = اسم الموقع — مثال: {page} | {site}'),
                    TextInput::make('home_title')->label('عنوان الصفحة الرئيسية')->maxLength(70)
                        ->placeholder('لو فاضي ← اسم الموقع')
                        ->helperText('الأفضل أقل من 60 حرف'),
                    Textarea::make('default_description')->label('الوصف الافتراضي')->rows(3)->maxLength(300)
                        ->placeholder('لو فاضي ← وصف المركز من صفحة الهوية')
                        ->helperText('بيظهر تحت العنوان في جوجل — الأفضل 120–160 حرف')
                        ->columnSpanFull(),
                ]),

            // SEO-1: قوالب العناوين والوصف لكل نوع صفحة
            Section::make('قوالب العنوان والوصف لكل نوع صفحة')->collapsible()->columns(['default' => 1, 'md' => 2])
                ->description('بتتطبّق لوحدها على كل الأصناف/الأقسام/الخدمات/الصفحات. اللي ليه عنوان أو وصف خاص في شاشته بيكسب. المتغيّر الفاضي بيتشال هو والفاصل اللي جنبه.')
                ->schema(collect(SeoSettings::TEMPLATE_TYPES)->flatMap(fn ($t, $k) => [
                    TextInput::make("templates.{$k}.title")->label($t[0] . ' — العنوان')->maxLength(150)->helperText('المتاح: ' . $t[1])->withHelp('seo.templates'),
                    TextInput::make("templates.{$k}.description")->label($t[0] . ' — الوصف')->maxLength(300)->helperText('فاضي = الوصف العادي'),
                ])->values()->all()),

            Section::make('صورة المشاركة')
                ->description('اللي بتظهر لما حد يبعت لينك الموقع على واتساب أو فيسبوك')
                ->collapsible()
                ->schema([
                    FileUpload::make('og_image')->label('الصورة (1200×630)')
                        ->image()->disk('public')->directory('branding')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                        ->maxSize(2048)
                        ->helperText('لو فاضية ← اللوجو'),
                ]),

            Section::make('الأرشفة')
                ->collapsible()
                ->schema([
                    Toggle::make('indexing_enabled')->label('السماح لمحركات البحث بأرشفة الموقع')
                        ->helperText('نسخة التطوير (dev.) دايمًا مقفولة للأرشفة مهما كان الإعداد ده'),
                    Toggle::make('log_404')->label('سجّل الروابط اللي مش موجودة (404)')->withHelp('seo.404')   // SEO-1
                        ->helperText('بتظهر في السيو ← روابط مش موجودة، وتعمل لها تحويل بضغطة.'),
                ]),

            Section::make('بيانات المحل لجوجل (Schema)')
                ->description('بتخلّي جوجل يفهم إن ده محل حقيقي: الاسم والعنوان والتليفون والمواعيد واللوجو والسوشيال — من الهوية والتواصل أوتوماتيك.')
                ->columns(2)->collapsible()
                ->schema([
                    Toggle::make('schema_enabled')->label('فعّل بيانات المحل')->inline(false)->withHelp('seo.schema'),
                    Select::make('business_type')->label('نوع النشاط')->options(SeoSettings::BUSINESS_TYPES)->required()->native(false),
                    TextInput::make('geo_lat')->label('خط العرض (Latitude)')->placeholder('30.5965')->maxLength(20)
                        ->rule('nullable')->regex('/^-?\d{1,3}(\.\d+)?$/')->withHelp('seo.geo'),
                    TextInput::make('geo_lng')->label('خط الطول (Longitude)')->placeholder('32.2715')->maxLength(20)
                        ->rule('nullable')->regex('/^-?\d{1,3}(\.\d+)?$/'),
                    Toggle::make('noindex_filtered')->label('صفحات الأقسام بالفلاتر مش تتأرشف')->inline(false)->columnSpanFull()
                        ->helperText('مستحسن: القسم نفسه بيتأرشف، ونسخه بالفلاتر لأ.'),
                    Toggle::make('product_schema')->label('Schema "منتج" لكل صنف')->inline(false)->columnSpanFull()->withHelp('seo.product_schema')   // SEO-1
                        ->helperText('الاسم والكود والصور والماركة والحالة — والسعر والتوفر لو السعر ظاهر للعميل.'),
                ]),

            // SEO-1: JSON-LD إضافي
            Section::make('Schema إضافي (JSON-LD)')->collapsible()->collapsed()
                ->description('لو عايز تضيف بيانات لجوجل مش موجودة أوتوماتيك (مثلًا FAQPage لصفحة، أو Organization بحسابات تانية). اكتب JSON صحيح من غير <script>.')
                ->schema([
                    \Filament\Forms\Components\Repeater::make('extra_schema')->hiddenLabel()->defaultItems(0)->addActionLabel('إضافة Schema')->collapsible()
                        ->itemLabel(fn (array $state) => $state['label'] ?? null)->columns(['default' => 1, 'md' => 3])
                        ->schema([
                            TextInput::make('label')->label('اسم (ليك)')->required()->maxLength(80),
                            Select::make('where')->label('فين')->options(['all' => 'كل الصفحات', 'home' => 'الرئيسية بس', 'path' => 'رابط معيّن'])->default('all')->required()->native(false)->live(),
                            TextInput::make('path')->label('الرابط')->placeholder('/services/* أو /الشحن-والتوصيل')->maxLength(200)
                                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('where') === 'path')->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('where') === 'path'),
                            Textarea::make('json')->label('JSON')->rows(8)->required()->columnSpanFull()->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family:monospace'])
                                ->rule(fn () => function (string $attr, $value, \Closure $fail) {
                                    $j = json_decode((string) $value, true);
                                    if (! is_array($j)) {
                                        $fail('الـ JSON مش صحيح: ' . json_last_error_msg());
                                    } elseif (! isset($j['@type']) && ! isset($j['@graph'])) {
                                        $fail('لازم يبقى فيه "@type" (أو "@graph").');
                                    }
                                })->withHelp('seo.extra_schema'),
                        ]),
                ]),

            Section::make('أدوات جوجل والتتبع')
                ->description('المعرّف بس (مش الكود كله) — ولو لزقت وسم meta كامل للتحقق، هناخد الكود منه لوحده')
                ->collapsible()
                ->columns(2)
                ->schema([
                    TextInput::make('ga4_id')->label('Google Analytics 4')->placeholder('G-XXXXXXXXXX')
                        ->regex('/^G-[A-Z0-9]{4,15}$/i')
                        ->dehydrateStateUsing(fn ($state) => static::upper($state)),
                    TextInput::make('gtm_id')->label('Google Tag Manager')->placeholder('GTM-XXXXXXX')
                        ->regex('/^GTM-[A-Z0-9]{4,12}$/i')
                        ->dehydrateStateUsing(fn ($state) => static::upper($state)),
                    TextInput::make('facebook_pixel_id')->label('Meta (Facebook) Pixel')->placeholder('123456789012345')
                        ->regex('/^\d{10,20}$/'),
                    TextInput::make('google_verification')->label('تحقق Google Search Console')->maxLength(300)
                        ->dehydrateStateUsing(fn ($state) => static::metaContent($state)),
                    TextInput::make('bing_verification')->label('تحقق Bing Webmaster')->maxLength(300)
                        ->dehydrateStateUsing(fn ($state) => static::metaContent($state)),
                ]),
        ]);
    }
}
