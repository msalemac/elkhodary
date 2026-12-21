<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 🏢 شركة متعاقدة (L-2) */
class FleetCompany extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const STATUSES = ['active' => 'متعاقدة', 'paused' => 'موقوفة', 'ended' => 'انتهى التعاقد'];

    protected $fillable = ['name', 'contact_name', 'phone', 'email', 'governorate', 'tax_no', 'status', 'discount_pct', 'payment_terms',
        'contract_starts', 'contract_ends', 'notes', 'account_manager'];

    protected $casts = ['contract_starts' => 'date', 'contract_ends' => 'date', 'discount_pct' => 'decimal:2'];

    public function vehicles(): HasMany
    {
        return $this->hasMany(FleetVehicle::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(FleetPrice::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(FleetJob::class);
    }
}
