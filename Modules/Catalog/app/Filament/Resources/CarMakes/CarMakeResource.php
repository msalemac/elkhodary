<?php

namespace Modules\Catalog\Filament\Resources\CarMakes;

use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\CarMakes\Pages\ManageCarMakes;
use Modules\Catalog\Models\CarMake;
use Modules\System\Support\Nav;

/** 🚗 الماركات: الاسم العربي · مشهورة في مصر (بتظهر فوق) · إظهار · ترتيب (STEP 23) */
class CarMakeResource extends Resource
{
    protected static ?string $model = CarMake::class;

    public static function getNavigationLabel(): string
    {
        return 'الماركات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('tag');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'ماركة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'ماركات العربيات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم (من المصدر)')->required()->maxLength(80)->unique(ignoreRecord: true),
            TextInput::make('name_ar')->label('بالعربي')->maxLength(80),
            TextInput::make('slug')->label('الرابط')->required()->maxLength(90)->unique(ignoreRecord: true),
            TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
            Toggle::make('is_popular')->label('مشهورة في مصر (فوق في الاختيار)')->inline(false),
            Toggle::make('is_visible')->label('ظاهرة')->inline(false)->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('cars'))
            ->defaultSort('is_popular', 'desc')
            ->columns([
                TextColumn::make('name')->label('الماركة')->searchable()->sortable()->description(fn (CarMake $r) => $r->name_ar),
                TextColumn::make('cars_count')->label('عربيات')->badge()->sortable(),
                ToggleColumn::make('is_popular')->label('مشهورة في مصر'),
                ToggleColumn::make('is_visible')->label('ظاهرة'),
            ])
            ->filters([
                TernaryFilter::make('is_popular')->label('مشهورة في مصر'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCarMakes::route('/')];
    }
}
