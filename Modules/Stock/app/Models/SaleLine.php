<?php

namespace Modules\Stock\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Models\ItemVariant;

/** سطر بيع (P-5) — التكلفة محفوظة بالتلات طرق (01 §18.4) */
class SaleLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_id', 'variant_id', 'item_unit_id', 'unit_name', 'factor', 'qty', 'base_qty', 'unit_price', 'line_total',
        'cost_avg', 'cost_fifo', 'cost_last', 'returned_qty', 'sort_order'];

    protected function casts(): array
    {
        return ['factor' => 'decimal:3', 'qty' => 'decimal:3', 'base_qty' => 'decimal:3', 'unit_price' => 'decimal:2', 'line_total' => 'decimal:2',
            'cost_avg' => 'decimal:4', 'cost_fifo' => 'decimal:4', 'cost_last' => 'decimal:4', 'returned_qty' => 'decimal:3'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class)->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SaleLineBatch::class);
    }

    public function remaining(): float
    {
        return round((float) $this->base_qty - (float) $this->returned_qty, 3);
    }

    /** سعر الوحدة الأساسية بعد خصم البيعة (للمرتجع والتقارير) */
    public function netBasePrice(): float
    {
        $s = $this->sale;
        $ratio = $s && (float) $s->subtotal > 0 ? 1 - (float) $s->discount_amount / (float) $s->subtotal : 1;

        return (float) $this->base_qty > 0 ? (float) $this->line_total * $ratio / (float) $this->base_qty : 0;
    }
}
