<?php

namespace Modules\Stock\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\ItemUnit;
use Modules\Catalog\Models\ItemVariant;

/** سطر فاتورة شراء (P-2) — net_unit_cost = تكلفة الوحدة الأساسية بعد الخصم (± الضريبة) */
class PurchaseInvoiceLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['purchase_invoice_id', 'variant_id', 'item_unit_id', 'unit_name', 'factor', 'qty', 'unit_price',
        'line_total', 'base_qty', 'net_unit_cost', 'sort_order'];

    protected function casts(): array
    {
        return ['factor' => 'decimal:3', 'qty' => 'decimal:3', 'unit_price' => 'decimal:2', 'line_total' => 'decimal:2',
            'base_qty' => 'decimal:3', 'net_unit_cost' => 'decimal:4'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class)->withTrashed();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ItemUnit::class, 'item_unit_id');
    }

    protected static function booted(): void
    {
        static::saving(function (PurchaseInvoiceLine $l) {
            $unit = $l->item_unit_id ? ItemUnit::find($l->item_unit_id) : null;
            $l->unit_name = $unit?->name ?? ($l->unit_name ?: 'قطعة');
            $l->factor = $unit ? max(0.001, (float) $unit->factor) : 1;
        });
    }
}
