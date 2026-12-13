<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\System\Models\Concerns\LogsChanges;

/** 🔧 خدمة (S-1 — 01 §8) — الصفحة /services/{slug} في S-2 */
class Service extends Model
{
    use LogsChanges;

    protected $fillable = ['service_category_id', 'name', 'slug', 'summary', 'duration', 'icon', 'image', 'blocks', 'show_prices',
        'is_featured', 'is_visible', 'meta_title', 'meta_description', 'sort_order'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'show_prices' => 'boolean', 'is_featured' => 'boolean', 'is_visible' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(ServiceOptionGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('services.is_visible', true)->whereHas('category', fn ($c) => $c->where('is_visible', true));
    }

    /** عربي أو إنجليزي — المسافات شرطة (زي الصفحات) */
    public static function slugify(?string $s): string
    {
        $s = trim(preg_replace('/[^\p{Arabic}\p{L}\p{N}]+/u', '-', mb_strtolower((string) $s)), '-');

        return $s !== '' ? mb_substr($s, 0, 150) : 'service-' . substr(md5((string) microtime()), 0, 6);
    }

    public function url(): string
    {
        return url('services/' . $this->slug);
    }

    protected static function booted(): void
    {
        static::saving(fn (Service $s) => $s->slug = self::slugify($s->slug ?: $s->name));
    }
}
