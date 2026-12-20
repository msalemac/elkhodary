<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\System\Models\Concerns\LogsChanges;

class Brand extends Model
{
    use LogsChanges;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'ماركة';

    protected $fillable = ['name', 'slug', 'logo', 'country', 'is_visible', 'sort_order', 'show_price'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(fn (Brand $b) => $b->slug = Category::makeSlug($b->slug ?: $b->name));
    }
}
