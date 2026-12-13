<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** ❓ سؤال شائع (S-4) — المنشور بس بيظهر · ممكن يتربط بخدمة / قسم أصناف / صنف */
class Faq extends Model
{
    protected $fillable = ['faq_category_id', 'question', 'answer', 'is_published', 'sort_order', 'service_id', 'category_id', 'item_id'];

    protected $casts = ['is_published' => 'boolean'];

    public function faqCategory(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\Models\Category::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\Models\Item::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * أسئلة مرتبطة لصفحة: related(service: 3) · related(category: 5) · related(item: 9, category: 5)
     * @return Collection<int, self>
     */
    public static function related(?int $service = null, ?int $category = null, ?int $item = null, int $limit = 5): Collection
    {
        if (! $service && ! $category && ! $item) {
            return collect();
        }

        return rescue(fn () => self::query()->published()->where(function (Builder $q) use ($service, $category, $item) {
            $service && $q->orWhere('service_id', $service);
            $category && $q->orWhere('category_id', $category);
            $item && $q->orWhere('item_id', $item);
        })->orderByRaw('item_id is null')->limit($limit)->get(['id', 'question', 'answer']), collect(), false);
    }
}
