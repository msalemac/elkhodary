<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\System\Models\Concerns\LogsChanges;

/** مكان تخزين (رف / مخزن) — داخلي، ما بيظهرش في الموقع */
class StorageLocation extends Model
{
    use LogsChanges;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'مكان تخزين';

    protected $fillable = ['name', 'code', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(fn (StorageLocation $l) => $l->code = filled($l->code) ? strtoupper(trim($l->code)) : null);
    }
}
