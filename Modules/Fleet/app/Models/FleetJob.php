<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 🔧 شغل اتعمل لعربية شركة (L-2) — أساس التقرير الشهري */
class FleetJob extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    protected $fillable = ['fleet_company_id', 'fleet_vehicle_id', 'done_at', 'work', 'odometer', 'amount', 'invoice_ref', 'notes', 'user_id'];

    protected $casts = ['done_at' => 'date', 'amount' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(fn (self $j) => $j->user_id ??= auth()->id());
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(FleetCompany::class, 'fleet_company_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(FleetVehicle::class, 'fleet_vehicle_id');
    }
}
