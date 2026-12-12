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
