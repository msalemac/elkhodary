<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;

class FleetPrice extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    protected $fillable = ['fleet_company_id', 'label', 'service_id', 'price', 'note'];

    protected $casts = ['price' => 'decimal:2'];
}
