<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\System\Models\Concerns\LogsChanges;

/** حالة الصنف: جديد · استيراد · أستوكات · حديد … (is_system 🔒 ما تتمسحش) */
class Condition extends Model
{
    use LogsChanges;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'حالة';

    protected $fillable = ['key', 'name', 'color', 'is_unique_set', 'code_prefix', 'inspection_enabled', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_unique_set' => 'boolean', 'inspection_enabled' => 'boolean', 'is_system' => 'boolean',
            'is_visible' => 'boolean', 'sort_order' => 'integer',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_condition')->withPivot('code_prefix');
    }

    protected static function booted(): void
    {
        static::saving(function (Condition $c) {
            $c->code_prefix = filled($c->code_prefix) ? strtoupper(trim($c->code_prefix)) : null;
            if ($c->exists && $c->is_system && $c->isDirty('key')) {
                $c->key = $c->getOriginal('key');
            }
        });
        static::deleting(fn (Condition $c) => $c->is_system ? false : null);
    }
}
