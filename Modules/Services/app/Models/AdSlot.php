<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;

/** 📢 مكان إعلان محجوز (H-2) — صورة + رابط بس (من غير كود HTML/JS — أمان) */
class AdSlot extends Model
{
    protected $fillable = ['label', 'is_active', 'image', 'image_mobile', 'url', 'alt', 'advertiser', 'starts_at', 'ends_at'];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    /** الإعلان الشغال دلوقتي في المكان ده (كاش دقيقة) */
    public static function live(string $key): ?self
    {
        return rescue(fn () => cache()->remember('ad.' . $key, 60, fn () => self::query()->where('key', $key)->where('is_active', true)->whereNotNull('image')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->first()), null, false);
    }

    protected static function booted(): void
    {
        static::saved(fn (self $s) => cache()->forget('ad.' . $s->key));
    }
}
