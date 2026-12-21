<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 📨 طلب عرض أسعار من صفحة /fleet (L-2) */
class FleetRequest extends Model
{
    use \Modules\System\Models\Concerns\HasTrainingFlag;   // TR-1

    public const STATUSES = ['new' => 'جديد', 'contacted' => 'اتكلّمنا', 'won' => 'اتعاقدنا ✓', 'lost' => 'ما اتمّش'];

    public const NEEDS = ['alignment' => 'ضبط زوايا', 'balancing' => 'ترصيص', 'tires' => 'كاوتش', 'rims' => 'جنوط', 'brakes' => 'فرامل وعفشة', 'other' => 'حاجة تانية'];

    protected $fillable = ['company', 'contact_name', 'phone', 'email', 'governorate', 'fleet_size', 'vehicle_types', 'needs', 'message', 'status',
        'fleet_company_id', 'staff_notes', 'ip'];

    protected $casts = ['needs' => 'array'];

    public function fleetCompany(): BelongsTo
    {
        return $this->belongsTo(FleetCompany::class);
    }
}
