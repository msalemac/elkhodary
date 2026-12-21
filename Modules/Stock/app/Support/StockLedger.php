<?php

namespace Modules\Stock\Support;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemVariant;
use Modules\Stock\Models\PurchaseInvoice;
use Modules\Stock\Models\StockBatch;
use Modules\Stock\Models\StockMovement;
use Modules\Stock\Settings\FinanceSettings;
use RuntimeException;

/**
 * 📒 دفتر المخزون (P-3 — 01 §18.4 و§18.6) — المكان الوحيد اللي بيغيّر الكميات:
 *   postInvoice / unpostInvoice   ← فاتورة الشراء ← دفعات + حركات "وارد"
 *   consume / restore             ← البيع (FIFO من الأقدم) والمرتجع (لنفس الدفعة) — P-5
 *   adjust                        ← الجرد والتسوية — P-6
 *   refresh                       ← الكاشات: stock_qty · reserved_qty · variant_cost_stats · حالة الطقم
 * كل حاجة جوه transaction، والكميات بالوحدة الأساسية.
 */
final class StockLedger
{
    private static function settings(): ?FinanceSettings
    {
        return rescue(fn () => app(FinanceSettings::class), null, false);
    }

    // ───────────────────────────── فواتير الشراء

    public static function postInvoice(PurchaseInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = PurchaseInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if (! $invoice->isDraft()) {
                throw new RuntimeException('الفاتورة مش مسودة');
            }
            $invoice->recalc();
            $lines = $invoice->lines()->with('variant')->get();
            if ($lines->isEmpty()) {
                throw new RuntimeException('الفاتورة مفيهاش سطور');
            }
            $at = $invoice->invoice_date->copy()->setTimeFrom(now());
            foreach ($lines as $l) {
                if (! $l->variant || $l->variant->trashed()) {
                    throw new RuntimeException("السطر {$l->sort_order}: النسخة اتمسحت");
                }
                if ((float) $l->base_qty <= 0) {
                    continue;
                }
                $b = StockBatch::create(['variant_id' => $l->variant_id, 'purchase_invoice_line_id' => $l->id, 'source' => 'purchase',
                    'qty_in' => $l->base_qty, 'qty_left' => $l->base_qty, 'unit_cost' => $l->net_unit_cost, 'received_at' => $at,
                    'storage_location_id' => $l->variant->storage_location_id]);
                self::move($l->variant_id, 'in', (float) $l->base_qty, $b->id, (float) $l->net_unit_cost, 'purchase', $invoice->id,
                    'فاتورة ' . $invoice->number, $l->variant->storage_location_id);
            }
            $invoice->forceFill(['status' => 'posted', 'posted_at' => now(), 'posted_by' => auth()->id()])->saveQuietly();
            self::refresh(...$lines->pluck('variant_id')->unique()->all());
        });
    }

    /** إلغاء الترحيل — بس لو ما اتصرفش ولا حاجة من دفعاتها */
    public static function unpostInvoice(PurchaseInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = PurchaseInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status !== 'posted') {
                throw new RuntimeException('الفاتورة مش مُرحّلة');
            }
            $lineIds = $invoice->lines()->pluck('id');
            $batches = StockBatch::query()->whereIn('purchase_invoice_line_id', $lineIds)->lockForUpdate()->get();
            if ($batches->contains(fn ($b) => bccomp((string) $b->qty_left, (string) $b->qty_in, 3) !== 0)) {
                throw new RuntimeException('فيه كميات اتصرفت من الفاتورة دي (بيع أو تسوية) — ما ينفعش تلغي الترحيل. اعمل مرتجع شراء/تسوية بدلها.');
            }
            StockMovement::query()->where('ref_type', 'purchase')->where('ref_id', $invoice->id)->delete();
            StockBatch::query()->whereIn('id', $batches->pluck('id'))->delete();
            $invoice->forceFill(['status' => 'draft', 'posted_at' => null, 'posted_by' => null])->saveQuietly();
            self::refresh(...$batches->pluck('variant_id')->unique()->all());
        });
    }

    // ───────────────────────────── الصرف والمرتجع (P-5) والتسوية (P-6)

    /**
     * صرف FIFO من الأقدم ← [['batch_id' => ?, 'qty' => , 'unit_cost' => ?], …]
     * لو الرصيد مش كفاية: يقف (أو بالسالب لو مسموح — بتكلفة آخر سعر ومن غير دفعة)
     */
    public static function consume(int $variantId, float $qty, string $refType, ?int $refId, string $note, bool $refresh = true): array
    {
        self::trainingGuard($variantId);
        $alloc = [];
        $left = round($qty, 3);
        $batches = StockBatch::query()->where('variant_id', $variantId)->where('qty_left', '>', 0)
            ->orderBy('received_at')->orderBy('id')->lockForUpdate()->get();
        foreach ($batches as $b) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, (float) $b->qty_left);
            $b->qty_left = round((float) $b->qty_left - $take, 3);
            $b->save();
            $alloc[] = ['batch_id' => $b->id, 'qty' => $take, 'unit_cost' => $b->unit_cost !== null ? (float) $b->unit_cost : null];
            self::move($variantId, 'out', -$take, $b->id, $b->unit_cost !== null ? (float) $b->unit_cost : null, $refType, $refId, $note, $b->storage_location_id);
            $left = round($left - $take, 3);
        }
        if ($left > 0) {
            if (! (self::settings()?->allow_negative ?? false)) {
                $v = ItemVariant::withTrashed()->find($variantId);
                throw new RuntimeException('الرصيد مش كفاية: ' . ($v?->sku ?? "#{$variantId}") . ' — ناقص ' . self::qty($left)
                    . ' (دخّل فاتورة الشراء أو اعمل جرد، أو افتح "البيع بالسالب" من المالية)');
            }
            $last = (float) (DB::table('variant_cost_stats')->where('variant_id', $variantId)->value('last_cost') ?? 0);
            $alloc[] = ['batch_id' => null, 'qty' => $left, 'unit_cost' => $last ?: null];
            self::move($variantId, 'out', -$left, null, $last ?: null, $refType, $refId, $note . ' (بالسالب)');
        }
        if ($refresh) {
            self::refresh($variantId);
        }

        return $alloc;
    }

    /** مرتجع: الكميات بترجع لنفس الدفعات اللي اتصرفت منها */
    public static function restore(int $variantId, array $alloc, string $refType, ?int $refId, string $note): void
    {
        foreach ($alloc as $a) {
            if ($a['qty'] <= 0) {
                continue;
            }
            $b = $a['batch_id'] ? StockBatch::query()->lockForUpdate()->find($a['batch_id']) : null;
            if ($b) {
                $b->qty_left = round((float) $b->qty_left + $a['qty'], 3);
                $b->save();
            }
            self::move($variantId, 'return', $a['qty'], $b?->id, $a['unit_cost'], $refType, $refId, $note, $b?->storage_location_id);
        }
        self::refresh($variantId);
    }

    /** الجرد: الرصيد الفعلي ← الفرق حركة تسوية (الزيادة دفعة بالمتوسط · النقص صرف FIFO) */
    public static function adjust(int $variantId, float $actual, string $note): float
    {
        self::trainingGuard($variantId);
        return DB::transaction(function () use ($variantId, $actual, $note) {
            self::refresh($variantId);
            $current = (float) ItemVariant::withTrashed()->whereKey($variantId)->lockForUpdate()->value('stock_qty');
            $diff = round($actual - $current, 3);
            if ($diff > 0) {
                $avg = DB::table('variant_cost_stats')->where('variant_id', $variantId)->value('avg_cost');
                $loc = ItemVariant::withTrashed()->find($variantId)?->storage_location_id;
                $b = StockBatch::create(['variant_id' => $variantId, 'source' => 'adjust', 'qty_in' => $diff, 'qty_left' => $diff,
                    'unit_cost' => $avg, 'received_at' => now(), 'storage_location_id' => $loc]);
                self::move($variantId, 'adjust', $diff, $b->id, $avg !== null ? (float) $avg : null, 'count', null, $note, $loc);
                self::refresh($variantId);
            } elseif ($diff < 0) {
                $before = StockMovement::query()->max('id') ?? 0;
                self::consume($variantId, -$diff, 'count', null, $note, false);
                StockMovement::query()->where('id', '>', $before)->where('variant_id', $variantId)->update(['type' => 'adjust']);
                self::refresh($variantId);
            }

            return $diff;
        });
    }

    // ───────────────────────────── الكاشات

    public static function move(int $variantId, string $type, float $qty, ?int $batchId, ?float $unitCost, ?string $refType, ?int $refId, ?string $note, ?int $locationId = null): StockMovement
    {
        self::trainingGuard($variantId);   // TR-1: كل حركة مخزون بتعدّي من هنا
        return StockMovement::create(['variant_id' => $variantId, 'type' => $type, 'qty' => round($qty, 3), 'batch_id' => $batchId,
            'unit_cost' => $unitCost, 'storage_location_id' => $locationId, 'ref_type' => $refType, 'ref_id' => $refId,
            'note' => $note ? mb_substr($note, 0, 300) : null, 'user_id' => auth()->id(), 'created_at' => now()]);
    }

    /** TR-1: في التدريب المخزون الحقيقي ما يتلمسش — الشراء والبيع والحجز والجرد على أصناف التدريب بس */
    public static function trainingGuard(int $variantId): void
    {
        if (\Modules\System\Support\Training::active() && ! DB::table('item_variants')->where('id', $variantId)->value('is_training')) {
            throw new \Modules\System\Support\TrainingBlocked('في وضع التدريب 🎓: الشراء والبيع والحجز والجرد على أصناف التدريب بس (اللي ضفتها وانت في التدريب) — المخزون الحقيقي ما بيتلمسش.');
        }
    }

    /** الرصيد والمحجوز والتكلفة وحالة الطقم — من الدفتر */
    public static function refresh(int ...$variantIds): void
    {
        $itemIds = [];
        foreach (array_unique($variantIds) as $id) {
            $onHand = (float) DB::table('stock_movements')->where('variant_id', $id)->whereIn('type', StockMovement::ON_HAND)->sum('qty');
            $reserved = max(0, (float) DB::table('stock_movements')->where('variant_id', $id)->whereIn('type', ['reserve', 'unreserve'])->sum('qty'));
            DB::table('item_variants')->where('id', $id)->update(['stock_qty' => round($onHand, 3), 'reserved_qty' => round($reserved, 3)]);
            self::costStats($id);
            SalePrices::checkAlert($id);   // P-4: تنبيه لو التكلفة قرّبت من سعر البيع
            $itemIds[] = DB::table('item_variants')->where('id', $id)->value('item_id');
        }
        foreach (array_unique(array_filter($itemIds)) as $itemId) {
            self::syncItemStatus((int) $itemId);
        }
    }

    public static function costStats(int $variantId): void
    {
        $p = DB::table('stock_batches')->where('variant_id', $variantId)->where('source', 'purchase')->whereNotNull('unit_cost');
        $count = (clone $p)->count();
        $known = DB::table('stock_batches')->where('variant_id', $variantId)->whereNotNull('unit_cost');
        $leftQty = (float) (clone $known)->sum('qty_left');
        $avg = $leftQty > 0
            ? (float) (clone $known)->selectRaw('SUM(qty_left * unit_cost) as v')->value('v') / $leftQty
            : (($inQty = (float) (clone $p)->sum('qty_in')) > 0 ? (float) (clone $p)->selectRaw('SUM(qty_in * unit_cost) as v')->value('v') / $inQty : null);
        DB::table('variant_cost_stats')->updateOrInsert(['variant_id' => $variantId], [
            'last_cost' => (clone $p)->orderByDesc('received_at')->orderByDesc('id')->value('unit_cost'),
            'avg_cost' => $avg !== null ? round($avg, 4) : null,
            'min_cost' => (clone $p)->min('unit_cost'), 'max_cost' => (clone $p)->max('unit_cost'),
            'batches' => $count, 'qty_purchased' => (float) (clone $p)->sum('qty_in'), 'updated_at' => now(),
        ]);
    }

    /** الطقم بيتقلب متاح / محجوز / اتباع لوحده — بس لو بيتتبع بالدفتر وحالته واحدة من التلاتة دول */
    public static function syncItemStatus(int $itemId): void
    {
        $item = Item::query()->find($itemId);
        if (! $item || ! in_array($item->status, ['available', 'reserved', 'sold'], true)) {
            return;
        }
        $vids = DB::table('item_variants')->where('item_id', $itemId)->whereNull('deleted_at')->pluck('id');
        if (! DB::table('stock_movements')->whereIn('variant_id', $vids)->exists()) {
            return;
        }
        $row = DB::table('item_variants')->whereIn('id', $vids)->selectRaw('SUM(stock_qty) as s, SUM(reserved_qty) as r')->first();
        $avail = (float) $row->s - (float) $row->r;
        $status = $avail > 0 ? 'available' : ((float) $row->r > 0 && (float) $row->s > 0 ? 'reserved' : 'sold');
        if ($status !== $item->status) {
            $item->forceFill(['status' => $status])->save();
        }
    }

    // ───────────────────────────── الرصيد الافتتاحي وإعادة البناء

    /** النسخ اللي عندها رصيد من قبل الموديول ومن غير ولا حركة ← رصيد افتتاحي (التكلفة مش معروفة) */
    public static function opening(bool $dry = false): int
    {
        $rows = DB::table('item_variants')->whereNull('deleted_at')->where('stock_qty', '!=', 0)
            ->whereNotExists(fn ($q) => $q->from('stock_movements')->whereColumn('stock_movements.variant_id', 'item_variants.id'))
            ->get(['id', 'stock_qty', 'storage_location_id']);
        if (! $dry) {
            foreach ($rows as $r) {
                DB::transaction(function () use ($r) {
                    $qty = (float) $r->stock_qty;
                    $b = $qty > 0 ? StockBatch::create(['variant_id' => $r->id, 'source' => 'opening', 'qty_in' => $qty, 'qty_left' => $qty,
                        'unit_cost' => null, 'received_at' => now(), 'storage_location_id' => $r->storage_location_id]) : null;
                    self::move($r->id, 'adjust', $qty, $b?->id, null, 'opening', null, 'رصيد افتتاحي (قبل موديول المخزون — التكلفة مش معروفة)', $r->storage_location_id);
                });
            }
        }

        return $rows->count();
    }

    /** مقارنة الكاشات بالدفتر ← [variant_id => [cached, ledger]] · وبيصلّح لو مش dry */
    public static function rebuild(bool $dry = true): array
    {
        $diffs = [];
        // النسخ اللي ليها حركات — أو كان ليها (إحصائيات تكلفة) واتمسحت حركاتها (مثلًا demo:clear) ← رصيدها يرجع للدفتر
        foreach (DB::table('item_variants')->where(fn ($w) => $w->whereExists(fn ($q) => $q->from('stock_movements')->whereColumn('stock_movements.variant_id', 'item_variants.id'))
            ->orWhereExists(fn ($q) => $q->from('variant_cost_stats')->whereColumn('variant_cost_stats.variant_id', 'item_variants.id')))
            ->get(['id', 'stock_qty', 'reserved_qty']) as $v) {
            $ledger = round((float) DB::table('stock_movements')->where('variant_id', $v->id)->whereIn('type', StockMovement::ON_HAND)->sum('qty'), 3);
            $batches = round((float) DB::table('stock_batches')->where('variant_id', $v->id)->sum('qty_left'), 3);
            if (abs($ledger - (float) $v->stock_qty) > 0.0005 || ($ledger >= 0 && abs($ledger - $batches) > 0.0005)) {
                $diffs[$v->id] = ['cached' => (float) $v->stock_qty, 'ledger' => $ledger, 'batches' => $batches];
            }
            if (! $dry) {
                self::refresh($v->id);
            }
        }

        return $diffs;
    }

    public static function qty(float|string|null $q): string
    {
        return rtrim(rtrim(number_format((float) $q, 3, '.', ''), '0'), '.');
    }
}
