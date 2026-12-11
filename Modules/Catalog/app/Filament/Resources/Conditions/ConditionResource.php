<?php

namespace Modules\Catalog\Filament\Resources\Conditions;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Conditions\Pages\ManageConditions;
use Modules\Catalog\Models\Condition;
use Modules\System\Support\Nav;

/** الحالات: جديد · استيراد · أستوكات · حديد … (الأساسية 🔒 ما تتمسحش) */
class ConditionResource extends Resource
{
    protected static ?string $model = Condition::class;

    public static function getNavigationLabel(): string
    {
        return 'الحالات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('seal-check');
    }

    public static function getNavigationSort(): ?int
    {
        return 4;
    }

    public static function getModelLabel(): string
    {
        return 'حالة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الحالات';
    }

    public static function canDelete($record): bool
    {
        return $record instanceof Condition && ! $record->is_system && parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(100),
            TextInput::make('key')->label('المفتاح (إنجليزي)')->required()->maxLength(50)
                ->regex('/^[a-z0-9_]+$/')->unique(ignoreRecord: true)
                ->disabled(fn (?Condition $record) => (bool) $record)
                ->helperText(fn (?Condition $record) => $record?->is_system ? '🔒 حالة أساسية' : 'حروف صغيرة وأرقام و _ — ما بيتغيّرش بعد الحفظ'),
            ColorPicker::make('color')->label('لون الشارة')->required(),
            TextInput::make('code_prefix')->label('بادئة الكود')->maxLength(5)->withHelp('catalog.condition.code_prefix')
                ->helperText('الافتراضي — وكل قسم ممكن يحدد بادئة خاصة بيه'),
            Toggle::make('is_unique_set')->label('طقم فريد')->inline(false)->withHelp('catalog.condition.unique_set')
                ->helperText('كل طقم بكوده وصوره، وبيتباع كامل (الاستيراد والأستوكات)'),
            Toggle::make('inspection_enabled')->label('تقرير فحص متاح')->inline(false)->withHelp('catalog.condition.inspection'),
            Toggle::make('is_visible')->label('ظاهرة')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->label('الحالة')->weight('bold')
                    ->description(fn (Condition $record) => $record->is_system ? '🔒 أساسية' : null),
                TextColumn::make('key')->label('المفتاح')->color('gray'),
                TextColumn::make('code_prefix')->label('البادئة')->badge()->placeholder('—'),
                IconColumn::make('is_unique_set')->label('طقم فريد')->boolean(),
                IconColumn::make('inspection_enabled')->label('فحص')->boolean(),
                IconColumn::make('is_visible')->label('ظاهرة')->boolean(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Condition $record) => static::canDelete($record)),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageConditions::route('/')];
    }
}
