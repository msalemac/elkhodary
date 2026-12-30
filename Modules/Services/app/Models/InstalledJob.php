<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 📸 شغل ركّبناه (S-5) */
class InstalledJob extends Model
{
    protected $fillable = ['consent', 'consent_note', 'car_id', 'title', 'car_label', 'summary', 'images', 'youtube_url', 'item_id', 'service_id', 'done_at', 'is_visible', 'is_featured', 'sort_order'];

    protected $casts = ['consent' => 'boolean', 'images' => 'array', 'done_at' => 'date', 'is_visible' => 'boolean', 'is_featured' => 'boolean'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\Models\Item::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(\Modules\Catalog\Models\Car::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        // H-2: من غير موافقة العميل ما بيظهرش في الموقع
        return $q->where('is_visible', true)->where('consent', true)->orderByDesc('done_at')->orderByDesc('id');
    }

    public function cover(): ?string
    {
        $first = collect((array) $this->images)->first();

        return $first ? \Modules\Content\Support\Blocks::storageUrl($first) : null;
    }

    /** FIX-132: صفحة تفاصيل الشغلانة */
    public function url(): string
    {
        return route('jobs.show', $this->id);
    }

    public function youtubeId(): ?string
    {
        return $this->youtube_url ? \Modules\Services\Support\YouTube::id($this->youtube_url) : null;
    }
}
