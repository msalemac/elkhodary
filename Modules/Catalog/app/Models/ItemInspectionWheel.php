<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

class ItemInspectionWheel extends Model
{
    protected $fillable = ['inspection_id', 'position', 'tread_mm', 'tread_pct', 'tread_pct_is_manual'];

    protected function casts(): array
    {
        return ['tread_mm' => 'float', 'tread_pct' => 'integer', 'tread_pct_is_manual' => 'boolean', 'position' => 'integer'];
    }
}
