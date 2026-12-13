<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** اختيار (S-1) — السعر داخلي (للموظف)، وبيظهر للعميل بس لو الخدمة "اعرض الأسعار" */
class ServiceOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['service_option_group_id', 'name', 'price', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceOptionGroup::class, 'service_option_group_id');
    }
}
