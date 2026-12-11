<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** وحدة: القطعة (أساسية factor=1) · طقم 20 · علبة 100 — المخزون دايمًا بالأساسية */
class ItemUnit extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'name', 'factor', 'purchasable', 'sellable', 'sale_price', 'is_base', 'sort_order'];

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3', 'purchasable' => 'boolean', 'sellable' => 'boolean',
            'sale_price' => 'decimal:2', 'is_base' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    protected static function booted(): void
    {
        static::saving(function (ItemUnit $u) {
            if ($u->is_base) {
                $u->factor = 1;
            }
        });
        // الوحدة الأساسية ما تتمسحش (حتى لو الفورم حاول يمسحها) — إلا مع مسح الصنف نفسه (cascade في القاعدة)
        static::deleting(fn (ItemUnit $u) => $u->is_base ? false : null);
    }
}
