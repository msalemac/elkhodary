<?php

namespace Modules\Catalog\Filament\Resources\Brands;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Brands\Pages\ManageBrands;
use Modules\Catalog\Models\Brand;
use Modules\System\Support\Nav;

class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'الماركات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('tag');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public static function getModelLabel(): string
    {
        return 'ماركة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الماركات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(100),
            TextInput::make('slug')->label('الرابط')->maxLength(150)->unique(ignoreRecord: true)
                ->placeholder('لو فاضي ← من الاسم'),
            TextInput::make('country')->label('البلد')->maxLength(60),
            FileUpload::make('logo')->label('اللوجو')->image()
                ->disk('public')->directory('brands')->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])->maxSize(1024)->slim(400, 200),   // FIX-91 (SVG ما بيتلمسش)
            Toggle::make('is_visible')->label('ظاهرة')->default(true)->inline(false),
            Select::make('show_price')->label('السعر للعميل')->native(false)->placeholder('زي اللي فوقه')->options(['1' => 'يظهر', '0' => 'مستخبي'])->withHelp('store.show_price')->helperText('فاضي = زي القسم، أو الإعداد العام'),   // PV-1
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo')->label('')->disk('public')->height(32),
                TextColumn::make('name')->label('الماركة')->searchable()->weight('bold'),
                TextColumn::make('country')->label('البلد')->placeholder('—'),
                IconColumn::make('is_visible')->label('ظاهرة')->boolean(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBrands::route('/')];
    }
}
