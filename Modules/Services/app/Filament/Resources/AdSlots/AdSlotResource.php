<?php

namespace Modules\Services\Filament\Resources\AdSlots;

use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Services\Filament\Resources\AdSlots\Pages\ManageAdSlots;
use Modules\Services\Models\AdSlot;
use Modules\System\Support\Nav;

/** 📢 أماكن الإعلانات (H-2) — 4 أماكن محجوزة · صورة + رابط + مدة · مقفولة لحد ما تفعّلها */
class AdSlotResource extends Resource
{
    protected static ?string $model = AdSlot::class;

    protected static ?string $slug = 'ad-slots';

    public static function getNavigationLabel(): string
    {
        return 'أماكن الإعلانات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('megaphone');
    }

    public static function getNavigationSort(): ?int
    {
        return 40;
    }

    public static function getModelLabel(): string
    {
        return 'مكان إعلان';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أماكن الإعلانات';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $img = fn (string $name, string $label) => FileUpload::make($name)->label($label)->image()->disk('public')->directory('ads')->visibility('public')
            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(2048);

        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Toggle::make('is_active')->label('شغال')->inline(false)->withHelp('services.ads'),
                TextInput::make('advertiser')->label('المعلن (داخلي)')->maxLength(100),
                $img('image', 'الصورة (كمبيوتر)')->slim(1600, 800)->withHelp('services.ads.size')->required(fn ($get) => (bool) $get('is_active')),
                $img('image_mobile', 'صورة الموبايل (اختياري)')->slim(900, 900),   // FIX-91
                TextInput::make('url')->label('الرابط')->url()->maxLength(300)->placeholder('https://…'),
                TextInput::make('alt')->label('وصف الصورة')->maxLength(150),
                DateTimePicker::make('starts_at')->label('يبدأ (اختياري)')->native(false),
                DateTimePicker::make('ends_at')->label('ينتهي (اختياري)')->native(false)->after('starts_at'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id')
            ->columns([
                TextColumn::make('label')->label('المكان')->weight('bold')->description(fn (AdSlot $r) => $r->advertiser),
                ImageColumn::make('image')->label('')->disk('public')->imageHeight(36),
                ToggleColumn::make('is_active')->label('شغال'),
                TextColumn::make('ends_at')->label('ينتهي')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('clicks')->label('ضغطات')->numeric(),
            ])
            ->recordActions([EditAction::make()->modalWidth('3xl')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdSlots::route('/')];
    }
}
