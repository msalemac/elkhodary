<?php

namespace Modules\Catalog\Filament\Resources\Categories;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Categories\Pages\CreateCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\ListCategories;
use Modules\Catalog\Filament\Resources\Categories\RelationManagers\AttributesRelationManager;
use Modules\Catalog\Filament\Resources\Categories\RelationManagers\ConditionsRelationManager;
use Modules\Catalog\Models\Category;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Support\Icons;
use Modules\System\Support\Nav;

/** الأقسام: شجرة مفتوحة المستويات · الحالات والخصائص لكل قسم (تابات تحت فورم التعديل) */
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'الأقسام';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('tree-structure');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return 'قسم';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الأقسام';
    }

    /** 🔒 الأساسي واللي تحته أقسام ما يتمسحش */
    public static function canDelete($record): bool
    {
        return $record instanceof Category && ! $record->isSystem() && ! $record->children()->exists()
            && parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        // FIX-62: العمود الأساسي (البيانات + السيو) في Group واحد ← الكارت الجانبي يبدأ من فوق جنبه مش تحت
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
            Section::make()
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('اسم القسم')->required()->maxLength(100)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                            if ($operation === 'create' && blank($get('slug'))) {
                                $set('slug', Category::makeSlug($state));
                            }
                        }),
                    Select::make('parent_id')->label('تحت قسم')->native(false)->searchable()->withHelp('catalog.category.parent')
                        ->options(fn (?Category $record) => Category::treeOptions(
                            $record ? array_merge([$record->id], $record->descendantIds()) : []
                        ))
                        ->placeholder('قسم رئيسي')
                        ->disabled(fn (?Category $record) => $record?->isSystem() ?? false)
                        ->helperText(fn (?Category $record) => $record?->isSystem() ? '🔒 قسم أساسي — مكانه ثابت' : 'اللي تحته بياخد خصائصه وحالاته'),
                    TextInput::make('slug')->label('الرابط')->required()->maxLength(150)->withHelp('catalog.category.slug')
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn (?string $state) => Category::makeSlug($state))
                        ->helperText('عربي أو إنجليزي — بيظهر في رابط القسم على الموقع'),
                    IconPicker::make('icon'),
                    Textarea::make('description')->label('وصف القسم')->rows(3)->maxLength(1000)->columnSpanFull()
                        ->helperText('بيظهر فوق المنتجات في صفحة القسم، وبيفيد في جوجل'),
                ]),
            // FIX-128: أزرار المقاسات فوق صفحة القسم
            Section::make('أزرار "اختار مقاسك"')->columns(2)->collapsible()
                ->description('أزرار كبيرة ملوّنة بالمقاس فوق المنتجات — العميل يدوس المقاس تظهر النتايج. القسم الفرعي بياخد إعداد اللي فوقه لو ملوش.')
                ->schema([
                        Toggle::make('size_bar.enabled')->label('الأزرار شغالة')->inline(false)->live()->withHelp('catalog.size_bar'),
                        Select::make('size_bar.style')->label('الألوان')->native(false)->selectablePlaceholder(false)->default('gradient')->withHelp('catalog.size_bar.style')
                            ->options(['gradient' => 'متدرّجة (أحمر ← برتقالي)', 'brand' => 'لون البراند', 'rainbow' => 'لون مختلف لكل مقاس']),
                        Select::make('size_bar.primary')->label('الخطوة 1 — المقاس الأساسي')->native(false)->options(fn (?Category $record) => $record ? $record->effectiveAttributes()->filter(fn ($a) => $a->show_in_filter)->pluck('name', 'key')->all() : [])->withHelp('catalog.size_bar.primary')
                            ->required(fn (Get $get) => (bool) $get('size_bar.enabled'))->helperText('غالبًا القطر'),
                        Select::make('size_bar.secondary')->label('الخطوة 2 (بعد ما يختار)')->native(false)->multiple()->maxItems(2)->options(fn (?Category $record) => $record ? $record->effectiveAttributes()->filter(fn ($a) => $a->show_in_filter)->pluck('name', 'key')->all() : [])->withHelp('catalog.size_bar.secondary')
                            ->helperText('الجنوط: PCD · الكاوتش: العرض + النسبة (بيظهروا 195/65)'),
                        Toggle::make('size_bar.show_secondary')->label('اعرض الخطوة 2')->inline(false)->withHelp('catalog.size_bar.show_secondary'),
                        Toggle::make('size_bar.counts')->label('عدد الأصناف على كل زرار')->inline(false)->default(true)->withHelp('catalog.size_bar.counts'),
                ])
                ->visible(fn (?Category $record) => (bool) $record),

            Section::make('السيو (جوجل)')->columns(2)->collapsible()->collapsed()
                ->description('اختياري — لو فاضي بيتكتب أوتوماتيك من اسم القسم ووصفه.')
                ->schema([
                    TextInput::make('meta_title')->label('العنوان في جوجل')->maxLength(70)->withHelp('catalog.category.seo')
                        ->helperText('أقل من 60 حرف أحسن — مثلًا: كاوتش استيراد بالإسماعيلية'),
                    Textarea::make('meta_description')->label('الوصف في جوجل')->rows(2)->maxLength(300)
                        ->helperText('150 حرف تقريبًا'),
                    RichEditor::make('seo_text')->label('نص تحت المنتجات')->columnSpanFull()
                        ->toolbarButtons(['bold', 'italic', 'link', 'h2', 'h3', 'bulletList'])
                        ->helperText('فقرة أو اتنين عن القسم (المقاسات، الماركات، الضمان) — بتساعد في الظهور في جوجل'),
                ]),
            ]),
            Section::make()
                ->columnSpan(1)
                ->schema([
                    FileUpload::make('image')->label('صورة القسم')->image()
                        ->disk('public')->directory('categories')->visibility('public')
                        ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(2048)->slim(800, 800),   // FIX-91
                    Toggle::make('is_visible')->label('ظاهر في الموقع')->default(true),
                    Select::make('show_price')->label('السعر للعميل')->native(false)->placeholder('زي اللي فوقه')->options(['1' => 'يظهر', '0' => 'مستخبي'])->withHelp('store.show_price')
                        ->helperText('فاضي = زي القسم اللي فوقه، أو الإعداد العام'),   // PV-1
                    TextInput::make('max_discount')->label('أقصى خصم (٪)')->numeric()->minValue(0)->maxValue(100)->step(0.5)->suffix('٪')
                        ->placeholder('زي اللي فوقه')->withHelp('catalog.max_discount')
                        ->visible(fn () => \Modules\System\Support\Fields::can('price_edit')),   // F-84
                    TextInput::make('sort_order')->label('الترتيب')->numeric()->minValue(0)->default(0)
                        ->helperText('الأصغر الأول (جوه نفس الأب)'),
                    TextInput::make('key')->label('المفتاح 🔒')->disabled()->dehydrated(false)
                        ->visible(fn (?Category $record) => $record?->isSystem() ?? false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['children', 'catalogAttributes'])->with('conditions'))
            ->columns([
                TextColumn::make('name')->label('القسم')->searchable()->weight('bold')
                    ->icon(fn (Category $record) => Icons::component($record->icon))
                    ->formatStateUsing(fn (string $state, Category $record) => ($record->depth ? str_repeat('　', $record->depth) . '↳ ' : '') . $state)
                    ->description(fn (Category $record) => $record->isSystem() ? '🔒 أساسي' : null),
                TextColumn::make('conditions.name')->label('الحالات')->badge()->color('gray'),
                TextColumn::make('catalog_attributes_count')->label('خصائص خاصة')->badge()->color('info'),
                TextColumn::make('children_count')->label('أقسام فرعية')->color('gray'),
                IconColumn::make('is_visible')->label('ظاهر')->boolean(),
                TextColumn::make('sort_order')->label('ترتيب')->color('gray')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tree_path')
            ->filters([
                SelectFilter::make('root')->label('القسم الرئيسي')
                    ->options(fn () => Category::whereNull('parent_id')->orderBy('sort_order')->pluck('name', 'id'))
                    ->query(function ($query, array $data) {
                        if (! $data['value']) {
                            return $query;
                        }
                        $root = Category::find($data['value']);

                        return $root ? $query->where('tree_path', 'like', $root->tree_path . '%') : $query;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Category $record) => static::canDelete($record)),
            ])
            ->paginated([50, 100]);
    }

    public static function getRelations(): array
    {
        return [
            AttributesRelationManager::class,
            ConditionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
