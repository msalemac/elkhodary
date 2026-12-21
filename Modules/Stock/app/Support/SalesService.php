<?php

namespace Modules\Stock\Support;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\ItemVariant;
use Modules\Stock\Models\Reservation;
use Modules\Stock\Models\Sale;
use Modules\Stock\Models\SaleLine;
use Modules\Stock\Models\SaleLineBatch;
use Modules\Stock\Models\SaleReturn;
use Modules\Stock\Models\SaleReturnLine;
use Modules\Stock\Models\StockBatch;
use Modules\Stock\Settings\FinanceSettings;
use RuntimeException;

/**
 * 🛒 الحجز والبيع والمرتجع (P-5 — 01 §18.4 و§18.6)
 *  sell()      ← البيعة: السعر لحظتها + التكلفة بالتلات طرق (المتوسط · FIFO · آخر سعر) + الصرف FIFO من الدفعات
 *  returnSale()← المرتجع: الكميات بترجع لنفس الدفعات اللي اتصرفت منها
 *  reserve() / release() / expire() ← الحجز (24 ساعة من المالية)
 */
final class SalesService
{
    /**
     * @param  array{customer_id?:?int, inquiry_id?:?int, reservation_id?:?int, sale_date?:mixed, payment_method?:string, discount_amount?:float|string|null, notes?:?string}  $head
     * @param  list<array{variant_id:int, item_unit_id?:?int, qty:float|string, unit_price:float|string}>  $lines
     */
    public static function sell(array $head, array $lines): Sale
    {
        $lines = array_values(array_filter($lines, fn ($l) => ! empty($l['variant_id']) && (float) ($l['qty'] ?? 0) > 0));
        if (! $lines) {
            throw new RuntimeException('البيعة مفيهاش سطور');
        }

        foreach ($lines as $l) {
            StockLedger::trainingGuard((int) $l['variant_id']);
        }

        return DB::transaction(function () use ($head, $lines) {
            // الحجز (لو البيعة جاية منه) بيتفك الأول عشان الكمية ترجع "متاحة" للصرف
            $res = ! empty($head['reservation_id']) ? Reservation::query()->lockForUpdate()->find($head['reservation_id']) : null;
            if ($res && $res->isActive()) {
                self::release($res, 'sold', false);
            }

            $subtotal = 0.0;
            foreach ($lines as $l) {
                $subtotal += round((float) $l['qty'] * (float) $l['unit_price'], 2);
            }
            $discount = min($subtotal, max(0, (float) ($head['discount_amount'] ?? 0)));
            $sale = Sale::create([
                'number' => Sale::nextNumber(), 'customer_id' => $head['customer_id'] ?? $res?->customer_id, 'inquiry_id' => $head['inquiry_id'] ?? $res?->inquiry_id,
                'reservation_id' => $res?->id, 'sale_date' => $head['sale_date'] ?? now(), 'payment_method' => $head['payment_method'] ?? 'cash',
                'subtotal' => round($subtotal, 2), 'discount_amount' => round($discount, 2), 'total' => round($subtotal - $discount, 2),
                'notes' => $head['notes'] ?? null, 'status' => 'done', 'user_id' => auth()->id(),
            ]);

            $touched = [];
            foreach ($lines as $i => $l) {
                $vid = (int) $l['variant_id'];
                ItemVariant::query()->whereKey($vid)->lockForUpdate()->first() ?? throw new RuntimeException('نسخة مش موجودة');
                $factor = VariantPicker::factor(isset($l['item_unit_id']) ? (int) $l['item_unit_id'] : null);
                $base = round((float) $l['qty'] * $factor, 3);
                $stats = DB::table('variant_cost_stats')->where('variant_id', $vid)->first();
                $avg = $stats?->avg_cost !== null ? (float) $stats->avg_cost : null;
                $last = $stats?->last_cost !== null ? (float) $stats->last_cost : null;

                $line = SaleLine::create(['sale_id' => $sale->id, 'variant_id' => $vid, 'item_unit_id' => $l['item_unit_id'] ?? null,
                    'unit_name' => isset($l['item_unit_id']) && $l['item_unit_id'] ? (string) DB::table('item_units')->where('id', $l['item_unit_id'])->value('name') : 'قطعة',
                    'factor' => $factor, 'qty' => (float) $l['qty'], 'base_qty' => $base, 'unit_price' => round((float) $l['unit_price'], 2),
                    'line_total' => round((float) $l['qty'] * (float) $l['unit_price'], 2), 'cost_avg' => $avg, 'cost_last' => $last, 'sort_order' => $i]);

                $alloc = StockLedger::consume($vid, $base, 'sale', $sale->id, 'بيعة ' . $sale->number, false);
                $sum = 0.0;
                $known = 0.0;
                foreach ($alloc as $a) {
                    SaleLineBatch::create(['sale_line_id' => $line->id, 'batch_id' => $a['batch_id'], 'qty' => $a['qty'], 'unit_cost' => $a['unit_cost']]);
                    $c = $a['unit_cost'] ?? $last ?? $avg;
                    if ($c !== null) {
                        $sum += $a['qty'] * $c;
                        $known += $a['qty'];
                    }
                }
                $line->forceFill(['cost_fifo' => $known > 0 ? round($sum / $known, 4) : null, 'cost_avg' => $avg ?? ($known > 0 ? round($sum / $known, 4) : null),
                    'cost_last' => $last ?? ($known > 0 ? round($sum / $known, 4) : null)])->save();
                $touched[] = $vid;
            }
            StockLedger::refresh(...$touched);

            if ($sale->inquiry_id) {
                rescue(fn () => \Modules\Catalog\Models\Inquiry::find($sale->inquiry_id)?->moveTo('won'), report: false);
            }

            return $sale;
        });
    }

    /**
     * مرتجع: [sale_line_id => الكمية بالوحدة الأساسية] ← الكميات بترجع لنفس الدفعات (آخر اللي اتصرف يرجع الأول)
     */
    public static function returnSale(Sale $sale, array $qtys, ?string $reason = null): SaleReturn
    {
        return DB::transaction(function () use ($sale, $qtys, $reason) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $ret = SaleReturn::create(['number' => Sale::nextNumber('RT', 'sale_returns'), 'sale_id' => $sale->id, 'return_date' => now(),
                'reason' => $reason, 'amount' => 0, 'user_id' => auth()->id()]);
            $total = 0.0;
            foreach ($qtys as $lineId => $qty) {
                $qty = round((float) $qty, 3);
                $line = SaleLine::query()->where('sale_id', $sale->id)->lockForUpdate()->find($lineId);
                if (! $line || $qty <= 0) {
                    continue;
                }
                if ($qty > $line->remaining() + 0.0005) {
                    throw new RuntimeException("{$line->variant?->sku}: المرتجع ({$qty}) أكتر من اللي فاضل في البيعة (" . StockLedger::qty($line->remaining()) . ')');
                }
                $left = $qty;
                $alloc = [];
                foreach (SaleLineBatch::query()->where('sale_line_id', $line->id)->orderByDesc('id')->lockForUpdate()->get() as $a) {
                    $can = round((float) $a->qty - (float) $a->returned_qty, 3);
                    if ($left <= 0 || $can <= 0) {
                        continue;
                    }
                    $take = min($left, $can);
                    $a->returned_qty = round((float) $a->returned_qty + $take, 3);
                    $a->save();
                    $alloc[] = ['batch_id' => $a->batch_id && StockBatch::whereKey($a->batch_id)->exists() ? $a->batch_id : null,
                        'qty' => $take, 'unit_cost' => $a->unit_cost !== null ? (float) $a->unit_cost : null];
                    $left = round($left - $take, 3);
                }
                StockLedger::restore($line->variant_id, $alloc, 'return', $ret->id, 'مرتجع ' . $ret->number . ' (بيعة ' . $sale->number . ')');
                $amount = round($qty * $line->netBasePrice(), 2);
                SaleReturnLine::create(['sale_return_id' => $ret->id, 'sale_line_id' => $line->id, 'qty' => $qty, 'amount' => $amount]);
                $line->forceFill(['returned_qty' => round((float) $line->returned_qty + $qty, 3)])->save();
                $total += $amount;
            }
            if ($total <= 0) {
                throw new RuntimeException('اختار كمية ترجع');
            }
            $ret->forceFill(['amount' => round($total, 2)])->save();
            $allBack = $sale->lines()->get()->every(fn (SaleLine $l) => $l->remaining() <= 0.0005);
            $sale->forceFill(['returned_amount' => round((float) $sale->returned_amount + $total, 2), 'status' => $allBack ? 'returned' : 'partial'])->save();

            return $ret;
        });
    }

    // ───────────────────────────── الحجز

    public static function reserve(int $variantId, float $qty, array $data = []): Reservation
    {
        StockLedger::trainingGuard($variantId);
        return DB::transaction(function () use ($variantId, $qty, $data) {
            $v = ItemVariant::query()->whereKey($variantId)->lockForUpdate()->firstOrFail();
            StockLedger::refresh($variantId);
            $v->refresh();
            $avail = (float) $v->stock_qty - (float) $v->reserved_qty;
            if ($qty > $avail + 0.0005) {
                throw new RuntimeException('المتاح ' . StockLedger::qty($avail) . ' بس — ما ينفعش تحجز ' . StockLedger::qty($qty));
            }
            $hours = (int) (rescue(fn () => app(FinanceSettings::class)->reservation_hours, 24, false) ?: 24);
            $r = Reservation::create(['variant_id' => $variantId, 'qty' => $qty, 'customer_id' => $data['customer_id'] ?? null,
                'inquiry_id' => $data['inquiry_id'] ?? null, 'note' => $data['note'] ?? null, 'status' => 'active',
                'expires_at' => now()->addHours((int) ($data['hours'] ?? $hours)), 'user_id' => auth()->id()]);
            StockLedger::move($variantId, 'reserve', $qty, null, null, 'reservation', $r->id, 'حجز #' . $r->id . ($r->customer ? ' — ' . $r->customer->name : ''));
            StockLedger::refresh($variantId);

            return $r;
        });
    }

    public static function release(Reservation $r, string $status = 'released', bool $refresh = true): void
    {
        if (! $r->isActive()) {
            return;
        }
        StockLedger::move($r->variant_id, 'unreserve', -(float) $r->qty, null, null, 'reservation', $r->id,
            ['sold' => 'اتباع', 'released' => 'اتفك', 'expired' => 'خلصت مدته'][$status] . ' — حجز #' . $r->id);
        $r->forceFill(['status' => $status, 'released_at' => now()])->save();
        if ($refresh) {
            StockLedger::refresh($r->variant_id);
        }
    }

    /** الحجوزات اللي مدتها خلصت ← تتفك (من الجدولة كل 10 دقايق) */
    public static function expire(): int
    {
        $n = 0;
        foreach (Reservation::query()->where('status', 'active')->where('expires_at', '<=', now())->get() as $r) {
            DB::transaction(fn () => self::release($r, 'expired'));
            $n++;
        }

        return $n;
    }
}
