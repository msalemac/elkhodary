<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\System\Models\Concerns\LogsChanges;

/** خاصية من باني الخصائص (القطر، PCD، السُمك…) */
class Attribute extends Model
{
    use LogsChanges;

    protected static string $logName = 'catalog';

    protected static string $logLabel = 'خاصية';

    protected $fillable = [
        'key', 'name', 'type', 'unit', 'decimals', 'show_in_filter', 'show_in_card', 'show_in_specs',
        'show_in_title', 'filter_style', 'help_text', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'decimals' => 'integer', 'show_in_filter' => 'boolean', 'show_in_card' => 'boolean',
            'show_in_specs' => 'boolean', 'show_in_title' => 'boolean', 'sort_order' => 'integer',
        ];
    }

    public static function types(): array
    {
        return [
            'number' => 'رقم',
            'select' => 'اختيار من قائمة',
            'multiselect' => 'اختيار متعدد',
            'text' => 'نص',
            'boolean' => 'نعم / لا',
        ];
    }

    public static function filterStyles(): array
    {
        return ['list' => 'قائمة', 'chips' => 'أزرار', 'range' => 'من — إلى (للأرقام)'];
    }

    public function hasOptions(): bool
    {
        return in_array($this->type, ['select', 'multiselect'], true);
    }

    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_attribute')
            ->withPivot('is_required', 'is_variant_axis', 'sort_order');
    }

    protected static function booted(): void
    {
        static::saving(function (Attribute $a) {
            $a->key = strtolower(trim((string) preg_replace('/[^A-Za-z0-9_]+/', '_', (string) $a->key), '_'));
        });
    }
}
