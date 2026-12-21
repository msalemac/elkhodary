<?php

namespace Modules\Stock\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\ItemVariant;

/** 📦 دفعة مخزون (P-3) — كل فاتورة/تسوية بتعمل دفعة بتكلفتها، والصرف بياخد من الأقدم (FIFO) */
class StockBatch extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const SOURCES = ['purchase' => 'شراء', 'opening' => 'رصيد افتتاحي', 'adjust' => 'تسوية/جرد'];

    protected $fillable = ['variant_id', 'purchase_invoice_line_id', 'source', 'qty_in', 'qty_left', 'unit_cost', 'received_at', 'storage_location_id'];

    protected function casts(): array
    {
        return ['qty_in' => 'decimal:3', 'qty_left' => 'decimal:3', 'unit_cost' => 'decimal:4', 'received_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class)->withTrashed();
    }

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoiceLine::class, 'purchase_invoice_line_id');
    }
}
