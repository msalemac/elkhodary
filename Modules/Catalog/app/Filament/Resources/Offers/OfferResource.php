<?php

namespace Modules\Catalog\Filament\Resources\Offers;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Offers\Pages\ManageOffers;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\Offer;
use Modules\System\Support\Nav;

/** O-1: العروض والخصومات للعميل */
class OfferResource extends Resource
{
    protected static ?string $model = Offer::class;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return 'العروض والخصومات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('gallery');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('percent');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return 'عرض';
    }

    public static function getPluralModelLabel(): string
    {
        return 'العروض والخصومات';
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = Offer::query()->running()->count()) ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        $is = fn (string $v) => fn (Get $get) => $get('applies_to') === $v;

        return $schema->columns(['default' => 1, 'md' => 2])->components([
            Section::make('العرض')->columns(['default' => 1, 'md' => 2])->columnSpanFull()->schema([
                TextInput::make('title')->label('اسم العرض')->required()->maxLength(150)->placeholder('عرض الشتا على الجنوط')->withHelp('catalog.offer'),
                Radio::make('type')->label('نوع الخصم')->options(['percent' => 'نسبة %', 'amount' => 'مبلغ بالجنيه'])->default('percent')->inline()->required()->live()->withHelp('catalog.offer.value'),
                TextInput::make('value')->label(fn (Get $get) => $get('type') === 'amount' ? 'المبلغ (ج)' : 'النسبة (%)')->numeric()->required()
                    ->minValue(0.01)->maxValue(fn (Get $get) => $get('type') === 'amount' ? 1000000 : 90),
                TextInput::make('badge_label')->label('كلام الشارة على الصنف')->maxLength(40)->placeholder('فاضي = "خصم 10%"')->withHelp('catalog.offer.badge'),
                ColorPicker::make('badge_color')->label('لون الشارة')->default('#E31E24'),
                Textarea::make('description')->label('وصف قصير (بيظهر في صفحة العروض)')->rows(2)->maxLength(500)->columnSpanFull(),
            ]),
            Section::make('على إيه؟')->columns(['default' => 1, 'md' => 2])->columnSpanFull()->schema([
                Select::make('applies_to')->label('العرض على')->options(Offer::APPLIES)->default('all')->required()->native(false)->live()->withHelp('catalog.offer.applies'),
                Select::make('category_ids')->label('الأقسام')->multiple()->native(false)->visible($is('categories'))->required($is('categories'))
                    ->options(fn () => Category::query()->orderBy('depth')->orderBy('sort_order')->pluck('name', 'id'))
                    ->helperText('القسم بيشمل الأقسام اللي جواه.'),
                Select::make('brand_ids')->label('الماركات')->multiple()->native(false)->visible($is('brands'))->required($is('brands'))
                    ->options(fn () => Brand::query()->orderBy('name')->pluck('name', 'id')),
                Select::make('item_ids')->label('الأصناف')->multiple()->searchable()->visible($is('items'))->required($is('items'))
                    ->getSearchResultsUsing(fn (string $s) => Item::query()->where(fn ($q) => $q->where('code', 'like', "%{$s}%")->orWhere('title', 'like', "%{$s}%"))
                        ->limit(30)->get()->mapWithKeys(fn ($i) => [$i->id => "{$i->code} — {$i->title}"]))
                    ->getOptionLabelsUsing(fn (array $values) => Item::query()->whereIn('id', $values)->get()->mapWithKeys(fn ($i) => [$i->id => "{$i->code} — {$i->title}"])),
            ]),
            Section::make('المدة والظهور')->columns(['default' => 1, 'md' => 2])->columnSpanFull()->schema([
                DateTimePicker::make('starts_at')->label('يبدأ')->native(false)->seconds(false)->helperText('فاضي = من دلوقتي')->withHelp('catalog.offer.dates'),
                DateTimePicker::make('ends_at')->label('يخلص')->native(false)->seconds(false)->after('starts_at')->helperText('فاضي = لحد ما تقفله'),
                Toggle::make('is_active')->label('مفعّل')->default(true)->inline(false),
                Toggle::make('show_on_page')->label('يظهر في صفحة /offers')->default(true)->inline(false)->withHelp('catalog.offer.show_on_page'),
                FileUpload::make('image')->label('صورة العرض (اختياري)')->image()->disk('public')->directory('offers')->visibility('public')
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(2048)->slim(1200, 1200)->columnSpanFull(),   // FIX-91
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('العرض')->searchable()->weight('bold')->wrap(),
                TextColumn::make('value')->label('الخصم')->badge()->color('danger')
                    ->formatStateUsing(fn ($state, Offer $r) => $r->label()),
                TextColumn::make('applies_to')->label('على')->formatStateUsing(fn ($state, Offer $r) => Offer::APPLIES[$state] ?? $state)
                    ->description(fn (Offer $r) => match ($r->applies_to) {
                        'categories' => count($r->category_ids ?? []) . ' قسم', 'brands' => count($r->brand_ids ?? []) . ' ماركة',
                        'items' => count($r->item_ids ?? []) . ' صنف', default => null,
                    }),
                TextColumn::make('ends_at')->label('الحالة')->badge()
                    ->state(fn (Offer $r) => match (true) {
                        ! $r->is_active => 'مقفول', $r->starts_at?->isFuture() => 'لسه ما بدأش', $r->ends_at?->isPast() => 'خلص', default => 'شغال',
                    })
                    ->color(fn ($state) => match ($state) { 'شغال' => 'success', 'لسه ما بدأش' => 'warning', default => 'gray' })
                    ->description(fn (Offer $r) => $r->ends_at ? 'لحد ' . $r->ends_at->format('Y-m-d H:i') : 'من غير نهاية'),
                ToggleColumn::make('is_active')->label('مفعّل'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), ReplicateAction::make()->label('نسخة')->excludeAttributes([])
                ->mutateRecordDataUsing(fn (array $d) => array_merge($d, ['title' => $d['title'] . ' (نسخة)', 'is_active' => false])), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOffers::route('/')];
    }
}
