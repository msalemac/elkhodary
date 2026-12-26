<?php

namespace Modules\System\Filament\Resources\CustomIcons;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\System\Filament\Resources\CustomIcons\Pages\ManageCustomIcons;
use Modules\System\Models\CustomIcon;
use Modules\System\Support\Nav;

/** ⭐ F-85: أيقوناتي — ارفع أيقونة (SVG/PNG/WebP) وهتلاقيها في اختيار الأيقونة في كل حتة (الأقسام، الخدمات، القوايم، كروت الرئيسية…) */
class CustomIconResource extends Resource
{
    protected static ?string $model = CustomIcon::class;

    protected static ?string $slug = 'my-icons';

    public static function getNavigationLabel(): string
    {
        return 'أيقوناتي';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('appearance');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('star');
    }

    public static function getNavigationSort(): ?int
    {
        return 30;
    }

    public static function getModelLabel(): string
    {
        return 'أيقونة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أيقوناتي';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم (للبحث)')->required()->maxLength(60)->withHelp('system.custom_icon.name'),
            TextInput::make('key')->label('الكود (إنجليزي)')->maxLength(60)->unique(ignoreRecord: true)->placeholder('فاضي = من الاسم')
                ->regex('/^[a-z0-9-]*$/')->validationMessages(['regex' => 'إنجليزي صغير وأرقام وشرطة بس.'])->withHelp('system.custom_icon.key'),
            FileUpload::make('path')->label('الأيقونة')->required()->columnSpanFull()
                ->disk('public')->directory('icons')->visibility('public')
                ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp'])->maxSize(300)
                ->imagePreviewHeight('96')->withHelp('system.custom_icon.file'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('path')->label('')->disk('public')->imageSize(36),
                TextColumn::make('name')->label('الاسم')->weight('bold')->searchable(),
                TextColumn::make('key')->label('الكود')->formatStateUsing(fn (string $state) => CustomIcon::PREFIX . $state)->color('gray')
                    ->copyable()->copyableState(fn (CustomIcon $r) => $r->value())->copyMessage('اتنسخ ✓')->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('updated_at')->label('آخر تعديل')->since()->toggleable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomIcons::route('/')];
    }
}
