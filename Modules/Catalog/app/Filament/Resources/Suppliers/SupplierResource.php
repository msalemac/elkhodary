<?php

namespace Modules\Catalog\Filament\Resources\Suppliers;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Suppliers\Pages\ManageSuppliers;
use Modules\Catalog\Models\Supplier;
use Modules\System\Support\Nav;

/** 🔒 التجار — سري: الشاشة بصلاحية، وعمرهم ما بيظهروا في الموقع */
class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'التجار 🔒';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('truck');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getModelLabel(): string
    {
        return 'تاجر';
    }

    public static function getPluralModelLabel(): string
    {
        return 'التجار';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(150),
            TextInput::make('code')->label('كود داخلي')->maxLength(20)->unique(ignoreRecord: true)->placeholder('SUP-01')->withHelp('stock.supplier.code'),
            TextInput::make('phone')->label('التليفون')->tel()->maxLength(30),
            TextInput::make('payment_terms')->label('شروط الدفع')->maxLength(150)->placeholder('كاش · آجل 30 يوم · نص ونص')->withHelp('stock.supplier.terms'),
            TextInput::make('address')->label('العنوان')->maxLength(300)->columnSpanFull(),
            Textarea::make('notes')->label('ملاحظات')->rows(3)->columnSpanFull(),
            Toggle::make('is_active')->label('شغال معانا')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('variants'))
            ->columns([
                TextColumn::make('name')->label('التاجر')->searchable()->weight('bold'),
                TextColumn::make('code')->label('الكود')->placeholder('—')->searchable(),
                TextColumn::make('phone')->label('التليفون')->placeholder('—')->copyable(),
                TextColumn::make('payment_terms')->label('شروط الدفع')->placeholder('—')->toggleable(),
                TextColumn::make('variants_count')->label('أصناف')->badge()->color('info'),
                IconColumn::make('is_active')->label('شغال')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->visible(fn (Supplier $record) => $record->variants_count == 0)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSuppliers::route('/')];
    }
}
