<?php

namespace Modules\Stock\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\ItemVariant;
use Modules\Catalog\Models\StorageLocation;

/** 📒 حركة مخزون (P-3 — 01 §18.6): وارد · صرف · تسوية · حجز · فك حجز · مرتجع · نقل — بالوحدة الأساسية */
class StockMovement extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const UPDATED_AT = null;

    public const TYPES = ['in' => 'وارد', 'out' => 'صرف', 'adjust' => 'تسوية', 'reserve' => 'حجز', 'unreserve' => 'فك حجز', 'return' => 'مرتجع', 'transfer' => 'نقل مكان'];

    public const TYPE_COLORS = ['in' => 'success', 'out' => 'danger', 'adjust' => 'warning', 'reserve' => 'info', 'unreserve' => 'gray', 'return' => 'success', 'transfer' => 'gray'];

    /** الأنواع اللي بتغيّر الرصيد الفعلي (الحجز بيغيّر المحجوز بس) */
    public const ON_HAND = ['in', 'out', 'adjust', 'return'];

    protected $fillable = ['variant_id', 'type', 'qty', 'batch_id', 'unit_cost', 'storage_location_id', 'ref_type', 'ref_id', 'note', 'user_id', 'created_at'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'unit_cost' => 'decimal:4', 'created_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class, 'storage_location_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class);
    }
}
