<?php

namespace Modules\Stock\Support\Demo;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\ItemVariant;
use Modules\Catalog\Models\Supplier;
use Modules\Stock\Models\PurchaseInvoice;
use Modules\Stock\Models\PurchaseInvoiceLine;
use Modules\System\Support\Demo;

/**
 * 🧪 البيانات التجريبية للمشتريات والمخزون — كل خطوة ليها مجموعة:
 *   suppliers (P-1) · purchases (P-2: 8 فواتير مسودة) · posting (P-3: ترحيل 6) · prices (P-4) · sales (P-5)
 * php artisan demo:seed --only=<المجموعة> · المسح: demo:clear ثم stock:rebuild
 */
final class StockDemo
{
    public const SUPPLIERS = [
        ['تجريبي — الأهرام للإطارات', 'SUP-01', '01099001001', 'آجل 30 يوم'],
        ['تجريبي — النصر للجنوط المستوردة', 'SUP-02', '01099001002', 'كاش'],
        ['تجريبي — دلتا قطع غيار', 'SUP-03', '01099001003', 'نص مقدم ونص عند الاستلام'],
        ['تجريبي — مستورد بورسعيد', 'SUP-04', '01099001004', 'كاش'],
        ['تجريبي — القناة للكاوتش', 'SUP-05', '01099001005', 'آجل 15 يوم'],
        ['تجريبي — الشرق للإكسسوارات', 'SUP-06', '01099001006', 'آجل 45 يوم'],
    ];

    public static function suppliers(?\Illuminate\Console\Command $cmd = null): void
    {
        foreach (self::SUPPLIERS as [$name, $code, $phone, $terms]) {
            if (Supplier::where('code', $code)->exists()) {
                continue;
            }
            Demo::create(Supplier::class, ['name' => $name, 'code' => $code, 'phone' => $phone, 'payment_terms' => $terms, 'is_active' => true]);
        }
        $cmd?->line('   6 تجار');
    }

    /** P-2: 8 فواتير مسودة بخصومات وضريبة مختلفة — على نسخ موجودة (التجريبي أو الحقيقي) */
    public static function purchases(?\Illuminate\Console\Command $cmd = null): void
    {
        $suppliers = Supplier::query()->where('name', 'like', 'تجريبي —%')->pluck('id')->all() ?: Supplier::query()->limit(3)->pluck('id')->all();
        // الأصناف التجريبية بس (عشان demo:clear ما يسيبش أثر على أصناف حقيقية) — ولو مفيش: أي أصناف ظاهرة
        $demoItems = DB::table('demo_records')->where('kind', 'model')->where('record_type', \Modules\Catalog\Models\Item::class)->pluck('record_id');
        $variants = ItemVariant::query()->join('items', 'items.id', '=', 'item_variants.item_id')->whereNull('items.deleted_at')
            ->whereIn('items.status', ['available', 'reserved', 'sold'])
            ->when($demoItems->isNotEmpty(), fn ($q) => $q->whereIn('items.id', $demoItems))
            ->select('item_variants.*')->inRandomOrder()->limit(24)->get();
        if (! $suppliers || $variants->isEmpty()) {
            $cmd?->warn('   مفيش تجار أو أصناف — شغّل demo:seed --only=suppliers والبيانات التجريبية للكتالوج الأول');

            return;
        }
        $disc = [['pct', 7], ['pct', 5], ['amount', 300], ['pct', 0], ['pct', 10], ['amount', 150], ['pct', 3], ['pct', 8]];
        foreach (range(0, 7) as $n) {
            $inv = Demo::create(PurchaseInvoice::class, ['supplier_id' => $suppliers[$n % count($suppliers)], 'supplier_ref' => 'DEMO-' . (1001 + $n),
                'invoice_date' => now()->subDays(40 - $n * 4)->toDateString(), 'discount_type' => $disc[$n][0], 'discount_value' => $disc[$n][1],
                'vat_applied' => $n % 3 !== 2, 'notes' => 'فاتورة تجريبية']);
            foreach ($variants->slice(($n * 3) % max(1, $variants->count() - 2), 3)->values() as $k => $v) {
                $base = [650, 900, 1200, 1800, 2400][($n + $k) % 5];
                Demo::create(PurchaseInvoiceLine::class, ['purchase_invoice_id' => $inv->id, 'variant_id' => $v->id,
                    'qty' => [4, 8, 2, 5][($n + $k) % 4], 'unit_price' => $base + ($n % 2 ? 50 : 0)]);
            }
            $inv->refresh()->recalc();
        }
        $cmd?->line('   8 فواتير مسودة');
    }

    /** P-3: ترحيل 6 من الـ 8 (الاتنين الأخرانيين يفضلوا مسودة) — الدفعات والحركات بتتسجّل عشان demo:clear */
    public static function posting(?\Illuminate\Console\Command $cmd = null): void
    {
        $before = ['b' => (int) DB::table('stock_batches')->max('id'), 'm' => (int) DB::table('stock_movements')->max('id')];
        $n = 0;
        foreach (PurchaseInvoice::query()->where('notes', 'فاتورة تجريبية')->where('status', 'draft')->orderBy('invoice_date')->limit(6)->get() as $inv) {
            \Modules\Stock\Support\StockLedger::postInvoice($inv);
            $n++;
        }
        self::trackNew($before);
        $cmd?->line("   اترحّل {$n} فاتورة");
    }

    /** الدفعات والحركات اللي اتعملت في المجموعة ← demo_records (عشان تتمسح) */
    public static function trackNew(array $before): void
    {
        Demo::rows('stock_movements', DB::table('stock_movements')->where('id', '>', $before['m'] ?? 0)->pluck('id')->all());
        Demo::rows('stock_batches', DB::table('stock_batches')->where('id', '>', $before['b'] ?? 0)->pluck('id')->all());
    }

    /** P-4: سعر بيع لكل نسخة اترحّلت (التكلفة + 20–35%) + 3 تغييرات سعر + واحدة قريبة من التكلفة (عشان التنبيه) */
    public static function prices(?\Illuminate\Console\Command $cmd = null): void
    {
        $vids = DB::table('stock_batches')->where('source', 'purchase')->distinct()->pluck('variant_id');
        $before = (int) DB::table('sale_prices')->max('id');
        foreach ($vids->values() as $i => $vid) {
            $cost = (float) (DB::table('variant_cost_stats')->where('variant_id', $vid)->value('avg_cost') ?: 1000);
            \Modules\Stock\Support\SalePrices::set($vid, round($cost * (1.2 + ($i % 4) * 0.05), -1), 'السعر الأول (تجريبي)');
            if ($i < 3) {
                \Modules\Stock\Support\SalePrices::set($vid, round($cost * 1.4, -1), 'زيادة سعر التاجر (تجريبي)');
            }
            if ($i === 3) {
                \Modules\Stock\Support\SalePrices::set($vid, round($cost * 1.05, -1), 'عرض (تجريبي) — قريب من التكلفة');
            }
        }
        Demo::rows('sale_prices', DB::table('sale_prices')->where('id', '>', $before)->pluck('id')->all());
        $cmd?->line('   أسعار لـ ' . $vids->count() . ' نسخة (مسح التجريبي بيمسح السجل — والسعر الحالي بيفضل لحد ما تغيّره)');
    }

    /** P-5: 25 بيعة على 30 يوم من الأصناف المرحّلة + 3 مرتجعات + 4 حجوزات (واحد خلصت مدته) */
    public static function sales(?\Illuminate\Console\Command $cmd = null): void
    {
        $before = ['s' => (int) DB::table('sales')->max('id'), 'r' => (int) DB::table('reservations')->max('id'),
            'rt' => (int) DB::table('sale_returns')->max('id'), 'm' => (int) DB::table('stock_movements')->max('id')];
        $customers = DB::table('demo_records')->where('kind', 'model')->where('record_type', \Modules\Catalog\Models\Customer::class)->pluck('record_id')->all();
        $payments = ['cash', 'cash', 'cash', 'instapay', 'card', 'wallet', 'deferred'];
        $made = 0;
        for ($n = 0; $n < 25; $n++) {
            $v = DB::table('item_variants')->whereRaw('stock_qty - reserved_qty >= 1')
                ->whereIn('id', DB::table('stock_batches')->where('source', 'purchase')->select('variant_id'))->inRandomOrder()->first();
            if (! $v) {
                break;
            }
            $qty = min(4, max(1, (int) floor(((float) $v->stock_qty - (float) $v->reserved_qty) / 2)));
            $price = (float) ($v->sale_price ?: (DB::table('variant_cost_stats')->where('variant_id', $v->id)->value('avg_cost') ?? 1000) * 1.25);
            try {
                $sale = \Modules\Stock\Support\SalesService::sell(['customer_id' => $customers ? $customers[$n % count($customers)] : null,
                    'sale_date' => now()->subDays(29 - $n)->setTime(11 + $n % 9, ($n * 7) % 60), 'payment_method' => $payments[$n % count($payments)],
                    'discount_amount' => $n % 5 === 0 ? 50 : 0, 'notes' => 'بيعة تجريبية'], [['variant_id' => $v->id, 'qty' => $qty, 'unit_price' => round($price, 2)]]);
                $made++;
                if (in_array($n, [3, 11, 19], true)) {
                    $line = $sale->lines()->first();
                    \Modules\Stock\Support\SalesService::returnSale($sale, [$line->id => 1], ['مقاس غلط', 'عيب في التصنيع', 'العميل غيّر رأيه'][array_search($n, [3, 11, 19], true)] . ' (تجريبي)');
                }
            } catch (\RuntimeException $e) {
                continue;
            }
        }
        foreach (range(0, 3) as $k) {
            $v = DB::table('item_variants')->whereRaw('stock_qty - reserved_qty >= 1')
                ->whereIn('id', DB::table('stock_batches')->where('source', 'purchase')->select('variant_id'))->inRandomOrder()->first();
            if (! $v) {
                break;
            }
            $r = \Modules\Stock\Support\SalesService::reserve($v->id, 1, ['customer_id' => $customers[$k] ?? null, 'note' => 'حجز تجريبي']);
            if ($k === 3) {
                $r->update(['expires_at' => now()->subHour()]);
                \Modules\Stock\Support\SalesService::expire();
            }
        }
        Demo::rows('sales', DB::table('sales')->where('id', '>', $before['s'])->pluck('id')->all());
        Demo::rows('reservations', DB::table('reservations')->where('id', '>', $before['r'])->pluck('id')->all());
        Demo::rows('sale_returns', DB::table('sale_returns')->where('id', '>', $before['rt'])->pluck('id')->all());
        Demo::rows('stock_movements', DB::table('stock_movements')->where('id', '>', $before['m'])->pluck('id')->all());
        $cmd?->line("   {$made} بيعة · 3 مرتجعات · 4 حجوزات");
    }
}
