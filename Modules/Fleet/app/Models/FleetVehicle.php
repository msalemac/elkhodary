<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FleetVehicle extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    protected $fillable = ['fleet_company_id', 'car_id', 'label', 'plate', 'driver', 'tire_size', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(FleetCompany::class, 'fleet_company_id');
    }
}
