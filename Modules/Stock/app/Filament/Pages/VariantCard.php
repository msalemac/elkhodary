<?php

namespace Modules\Stock\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Modules\Catalog\Models\ItemVariant;
use Modules\Stock\Support\SalePrices;
use Modules\Stock\Support\VariantPicker;
use Modules\System\Support\Nav;

/**
 * 💳 بطاقة الصنف (P-4 — 01 §18.3 · 02 §25): لكل نسخة —
 * الرصيد · آخر/متوسط/أعلى/أقل تكلفة + تنبيه · حركات الشراء بتاريخها وتاجرها ورسم الاتجاه · أسعار البيع وسجلها · آخر الحركات
 * سري (صلاحية الصفحة) — من صفحة الصنف: زرار "💳 بطاقة الصنف".
 */
class VariantCard extends Page
{
    use HasPageShield {
        canAccess as shieldCanAccess;
    }

    /** F-1: الكارت كله تكلفة ← صلاحية الشاشة + خانة التكلفة */
    public static function canAccess(): bool
    {
        return static::shieldCanAccess() && \Modules\System\Support\Fields::can('cost');
    }

    protected string $view = 'stock::filament.variant-card';

    #[Url]
    public ?int $variant = null;

    public string $search = '';

    public static function getNavigationLabel(): string
    {
        return 'بطاقة الصنف';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('identification-card');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'بطاقة الصنف';
    }

    public function results(): array
    {
        return mb_strlen(trim($this->search)) >= 2 ? VariantPicker::search($this->search, null, 12) : [];
    }

    public function pick(int $id): void
    {
        $this->variant = $id;
        $this->search = '';
    }

    public function data(): ?array
    {
        $v = $this->variant ? ItemVariant::withTrashed()->with(['item.category', 'supplier', 'storageLocation'])->find($this->variant) : null;
        if (! $v) {
            return null;
        }
        $stats = DB::table('variant_cost_stats')->where('variant_id', $v->id)->first();
        $purchases = DB::table('stock_batches as b')
            ->leftJoin('purchase_invoice_lines as l', 'l.id', '=', 'b.purchase_invoice_line_id')
            ->leftJoin('purchase_invoices as i', 'i.id', '=', 'l.purchase_invoice_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'i.supplier_id')
            ->where('b.variant_id', $v->id)->orderByDesc('b.received_at')->orderByDesc('b.id')->limit(40)
            ->get(['b.id', 'b.source', 'b.received_at', 'b.qty_in', 'b.qty_left', 'b.unit_cost', 'i.id as invoice_id', 'i.number', 's.name as supplier', 'l.unit_price', 'l.unit_name']);

        return [
            'v' => $v, 'stats' => $stats, 'purchases' => $purchases,
            'prices' => DB::table('sale_prices as p')->leftJoin('users as u', 'u.id', '=', 'p.user_id')->where('p.variant_id', $v->id)
                ->orderByDesc('p.created_at')->limit(20)->get(['p.price', 'p.reason', 'p.created_at', 'u.name as user']),
            'moves' => \Modules\Stock\Models\StockMovement::query()->with('user')->where('variant_id', $v->id)->latest('id')->limit(25)->get(),
            'alert' => SalePrices::isAlert($v->id), 'ratio' => SalePrices::costRatio($v->id),
            'trend' => $purchases->where('source', 'purchase')->whereNotNull('unit_cost')->sortBy('received_at')->values()
                ->map(fn ($p) => ['d' => substr((string) $p->received_at, 0, 10), 'c' => (float) $p->unit_cost])->all(),
        ];
    }

    public function priceAction(): Action
    {
        return Action::make('price')->label('سعر بيع جديد')->icon('heroicon-o-tag')
            ->visible(fn () => (bool) $this->variant && \Modules\System\Support\Fields::can('price_edit'))   // F-1
            ->modalWidth('md')
            ->schema([
                TextInput::make('price')->withHelp('stock.price.new')->label('السعر')->numeric()->minValue(0)->required()->suffix('ج')
                    ->default(fn () => DB::table('item_variants')->where('id', $this->variant)->value('sale_price')),
                TextInput::make('reason')->withHelp('stock.price.reason')->label('السبب (اختياري)')->maxLength(200)->placeholder('زيادة سعر التاجر · عرض · تصفية'),
            ])
            ->action(function (array $data) {
                SalePrices::set((int) $this->variant, (float) $data['price'], $data['reason'] ?? null);
                Notification::make()->success()->title('السعر اتسجّل ✓')->send();
            });
    }
}
