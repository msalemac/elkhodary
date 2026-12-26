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

    /** F-82: الرابط إنجليزي (العربي بيتحوّل حروف لاتيني) — ServiceLinks */
    public static function slugify(?string $s): string
    {
        return \Modules\Services\Support\ServiceLinks::slug($s);
    }

    public function url(): string
    {
        return url('services/' . $this->slug);
    }

    protected static function booted(): void
    {
        // F-82: الرابط بيتعمل مرة واحدة (فاضي ← من الاسم). رابط قديم موجود ما بيتلمسش إلا لو المدير غيّره بنفسه
        static::saving(function (Service $s) {
            if (blank($s->slug) || $s->isDirty('slug')) {
                $s->slug = self::slugify($s->slug ?: $s->name);
            }
        });
        static::saved(fn (Service $s) => \Modules\Services\Support\ServiceLinks::remember($s, '/services/'));
    }
}
