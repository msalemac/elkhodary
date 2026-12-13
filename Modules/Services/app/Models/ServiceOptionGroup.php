<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** مجموعة اختيارات للخدمة (S-1): "النوع: طنابير / ديسكات" · "المكان: أمامي / خلفي / الاتنين" */
class ServiceOptionGroup extends Model
{
    public $timestamps = false;

    protected $fillable = ['service_id', 'name', 'multiple', 'sort_order'];

    protected function casts(): array
    {
        return ['multiple' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ServiceOption::class)->orderBy('sort_order')->orderBy('id');
    }
}
