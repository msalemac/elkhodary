<?php

namespace Modules\Stock\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Models\Inquiry;

/** 🧾 بيعة (P-5) — ما بتتعدّلش بعد الحفظ (التصحيح = مرتجع) */
class Sale extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const PAYMENTS = ['cash' => 'كاش', 'card' => 'فيزا', 'instapay' => 'إنستاباي', 'wallet' => 'محفظة', 'transfer' => 'تحويل بنكي', 'deferred' => 'آجل', 'installments' => 'تقسيط'];

    public const STATUSES = ['done' => 'تمت', 'partial' => 'مرتجع جزئي', 'returned' => 'مرتجع كامل'];

    public const STATUS_COLORS = ['done' => 'success', 'partial' => 'warning', 'returned' => 'gray'];

    protected $fillable = ['number', 'customer_id', 'inquiry_id', 'reservation_id', 'sale_date', 'payment_method', 'subtotal',
        'discount_amount', 'total', 'returned_amount', 'notes', 'status', 'user_id'];

    protected function casts(): array
    {
        return ['sale_date' => 'datetime', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'total' => 'decimal:2', 'returned_amount' => 'decimal:2'];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class)->latest('id');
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

    public static function nextNumber(string $prefix = 'SA', string $table = 'sales'): string
    {
        $last = (int) \Illuminate\Support\Facades\DB::table($table)->where('number', 'like', $prefix . '-%')
            ->selectRaw('MAX(CAST(SUBSTRING(number, ' . (strlen($prefix) + 2) . ') AS UNSIGNED)) as n')->value('n');

        return $prefix . '-' . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
