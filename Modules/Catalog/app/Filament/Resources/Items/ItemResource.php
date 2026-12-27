<?php

namespace Modules\Catalog\Filament\Resources\Items;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Catalog\Filament\Resources\Items\Pages\CreateItem;
use Modules\Catalog\Filament\Resources\Items\Pages\EditItem;
use Modules\Catalog\Filament\Resources\Items\Pages\ListItems;
use Modules\Catalog\Filament\Resources\Items\RelationManagers\VariantsRelationManager;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemVariant;
use Modules\Catalog\Models\StorageLocation;
use Modules\Catalog\Models\Supplier;
use Modules\Catalog\Support\Inspection;
use Modules\Catalog\Support\ItemAttributes;
use Modules\Catalog\Support\ItemCode;
use Modules\Catalog\Support\SmartInput;
use Modules\Catalog\Support\Watermark;
use Modules\System\Support\Nav;

/**
 * الأصناف: القسم والحالة ← المواصفات (من باني الخصائص) ← الاسم ← التاجر والمخزون ← الوحدات.
 * النسخ (لو القسم فيه خصائص "بتعمل نسخ") من تاب "النسخ" تحت صفحة التعديل.
 * 🔒 التاجر وكوده: بصلاحية field.supplier.view بس، وعمرهم ما بيظهروا في الموقع.
 */
class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return 'الأصناف';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('package');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getModelLabel(): string
    {
        return 'صنف';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الأصناف';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'title'];
    }

    public static function canSeeSupplier(): bool
    {
        $user = auth()->user();

        return \Modules\System\Support\Fields::can('supplier', $user instanceof User ? $user : null);   // F-1
    }

    // ===== المراجعة (STEP 12) =====

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => Item::userCanPublish()
            ? Item::where('status', 'in_review')->count()
            : Item::where('status', 'returned')->where('created_by', auth()->id())->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return Item::userCanPublish() ? 'warning' : 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return Item::userCanPublish() ? 'مستنية مراجعتك' : 'راجعة ليك للتعديل';
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')->label('موافقة ونشر')->icon('heroicon-o-check-circle')->color('success')
            ->visible(fn (Item $record) => $record->status === 'in_review' && Item::userCanPublish())
            ->requiresConfirmation()
            ->modalDescription('الصنف هيبقى "متاح" ويظهر في الموقع.')
            ->action(function (Item $record) {
                $record->approve();
                Notification::make()->success()->title('اتنشر ✓')->send();
            });
    }

    public static function returnAction(): Action
    {
        return Action::make('return')->label('رجّعه للتعديل')->icon('heroicon-o-arrow-uturn-left')->color('danger')
            ->visible(fn (Item $record) => $record->status === 'in_review' && Item::userCanPublish())
            ->schema([
                Select::make('field')->label('الغلط في')->native(false)
                    ->options(['category' => 'القسم / الحالة', 'specs' => 'المواصفات', 'images' => 'الصور', 'title' => 'الاسم والوصف', 'stock' => 'التاجر / الكمية', 'other' => 'حاجة تانية']),
                Textarea::make('message')->label('الملاحظة للموظف')->required()->rows(3)
                    ->placeholder('مثلًا: الأوفست مكتوب 54 والصورة بتقول 45 — راجعه'),
            ])
            ->action(function (Item $record, array $data) {
                $record->returnWithNote($data['field'] ?? null, $data['message']);
                Notification::make()->success()->title('اترجع للموظف بالملاحظة')->send();
            });
    }

    public static function submitAction(): Action
    {
        return Action::make('submit')->label('ابعته للمراجعة')->icon('heroicon-o-paper-airplane')->color('warning')
            ->visible(fn (Item $record) => in_array($record->status, ['draft', 'returned'], true) && ! Item::userCanPublish())
            ->requiresConfirmation()
            ->action(function (Item $record) {
                $record->submitForReview();
                Notification::make()->success()->title('اتبعت للمراجعة ✓')->send();
            });
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /** خانات النسخة (التاجر/الكود/المكان/الكمية) — بتتستخدم في الصنف (النسخة الافتراضية) وفي تاب النسخ */
    public static function variantFields(string $prefix = ''): array
    {
        $p = $prefix ? rtrim($prefix, '.') . '.' : '';

        return [
            Select::make($p . 'supplier_id')->label('التاجر 🔒')->native(false)->searchable()->preload()
                ->options(fn () => Supplier::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                ->visible(fn () => static::canSeeSupplier())
                ->live(),
            TextInput::make($p . 'supplier_code')->label('كود التاجر 🔒')->maxLength(60)
                ->visible(fn () => static::canSeeSupplier())
                ->withHelp('catalog.item.supplier_code')
                ->rule(fn (Get $get, $record) => function (string $attribute, $value, \Closure $fail) use ($get, $p, $record) {
                    // النسخة نفسها ما تتحسبش تكرار: في تاب النسخ $record = النسخة، وفي الصنف = النسخة الافتراضية
                    $exceptId = $record instanceof ItemVariant ? $record->id
                        : ($record instanceof Item ? $record->defaultVariant?->id : null);
                    $dup = ItemVariant::findDuplicateSupplierCode((int) $get($p . 'supplier_id') ?: null, $value, $exceptId);
                    if ($dup) {
                        $fail('⚠ الكود ده متسجّل قبل كده عند نفس التاجر على الصنف ' . $dup->item?->code . ' — ' . $dup->item?->title);
                    }
                }),
            Select::make($p . 'storage_location_id')->label('مكان التخزين')->native(false)->searchable()
                ->options(fn () => StorageLocation::where('is_active', true)->orderBy('code')->get()
                    ->mapWithKeys(fn ($l) => [$l->id => trim(($l->code ? $l->code . ' — ' : '') . $l->name)])),
            TextInput::make($p . 'stock_qty')->label('الكمية (بالوحدة الأساسية)')->numeric()->minValue(0)->default(0)
                ->withHelp('catalog.item.stock_qty'),
            TextInput::make($p . 'low_stock_threshold')->label('نبّهني لما تقل عن')->numeric()->minValue(0),
        ];
    }

    // ===== أجزاء الفورم (مشتركة بين شاشة التعديل والـ Wizard) =====

    public static function basicsFields(): array
    {
        return [
            Select::make('primary_category_id')->label('القسم')->required()->native(false)->searchable()
                ->options(fn () => Category::treeOptions())
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('condition_id', null))
                ->withHelp('catalog.item.category'),
            Select::make('condition_id')->label('الحالة')->required()->native(false)
                ->options(fn (Get $get) => ($c = Category::with('conditions')->find($get('primary_category_id')))
                    ? $c->effectiveConditions()->pluck('name', 'id')->all() : [])
                ->live()
                ->helperText(fn (Get $get, ?Item $record) => $record ? 'الكود: ' . $record->code
                    : (($get('primary_category_id') && $get('condition_id'))
                        ? 'الكود هيبقى: ' . ItemCode::prefixFor((int) $get('primary_category_id'), (int) $get('condition_id')) . '-…'
                        : null)),
            Select::make('brand_id')->label('الماركة')->native(false)->searchable()
                ->options(fn () => Brand::orderBy('sort_order')->pluck('name', 'id'))
                ->createOptionForm([TextInput::make('name')->label('اسم الماركة')->required()->maxLength(100)])
                ->createOptionUsing(fn (array $data) => Brand::create(['name' => $data['name'], 'is_visible' => true])->id)
                ->live(),
            Select::make('extraCategories')->label('يظهر كمان في')->relationship('extraCategories', 'name')
                ->multiple()->native(false)->preload()
                ->withHelp('catalog.item.extra_categories'),
        ];
    }

    /** الكتابة الذكية (سطر واحد ← الخانات) — للكاوتش والجنوط حسب القسم الرئيسي */
    public static function smartField(): TextInput
    {
        $root = fn (Get $get) => ($c = Category::find($get('primary_category_id')))
            ? (collect($c->ancestors())->first() ?? $c)->key : null;

        return TextInput::make('smart')->label('اكتب المقاس في سطر واحد ✨')
            ->dehydrated(false)
            ->visible(fn (Get $get) => in_array($root($get), ['tires', 'rims'], true))
            ->placeholder(fn (Get $get) => $root($get) === 'tires' ? '205/55R16 91V' : '17x7.5 5x114.3 ET45 CB73.1')
            ->live(onBlur: true)
            ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($root) {
                if (blank($state)) {
                    return;
                }
                $values = $root($get) === 'tires' ? SmartInput::tire($state) : SmartInput::rim($state);
                foreach ($values as $key => $value) {
                    $set('attrs.' . $key, $value);
                }
                Notification::make()->title($values ? 'اتملى ' . count($values) . ' خانات — راجعهم' : 'مش قادر أقرا المقاس — اكتبه زي المثال')
                    ->{$values ? 'success' : 'warning'}()->send();
            })
            ->columnSpanFull()
            ->withHelp('catalog.item.smart');
    }

    public static function specsSchema(Get $get): array
    {
        $id = $get('primary_category_id') ? (int) $get('primary_category_id') : null;

        return array_merge([static::smartField()], ItemAttributes::fields($id));
    }

    public static function nameFields(): array
    {
        return [
            TextInput::make('title')->label('اسم الصنف')->required()->maxLength(200)
                ->withHelp('catalog.item.title')
                ->suffixAction(
                    Action::make('suggestTitle')->icon('heroicon-o-sparkles')->tooltip('اقترح اسم من المواصفات')
                        ->action(fn (Get $get, Set $set) => $set('title', static::suggestedTitle($get)))
                ),
            TextInput::make('summary')->label('وصف قصير (سطر)')->maxLength(500),
            RichEditor::make('description')->label('الوصف')->toolbarButtons([
                'bold', 'italic', 'underline', 'bulletList', 'orderedList', 'h2', 'h3', 'link', 'undo', 'redo',
            ]),
            TextInput::make('warranty')->label('الضمان')->maxLength(300)->placeholder('مثلًا: ضمان 6 شهور ضد عيوب الصناعة')->withHelp('catalog.item.warranty'),   // FIX-89
        ];
    }

    public static function suggestedTitle(Get $get): string
    {
        $brand = $get('brand_id') ? Brand::find($get('brand_id'))?->name : null;

        return ItemAttributes::suggestTitle(
            $get('primary_category_id') ? (int) $get('primary_category_id') : null,
            $brand,
            (array) $get('attrs'),
        );
    }

    public static function mediaFields(): array
    {
        return [
            SpatieMediaLibraryFileUpload::make('images')->label('الصور')->collection('images')->disk('public')   // FIX-86: كانت بتروح للخاص (local) ← 404 في الموقع
                ->multiple()->reorderable()->image()->imageEditor()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxFiles(fn () => Watermark::settings()?->max_images ?? 10)
                ->maxSize(fn () => (Watermark::settings()?->max_image_mb ?? 5) * 1024)
                ->panelLayout('grid')
                ->withHelp('catalog.item.images'),
            TextInput::make('video_url')->label('رابط فيديو (يوتيوب / تيك توك…)')->url()->maxLength(500),
            SpatieMediaLibraryFileUpload::make('video')->label('أو ارفع فيديو MP4')->collection('video')->disk('public')
                ->acceptedFileTypes(['video/mp4'])
                ->maxSize(fn () => (Watermark::settings()?->max_video_mb ?? 10) * 1024),
        ];
    }

    public static function saleFields(): array
    {
        return [
            Select::make('sale_mode')->label('بيتباع')->native(false)->required()->default('single')
                ->options(Item::saleModes())->live()
                ->withHelp('catalog.item.sale_mode'),
            TextInput::make('set_size')->label('عدد القطع في الطقم')->numeric()->minValue(1)->maxValue(10)
                ->visible(fn (Get $get) => $get('sale_mode') === 'set_only')
                ->required(fn (Get $get) => $get('sale_mode') === 'set_only')
                ->withHelp('catalog.item.set_size'),   // FIX-89
        ];
    }

    public static function unitsRepeater(): Repeater
    {
        return Repeater::make('units')->relationship()->hiddenLabel()
            ->schema([
                TextInput::make('name')->label('الوحدة')->required()->maxLength(50),
                TextInput::make('factor')->label('= كام قطعة')->numeric()->minValue(0.001)->required()->default(1)
                    ->disabled(fn (Get $get) => (bool) $get('is_base'))->dehydrated(),
                Toggle::make('sellable')->label('بيع')->default(true)->inline(false),
                Toggle::make('purchasable')->label('شراء')->default(true)->inline(false),
                Toggle::make('is_base')->label('أساسية')->disabled()->dehydrated()->inline(false),
            ])
            ->columns(5)
            ->orderColumn('sort_order')
            ->defaultItems(0)
            ->addActionLabel('إضافة وحدة')
            ->withHelp('catalog.item.units');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('راجع للتعديل')
                ->icon('heroicon-o-exclamation-triangle')->iconColor('danger')
                ->columnSpanFull()
                ->visible(fn (?Item $record) => $record?->status === 'returned' && filled($record?->review_note))
                ->schema([
                    TextEntry::make('review_note_view')->hiddenLabel()
                        ->state(fn (?Item $record) => trim(($record?->review_note['message'] ?? '')
                            . ' — ' . ($record?->review_note['by'] ?? '') . ' (' . ($record?->review_note['at'] ?? '') . ')'))
                        ->color('danger')->weight('bold'),
                ]),

            Group::make()->columnSpan(2)->schema([
                Section::make('القسم والحالة')->columns(2)->schema(static::basicsFields()),

                Section::make('المواصفات')
                    ->description(fn (Get $get) => $get('primary_category_id') ? null : 'اختار القسم الأول — الخانات بتظهر حسبه')
                    ->columns(2)
                    ->schema(fn (Get $get) => static::specsSchema($get)),

                Section::make('تقرير الفحص')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->description('اختياري — بيظهر للحالات اللي فيها "تقرير فحص"')
                    ->collapsible()
                    ->visible(fn (Get $get) => Inspection::appliesTo($get('condition_id')))
                    ->schema(Inspection::fields()),

                Section::make('الاسم والوصف')->schema(static::nameFields()),

                Section::make('الصور والفيديو')
                    ->description(fn () => 'لحد ' . (Watermark::settings()?->max_images ?? 10) . ' صور · اسحب للترتيب (الأولى = الغلاف)'
                        . (Watermark::path() ? ' · العلامة المائية بتتحط لوحدها على صور الموقع' : ''))
                    ->schema(static::mediaFields()),

                Section::make('التاجر والمخزون')
                    ->description('للصنف اللي مالوش نسخ — ولو ليه نسخ، كل نسخة ليها بياناتها في تاب "النسخ" تحت')
                    ->columns(2)
                    ->visible(fn (?Item $record) => ! $record?->has_variants)
                    ->schema(static::variantFields('dv')),

                Section::make('الوحدات')
                    ->description('القطعة هي الأساسية والمخزون دايمًا بيها · ضيف وحدات تانية (طقم 20 = 20 قطعة)')
                    ->collapsible()->collapsed()
                    ->schema([static::unitsRepeater()]),
            ]),

            Group::make()->columnSpan(1)->schema([
                Section::make('الحالة')
                    ->schema([
                        Select::make('status')->label('حالة الصنف')->native(false)->required()->default('draft')
                            ->options(fn (?Item $record) => Item::statusOptionsFor($record?->status))
                            ->withHelp('catalog.item.status'),
                        Toggle::make('is_featured')->label('مميز (يظهر في الرئيسية)')->withHelp('catalog.item.is_featured'),   // FIX-89
                        Select::make('show_price')->label('السعر للعميل')->native(false)->placeholder('زي اللي فوقه')->options(['1' => 'يظهر', '0' => 'مستخبي'])->withHelp('store.show_price')->helperText('فاضي = زي الماركة أو القسم أو الإعداد العام'),   // PV-1
                        Select::make('show_supplier_code')->label('كود التاجر في صفحة الصنف')->native(false)->placeholder('زي الإعداد العام')
                            ->options(['1' => 'يظهر', '0' => 'مستخبي'])->withHelp('store.show_supplier_code'),
                        TextInput::make('max_discount')->label('أقصى خصم (٪)')->numeric()->minValue(0)->maxValue(100)->step(0.5)->suffix('٪')
                            ->placeholder('زي القسم')->withHelp('catalog.max_discount')
                            ->visible(fn () => \Modules\System\Support\Fields::can('price_edit')),   // F-84
                    ]),
                Section::make('طريقة البيع')->schema(static::saleFields()),
                Section::make('داخلي')->description('ما بيظهرش للعميل')->collapsible()
                    ->schema([Textarea::make('internal_notes')->label('ملاحظات داخلية')->rows(3)->withHelp('catalog.item.internal_notes')]),   // FIX-89
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'condition', 'brand'])
                ->withCount('variants')->withSum('variants', 'stock_qty'))
            ->columns([
                SpatieMediaLibraryImageColumn::make('images')->label('')->collection('images')->conversion('thumb')
                    ->limit(1)->square()->size(48)->defaultImageUrl(null),
                TextColumn::make('code')->label('الكود')->weight('bold')->copyable()->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $w) => $w
                        ->where('code', 'like', "%{$search}%")
                        ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', 'like', "%{$search}%")
                            ->orWhere('supplier_code', 'like', "%{$search}%")))),
                TextColumn::make('title')->label('الصنف')->searchable()->limit(50)->wrap(),
                TextColumn::make('category.name')->label('القسم')->color('gray'),
                TextColumn::make('condition.name')->label('الحالة')->badge()
                    ->color(fn (Item $record) => $record->condition?->color ? Color::hex($record->condition->color) : 'gray'),
                TextColumn::make('brand.name')->label('الماركة')->placeholder('—')->toggleable(),
                TextColumn::make('variants_sum_stock_qty')->label('الكمية')->numeric(decimalPlaces: 0)
                    ->description(fn (Item $record) => $record->variants_count > 1 ? $record->variants_count . ' نسخ' : null),
                TextColumn::make('status')->label('الوضع')->badge()
                    ->formatStateUsing(fn (string $state) => Item::statuses()[$state] ?? $state)
                    ->color(fn (string $state) => Item::statusColors()[$state] ?? 'gray'),
                TextColumn::make('is_training')->label('')->badge()->color('warning')
                    ->formatStateUsing(fn ($state) => $state ? '🎓 تدريب' : null)
                    ->visible(fn () => \Modules\System\Support\Training::active()),
                TextColumn::make('updated_at')->label('آخر تعديل')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('category')->label('القسم')
                    ->options(fn () => Category::treeOptions())
                    ->query(function (Builder $query, array $data) {
                        $c = $data['value'] ? Category::find($data['value']) : null;

                        return $c ? $query->whereIn('primary_category_id', array_merge([$c->id], $c->descendantIds())) : $query;
                    }),
                SelectFilter::make('condition_id')->label('الحالة')->relationship('condition', 'name'),
                SelectFilter::make('brand_id')->label('الماركة')->relationship('brand', 'name')->searchable(),
                SelectFilter::make('status')->label('الوضع')->options(Item::statuses())->multiple(),
                TrashedFilter::make()->label('المحذوف'),
            ])
            ->recordActions([
                static::approveAction(),
                static::returnAction(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [VariantsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
