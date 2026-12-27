<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Catalog\Settings\MediaSettings;
use Modules\System\Filament\Concerns\LogsSettingsChanges;
use Modules\System\Support\Nav;

/** الإعدادات ← الصور والعلامة المائية */
class ManageMedia extends SettingsPage
{
    use HasPageShield;
    use LogsSettingsChanges;

    protected static string $settings = MediaSettings::class;

    public static function getNavigationLabel(): string
    {
        return 'الصور والعلامة المائية';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('appearance');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('image');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'الصور والعلامة المائية';
    }

    public function form(Schema $schema): Schema
    {
        $on = fn (Get $get) => (bool) $get('watermark_enabled');

        return $schema->components([
            Section::make('الحدود')
                ->columns(3)
                ->schema([
                    Toggle::make('slim_uploads')->label('تصغير صور الواجهة وقت الرفع (WebP)')->columnSpanFull()
                        ->withHelp('catalog.media.slim'),   // FIX-91
                    TextInput::make('max_images')->label('أقصى عدد صور للصنف')->numeric()->minValue(1)->maxValue(30)->required(),
                    TextInput::make('max_image_mb')->label('أقصى حجم للصورة')->numeric()->minValue(1)->maxValue(20)->suffix('ميجا')->required(),
                    TextInput::make('max_video_mb')->label('أقصى حجم للفيديو')->numeric()->minValue(1)->maxValue(50)->suffix('ميجا')->required()
                        ->helperText('لازم upload_max_filesize على السيرفر يبقى أكبر'),
                ]),
            Section::make('العلامة المائية')
                ->description('بتتحط على صور الموقع بس (الصورة الأصلية بتفضل زي ما هي). بعد أي تغيير، الصور القديمة بتتحدّث بالأمر: php artisan media-library:regenerate')
                ->columns(2)
                ->schema([
                    Toggle::make('watermark_enabled')->label('مفعّلة')->live()->columnSpanFull()->withHelp('catalog.media.watermark'),
                    FileUpload::make('watermark_image')->label('صورة العلامة (PNG شفاف)')->image()
                        ->disk('public')->directory('branding')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/webp'])->maxSize(1024)
                        ->required($on)->visible($on),
                    Select::make('watermark_position')->label('المكان')->options(MediaSettings::positions())->native(false)
                        ->required()->visible($on),
                    TextInput::make('watermark_size')->label('الحجم (% من عرض الصورة)')->numeric()->minValue(5)->maxValue(80)
                        ->suffix('%')->required()->visible($on),
                    TextInput::make('watermark_opacity')->label('الوضوح')->numeric()->minValue(5)->maxValue(100)
                        ->suffix('%')->required()->visible($on),
                ]),
        ]);
    }
}
