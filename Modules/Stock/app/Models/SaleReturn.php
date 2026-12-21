<?php

namespace Modules\Stock\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ↩️ مرتجع بيع (P-5) */
class SaleReturn extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    protected $fillable = ['number', 'sale_id', 'return_date', 'reason', 'amount', 'user_id'];

    protected function casts(): array
    {
        return ['return_date' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleReturnLine::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
