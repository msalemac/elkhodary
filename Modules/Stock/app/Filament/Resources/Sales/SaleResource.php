<?php

namespace Modules\Stock\Filament\Resources\Sales;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Customer;
use Modules\Stock\Filament\Resources\Sales\Pages\CreateSale;
use Modules\Stock\Filament\Resources\Sales\Pages\ListSales;
use Modules\Stock\Filament\Resources\Sales\Pages\ViewSale;
use Modules\Stock\Models\Sale;
use Modules\Stock\Support\InvoiceMath;
use Modules\Stock\Support\VariantPicker;
use Modules\System\Support\Nav;

/** 🛒 المبيعات (P-5 — 01 §18.4 · 02 §25) — البيعة ما بتتعدّلش (التصحيح = مرتجع) */
class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationLabel(): string
    {
        return 'المبيعات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('shopping-cart');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return 'بيعة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المبيعات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('البيعة')->columns(['default' => 1, 'md' => 4])->schema([
                Select::make('customer_id')->withHelp('stock.sale.customer')->label('العميل (اختياري)')->searchable()->columnSpan(['md' => 2])
                    ->getSearchResultsUsing(fn (string $search) => Customer::query()->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(20)->get()->mapWithKeys(fn ($c) => [$c->id => $c->name . ' — ' . $c->phone])->all())
                    ->getOptionLabelUsing(fn ($value) => ($c = Customer::find($value)) ? $c->name . ' — ' . $c->phone : null)
                    ->createOptionForm([
                        TextInput::make('name')->label('الاسم')->required()->maxLength(100),
                        TextInput::make('phone')->label('الموبايل')->tel()->required()->maxLength(20),
                    ])
                    ->createOptionUsing(fn (array $data) => Customer::touchFromContact($data['name'], $data['phone'])->id),
                DateTimePicker::make('sale_date')->withHelp('stock.sale.date')->label('التاريخ')->default(now())->required()->native(false)->seconds(false),
                Select::make('payment_method')->withHelp('stock.sale.payment')->label('الدفع')->options(Sale::PAYMENTS)->default('cash')->required()->native(false),
                Hidden::make('inquiry_id'),
                Hidden::make('reservation_id'),
            ]),
            Section::make('السطور')->schema([
                Repeater::make('lines')->withHelp('stock.sale.lines')->hiddenLabel()->columns(['default' => 1, 'md' => 12])->defaultItems(1)->minItems(1)->addActionLabel('+ سطر')
                    ->schema([
                        Select::make('variant_id')->withHelp('stock.line.variant')->label('الصنف')->required()->searchable()->live()
                            ->getSearchResultsUsing(fn (string $search) => VariantPicker::search($search))
                            ->getOptionLabelUsing(fn ($value) => VariantPicker::label((int) $value))
                            ->afterStateUpdated(fn ($state, Set $set) => $set('unit_price', $state ? DB::table('item_variants')->where('id', $state)->value('sale_price') : null))
                            ->columnSpan(['md' => 5]),
                        Select::make('item_unit_id')->withHelp('stock.line.unit')->label('الوحدة')->placeholder('الأساسية')->native(false)->live()
                            ->options(fn (Get $get) => VariantPicker::units((int) $get('variant_id') ?: null, 'sellable'))
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                $base = (float) DB::table('item_variants')->where('id', $get('variant_id'))->value('sale_price');
                                $unitPrice = $state ? DB::table('item_units')->where('id', $state)->value('sale_price') : null;
                                $set('unit_price', $unitPrice ?: ($base ? round($base * VariantPicker::factor($state ? (int) $state : null), 2) : null));
                            })
                            ->columnSpan(['md' => 2]),
                        TextInput::make('qty')->withHelp('stock.line.qty')->label('العدد')->numeric()->minValue(0.001)->default(1)->required()->live(debounce: 500)->columnSpan(['md' => 1]),
                        TextInput::make('unit_price')->withHelp('stock.sale.price')->label('سعر البيع')->numeric()->minValue(0)->required()->live(debounce: 500)->suffix('ج')->columnSpan(['md' => 2])
                            ->readOnly(fn () => ! \Modules\System\Support\Fields::can('price_edit'))->helperText(fn () => \Modules\System\Support\Fields::can('price_edit') ? null : 'سعر الصنف (التعديل بصلاحية)'),   // F-1
                        Placeholder::make('lt')->label('الإجمالي')->columnSpan(['md' => 2])
                            ->content(fn (Get $get) => InvoiceMath::money((float) $get('qty') * (float) $get('unit_price'))),
                    ]),
            ]),
            Section::make('الحساب')->columns(['default' => 1, 'md' => 3])->schema([
                TextInput::make('discount_amount')->withHelp('stock.sale.discount')->label('خصم على البيعة')->numeric()->minValue(0)->default(0)->suffix('ج')->live(debounce: 500),
                Placeholder::make('sum')->label('المطلوب')->content(function (Get $get) {
                    $sub = collect((array) $get('lines'))->sum(fn ($l) => (float) ($l['qty'] ?? 0) * (float) ($l['unit_price'] ?? 0));

                    return InvoiceMath::money(max(0, $sub - (float) $get('discount_amount')));
                }),
                // F-84: أقل إجمالي مسموح (أقصى خصم للصنف/القسم/العام) — الموظف ممنوع تحته، واللي معاه الصلاحية يأكّد
                Placeholder::make('floor')->label('أقل إجمالي مسموح')->hintAction(fn () => \Modules\System\Support\Help::fieldAction('stock.sale.floor'))
                    ->content(function (Get $get) {
                        $c = \Modules\Catalog\Support\PriceFloor::check((array) $get('lines'), (float) $get('discount_amount'));
                        if (! $c) {
                            return '✓ في الحدود';
                        }

                        return '⚠ ' . InvoiceMath::money($c['floor']) . ' — المطلوب دلوقتي ' . InvoiceMath::money(max(0, $c['actual'])) . ' (أقل من المسموح)';
                    }),
                \Filament\Forms\Components\Checkbox::make('confirm_below_min')->label('موافق على البيع بأقل من الحد المسموح')
                    ->visible(fn (Get $get) => \Modules\System\Support\Fields::can('below_min')
                        && \Modules\Catalog\Support\PriceFloor::check((array) $get('lines'), (float) $get('discount_amount')) !== null)
                    ->dehydrated()->columnSpanFull(),
                Textarea::make('notes')->withHelp('stock.notes')->label('ملاحظات')->rows(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['customer', 'user'])->withCount('lines'))
            ->columns([
                TextColumn::make('number')->label('رقم')->searchable()->weight('bold'),
                TextColumn::make('sale_date')->label('التاريخ')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('customer.name')->label('العميل')->placeholder('—')->searchable(),
                TextColumn::make('lines_count')->label('سطور')->badge()->color('gray'),
                TextColumn::make('total')->label('الإجمالي')->formatStateUsing(fn ($state) => InvoiceMath::money($state))->sortable(),
                TextColumn::make('returned_amount')->label('مرتجع')->formatStateUsing(fn ($state) => (float) $state ? InvoiceMath::money($state) : '—')->toggleable(),
                TextColumn::make('payment_method')->label('الدفع')->formatStateUsing(fn ($state) => Sale::PAYMENTS[$state] ?? $state)->toggleable(),
                TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => Sale::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Sale::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('user.name')->label('الموظف')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(Sale::STATUSES),
                SelectFilter::make('payment_method')->label('الدفع')->options(Sale::PAYMENTS),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSales::route('/'),
            'create' => CreateSale::route('/create'),
            'view' => ViewSale::route('/{record}'),
        ];
    }
}
