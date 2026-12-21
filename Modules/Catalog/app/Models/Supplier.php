<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\System\Models\Concerns\LogsChanges;

/** 🔒 تاجر — سري: عمره ما بيظهر في الموقع، وفي اللوحة بصلاحية field.supplier.view */
class Supplier extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'تاجر';

    protected $fillable = ['name', 'code', 'phone', 'address', 'payment_terms', 'notes', 'is_active'];   // code · payment_terms: P-1

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ItemVariant::class);
    }
}
