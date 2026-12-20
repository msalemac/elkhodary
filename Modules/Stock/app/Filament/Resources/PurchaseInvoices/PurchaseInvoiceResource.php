<?php

namespace Modules\Stock\Filament\Resources\PurchaseInvoices;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Stock\Filament\Resources\PurchaseInvoices\Pages\CreatePurchaseInvoice;
use Modules\Stock\Filament\Resources\PurchaseInvoices\Pages\EditPurchaseInvoice;
use Modules\Stock\Filament\Resources\PurchaseInvoices\Pages\ListPurchaseInvoices;
use Modules\Stock\Models\PurchaseInvoice;
use Modules\Stock\Settings\FinanceSettings;
use Modules\Stock\Support\InvoiceMath;
use Modules\Stock\Support\VariantPicker;
use Modules\System\Support\Nav;

/** 🧾 فواتير الشراء (P-2 — 01 §18.2 · 02 §24) — سري */
class PurchaseInvoiceResource extends Resource
{
    /** F-1: فواتير الشراء كلها أسعار تكلفة وتجار ← صلاحية الشاشة + خانة التكلفة */
    public static function canViewAny(): bool
    {
        return parent::canViewAny() && \Modules\System\Support\Fields::can('cost');
    }

    protected static ?string $model = PurchaseInvoice::class;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationLabel(): string
    {
        return 'فواتير الشراء';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('receipt');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'فاتورة شراء';
    }

    public static function getPluralModelLabel(): string
    {
        return 'فواتير الشراء';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => PurchaseInvoice::where('status', 'draft')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'مسودات لسه ما اترحّلتش';
    }

    private static function finance(): ?FinanceSettings
    {
        return rescue(fn () => app(FinanceSettings::class), null, false);
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?PurchaseInvoice $record) => $record !== null && ! $record->isDraft();

        return $schema->columns(1)->components([
            Section::make('الفاتورة')->columns(['default' => 1, 'md' => 4])->disabled($locked)->schema([
                Select::make('supplier_id')->label('التاجر')->relationship('supplier', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()->preload()->required()->live()->columnSpan(['md' => 2])->withHelp('stock.inv.supplier'),
                TextInput::make('supplier_ref')->withHelp('stock.inv.ref')->label('رقم فاتورة التاجر')->maxLength(50),
                DatePicker::make('invoice_date')->withHelp('stock.inv.date')->label('التاريخ')->default(now())->required()->native(false)->displayFormat('Y-m-d'),
                ToggleButtons::make('discount_type')->label('الخصم على إجمالي الفاتورة')->options(['pct' => 'نسبة %', 'amount' => 'مبلغ'])
                    ->default('pct')->inline()->grouped()->live()->withHelp('stock.inv.discount'),
                TextInput::make('discount_value')->withHelp('stock.inv.discount_value')->label('قيمة الخصم')->numeric()->minValue(0)->default(0)->live(debounce: 500)
                    ->suffix(fn (Get $get) => $get('discount_type') === 'amount' ? 'ج' : '%')
                    ->maxValue(fn (Get $get) => $get('discount_type') === 'amount' ? null : 100),
                Toggle::make('vat_applied')->label(fn () => 'ضريبة القيمة المضافة (' . (self::finance()?->vat_rate ?? 14) . '%)')->inline(false)
                    ->default(true)->live()->visible(fn () => self::finance()?->vat_enabled ?? true)->withHelp('stock.vat'),
                FileUpload::make('image')->withHelp('stock.inv.image')->label('صورة الفاتورة')->disk('local')->directory('purchase-invoices')->visibility('private')
                    ->image()->maxSize(8192)->downloadable()->openable(),
                Textarea::make('notes')->withHelp('stock.notes')->label('ملاحظات')->rows(2)->columnSpanFull(),
            ]),

            Section::make('السطور')->disabled($locked)->schema([
                Repeater::make('lines')->withHelp('stock.inv.lines')->hiddenLabel()->relationship()->orderColumn('sort_order')
                    ->columns(['default' => 1, 'md' => 12])->defaultItems(1)->minItems(1)->addActionLabel('+ سطر')->reorderable()
                    ->schema([
                        Select::make('variant_id')->withHelp('stock.line.variant')->label('الصنف (كودنا أو كود التاجر أو الاسم)')->required()->searchable()->live()
                            ->getSearchResultsUsing(fn (string $search, Get $get) => VariantPicker::search($search, (int) $get('../../supplier_id') ?: null))
                            ->getOptionLabelUsing(fn ($value) => VariantPicker::label((int) $value))
                            ->suffixAction(Action::make('newItem')->icon('heroicon-o-plus')->tooltip('صنف جديد (بيفتح الإضافة السريعة — ارجع وابحث بكوده)')
                                ->url(fn () => \Modules\Catalog\Filament\Pages\QuickAddItem::getUrl(), true))
                            ->columnSpan(['md' => 5]),
                        Select::make('item_unit_id')->withHelp('stock.line.unit')->label('الوحدة')->placeholder('الأساسية')->native(false)->live()
                            ->options(fn (Get $get) => VariantPicker::units((int) $get('variant_id') ?: null))
                            ->columnSpan(['md' => 2]),
                        TextInput::make('qty')->withHelp('stock.line.qty')->label('العدد')->numeric()->minValue(0.001)->default(1)->required()->live(debounce: 500)->columnSpan(['md' => 1]),
                        TextInput::make('unit_price')->withHelp('stock.inv.price')->label('سعر الفردة')->numeric()->minValue(0)->required()->live(debounce: 500)->suffix('ج')->columnSpan(['md' => 2]),
                        Placeholder::make('line_total_view')->label('الإجمالي')->columnSpan(['md' => 2])
                            ->content(fn (Get $get) => InvoiceMath::money((float) $get('qty') * (float) $get('unit_price'))),
                    ]),
            ]),

            Section::make('الحساب')->schema([
                Placeholder::make('calc')->hiddenLabel()->content(fn (Get $get, ?PurchaseInvoice $record) => self::totalsHtml($get, $record)),
            ]),
        ]);
    }

    /** الحساب لايف (01 §18.2): الإجمالي ← الخصم ← بعد الخصم ← الضريبة ← المطلوب + تكلفة الفردة */
    public static function totalsHtml(Get $get, ?PurchaseInvoice $record): HtmlString
    {
        $s = self::finance();
        $lines = collect((array) $get('lines'))->map(fn ($l) => ['qty' => $l['qty'] ?? 0, 'unit_price' => $l['unit_price'] ?? 0,
            'factor' => VariantPicker::factor(isset($l['item_unit_id']) ? (int) $l['item_unit_id'] : null)])->values()->all();
        $vatOn = ($s?->vat_enabled ?? true) && $get('vat_applied');
        $r = InvoiceMath::compute(['discount_type' => $get('discount_type'), 'discount_value' => $get('discount_value'), 'vat_applied' => $vatOn,
            'vat_rate' => $record?->vat_rate ?: ($s?->vat_rate ?? 14), 'vat_in_cost' => $record ? $record->vat_in_cost : ($s?->vat_in_cost ?? false)], $lines);
        $m = fn ($v) => e(InvoiceMath::money($v));
        $row = fn ($l, $v, $b = false) => '<tr><td style="padding:.2rem .8rem">' . $l . '</td><td style="padding:.2rem .8rem;text-align:left;' . ($b ? 'font-weight:800;font-size:1.1rem' : '') . '" dir="ltr">' . $v . '</td></tr>';
        $costs = collect($r['lines'])->map(fn ($l, $i) => '#' . ($i + 1) . ': ' . number_format($l['net_unit_cost'], 2))->implode(' · ');

        return new HtmlString('<table style="min-width:20rem">'
            . $row('الإجمالي', $m($r['subtotal']))
            . $row('الخصم (' . rtrim(rtrim(number_format($r['discount_pct'], 3), '0'), '.') . '%)', '− ' . $m($r['discount_amount']))
            . $row('بعد الخصم', $m($r['after_discount']))
            . ($vatOn ? $row('الضريبة', '+ ' . $m($r['vat_amount'])) : '')
            . $row('المطلوب دفعه', $m($r['total']), true)
            . '</table>'
            . ($costs ? '<p style="font-size:.8rem;opacity:.75;margin-top:.5rem">تكلفة الفردة الصافية (بالوحدة الأساسية): ' . e($costs) . '</p>' : ''));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('supplier')->withCount('lines'))
            ->columns([
                TextColumn::make('number')->label('رقمنا')->searchable()->weight('bold'),
                TextColumn::make('supplier.name')->label('التاجر')->searchable(),
                TextColumn::make('supplier_ref')->label('فاتورة التاجر')->placeholder('—')->searchable()->toggleable(),
                TextColumn::make('invoice_date')->label('التاريخ')->date('Y-m-d')->sortable(),
                TextColumn::make('lines_count')->label('سطور')->badge()->color('gray'),
                TextColumn::make('discount_pct')->label('الخصم')->formatStateUsing(fn ($state) => rtrim(rtrim(number_format((float) $state, 2), '0'), '.') . '%')->toggleable(),
                TextColumn::make('total')->label('المطلوب')->formatStateUsing(fn ($state) => InvoiceMath::money($state))->sortable(),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn (string $state) => PurchaseInvoice::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => PurchaseInvoice::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(PurchaseInvoice::STATUSES),
                SelectFilter::make('supplier_id')->label('التاجر')->relationship('supplier', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                Action::make('post')->label('رحّل')->icon('heroicon-o-arrow-down-tray')->color('success')
                    ->visible(fn (PurchaseInvoice $r) => $r->isDraft() && static::canEdit($r))
                    ->requiresConfirmation()->modalHeading(fn (PurchaseInvoice $r) => 'ترحيل ' . $r->number)
                    ->modalDescription('الكميات هتتضاف للمخزون، وكل سطر هيعمل دفعة بتكلفته الصافية. بعد الترحيل الفاتورة ما بتتعدّلش (تقدر تلغي الترحيل لو ما اتصرفش منها حاجة).')
                    ->action(fn (PurchaseInvoice $r) => static::runLedger(fn () => \Modules\Stock\Support\StockLedger::postInvoice($r), 'اترحّلت ✓ — الكميات اتضافت للمخزون')),
                EditAction::make()->label(fn (PurchaseInvoice $r) => $r->isDraft() ? 'تعديل' : 'عرض'),
                \Filament\Actions\ActionGroup::make([
                    DeleteAction::make()->visible(fn (PurchaseInvoice $r) => $r->isDraft()),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    /** تشغيل عملية مخزون + إشعار نجاح/فشل واضح */
    public static function runLedger(\Closure $fn, string $ok): void
    {
        try {
            $fn();
            \Filament\Notifications\Notification::make()->success()->title($ok)->send();
        } catch (\Throwable $e) {
            report($e);
            \Filament\Notifications\Notification::make()->danger()->title('ما اتعملش')->body($e->getMessage())->persistent()->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseInvoices::route('/'),
            'create' => CreatePurchaseInvoice::route('/create'),
            'edit' => EditPurchaseInvoice::route('/{record}/edit'),
        ];
    }
}
