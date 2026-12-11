<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\System\Models\Concerns\HasTrainingFlag;

/** نسخة الصنف: المخزون والسعر وكود التاجر ومكان التخزين (كل صنف ليه نسخة افتراضية) */
class ItemVariant extends Model
{
    use HasTrainingFlag;
    use SoftDeletes;

    protected $fillable = [
        'item_id', 'sku', 'supplier_id', 'supplier_code', 'storage_location_id', 'stock_qty',
        'low_stock_threshold', 'sale_price', 'is_default', 'is_visible', 'sort_order', 'is_training',
    ];

    protected function casts(): array
    {
        return [
            'stock_qty' => 'decimal:3', 'low_stock_threshold' => 'decimal:3', 'sale_price' => 'decimal:2',
            'is_default' => 'boolean', 'is_visible' => 'boolean', 'is_training' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class);
    }

    public function axisValues(): HasMany
    {
        return $this->hasMany(VariantAttributeValue::class, 'variant_id');
    }

    /** "السُمك: 20 مم · الخامة: ألومنيوم" */
    public function label(): string
    {
        $parts = $this->axisValues->map(fn (VariantAttributeValue $v) => $v->attribute->name . ': ' . $v->display())->all();

        return $parts ? implode(' · ', $parts) : 'الأساسية';
    }

    public function isLowStock(): bool
    {
        return $this->low_stock_threshold !== null && (float) $this->stock_qty <= (float) $this->low_stock_threshold;
    }

    /** نسخة تانية (غير دي) عند نفس التاجر بنفس الكود؟ */
    public static function findDuplicateSupplierCode(?int $supplierId, ?string $code, ?int $exceptId = null): ?self
    {
        if (! $supplierId || blank($code)) {
            return null;
        }

        return static::query()->with('item')
            ->where('supplier_id', $supplierId)->where('supplier_code', trim($code))
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->first();
    }

    protected static function booted(): void
    {
        static::saving(function (ItemVariant $v) {
            $v->supplier_code = filled($v->supplier_code) ? trim($v->supplier_code) : null;
        });
    }
}
