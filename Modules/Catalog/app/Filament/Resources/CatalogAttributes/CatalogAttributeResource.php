<?php

namespace Modules\Catalog\Filament\Resources\CatalogAttributes;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\CatalogAttributes\Pages\CreateCatalogAttribute;
use Modules\Catalog\Filament\Resources\CatalogAttributes\Pages\EditCatalogAttribute;
use Modules\Catalog\Filament\Resources\CatalogAttributes\Pages\ListCatalogAttributes;
use Modules\Catalog\Models\Attribute;
use Modules\System\Support\Nav;

/**
 * باني الخصائص: الخاصية نفسها (الاسم، النوع، الوحدة، الاختيارات، أماكن الظهور).
 * ربطها بالأقسام (إجبارية / بتعمل نسخ) من: الأقسام ← تعديل ← الخصائص.
 */
class CatalogAttributeResource extends Resource
{
    protected static ?string $model = Attribute::class;

    protected static ?string $slug = 'attributes';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'الخصائص';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('catalog');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('sliders-horizontal');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'خاصية';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الخصائص';
    }

    public static function form(Schema $schema): Schema
    {
        $hasOptions = fn (Get $get) => in_array($get('type'), ['select', 'multiselect'], true);

        return $schema->columns(3)->components([
            Section::make('الخاصية')
                ->columnSpan(2)
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('الاسم')->required()->maxLength(100)->placeholder('القطر'),
                    TextInput::make('key')->label('المفتاح (إنجليزي)')->required()->maxLength(50)->withHelp('catalog.attribute.key')
                        ->regex('/^[a-z0-9_]+$/')->unique(ignoreRecord: true)
                        ->disabled(fn (?Attribute $record) => (bool) $record)
                        ->helperText('rim_diameter — حروف صغيرة وأرقام و _ · ما بيتغيّرش بعد الحفظ'),
                    Select::make('type')->label('النوع')->options(Attribute::types())->required()->native(false)->live()->withHelp('catalog.attribute.type')
                        ->disabled(fn (?Attribute $record) => (bool) $record)
                        ->helperText(fn (?Attribute $record) => $record ? 'النوع ما بيتغيّرش بعد الحفظ (عشان البيانات المتسجّلة)' : null),
                    TextInput::make('unit')->label('الوحدة')->maxLength(20)->placeholder('بوصة · مم · J'),
                    TextInput::make('decimals')->label('عدد الكسور')->numeric()->minValue(0)->maxValue(3)->default(0)
                        ->visible(fn (Get $get) => $get('type') === 'number'),
                    TextInput::make('help_text')->label('شرح للموظف (اختياري)')->maxLength(300)->columnSpanFull()
                        ->placeholder('مثلًا: مكتوب على ضهر الجنط بعد ET'),
                ]),

            Section::make('بتظهر فين')
                ->columnSpan(1)
                ->schema([
                    Toggle::make('show_in_filter')->label('فلتر في الموقع')->default(true),
                    Select::make('filter_style')->label('شكل الفلتر')->native(false)->default('list')->withHelp('catalog.attribute.filter_style')
                        ->options(Attribute::filterStyles()),
                    Toggle::make('show_in_card')->label('على كارت الصنف'),
                    Toggle::make('show_in_specs')->label('في جدول المواصفات')->default(true),
                    Toggle::make('show_in_title')->label('في اسم الصنف التلقائي')->withHelp('catalog.attribute.show_in_title'),
                ]),

            Section::make('الاختيارات')
                ->description('القيم اللي الموظف بيختار منها · اسحب للترتيب')
                ->columnSpanFull()
                ->visible($hasOptions)
                ->schema([
                    Repeater::make('options')->relationship()->hiddenLabel()
                        ->schema([
                            TextInput::make('value')->label('القيمة')->required()->maxLength(100)
                                ->distinct(),
                            TextInput::make('label')->label('الظاهر (لو مختلف)')->maxLength(100),
                        ])
                        ->columns(2)
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->defaultItems(0)
                        ->grid(2)
                        ->addActionLabel('إضافة اختيار'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['options', 'categories']))
            ->columns([
                TextColumn::make('name')->label('الخاصية')->searchable()->weight('bold')
                    ->description(fn (Attribute $record) => $record->key),
                TextColumn::make('type')->label('النوع')->badge()
                    ->formatStateUsing(fn (string $state) => Attribute::types()[$state] ?? $state),
                TextColumn::make('unit')->label('الوحدة')->placeholder('—'),
                TextColumn::make('options_count')->label('اختيارات')->color('gray'),
                TextColumn::make('categories_count')->label('أقسام')->badge()->color('info'),
                IconColumn::make('show_in_filter')->label('فلتر')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->label('النوع')->options(Attribute::types()),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->paginated([50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCatalogAttributes::route('/'),
            'create' => CreateCatalogAttribute::route('/create'),
            'edit' => EditCatalogAttribute::route('/{record}/edit'),
        ];
    }
}
