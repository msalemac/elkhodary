<?php

namespace Modules\Stock\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Models\ItemVariant;

/** 🔖 حجز (P-5): بيقلّل "المتاح" لحد ما يتباع أو يتفك أو تخلص مدته */
class Reservation extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const STATUSES = ['active' => 'محجوز', 'sold' => 'اتباع', 'released' => 'اتفك', 'expired' => 'خلصت مدته'];

    public const STATUS_COLORS = ['active' => 'info', 'sold' => 'success', 'released' => 'gray', 'expired' => 'warning'];

    protected $fillable = ['variant_id', 'qty', 'customer_id', 'inquiry_id', 'note', 'expires_at', 'status', 'released_at', 'user_id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'expires_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
