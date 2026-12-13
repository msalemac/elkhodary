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
 *   suppliers (P-1) · purchases (P-2: 8 فواتير مسودة) · posting (P-3: ترحيل 6)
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
}
