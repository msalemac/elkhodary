<?php

namespace Modules\Catalog\Filament\Resources\StorageLocations;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\StorageLocations\Pages\ManageStorageLocations;
use Modules\Catalog\Models\StorageLocation;
use Modules\System\Support\Nav;

/** أماكن التخزين (رفوف / مخازن) — داخلي، ما بيظهرش في الموقع */
class StorageLocationResource extends Resource
{
    protected static ?string $model = StorageLocation::class;

    public static function getNavigationLabel(): string
    {
        return 'أماكن التخزين';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('catalog');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('warehouse');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public static function getModelLabel(): string
    {
        return 'مكان تخزين';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أماكن التخزين';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(100)->placeholder('رف 3 — المخزن الخلفي'),
            TextInput::make('code')->label('الكود')->maxLength(30)->unique(ignoreRecord: true)->placeholder('A-03'),
            TextInput::make('notes')->label('ملاحظات')->maxLength(300)->columnSpanFull(),
            Toggle::make('is_active')->label('مستخدم')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('الكود')->badge()->placeholder('—')->searchable(),
                TextColumn::make('name')->label('المكان')->searchable()->weight('bold'),
                TextColumn::make('notes')->label('ملاحظات')->limit(50)->color('gray'),
                IconColumn::make('is_active')->label('مستخدم')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStorageLocations::route('/')];
    }
}
