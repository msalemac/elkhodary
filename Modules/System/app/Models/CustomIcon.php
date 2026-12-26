<?php

namespace Modules\System\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** F-85: أيقونة مرفوعة — بتتخزّن في الخانات بالشكل custom:{key} */
class CustomIcon extends Model
{
    public const PREFIX = 'custom:';

    public const CACHE = 'system:icons:custom';

    protected $fillable = ['name', 'key', 'path'];

    public function value(): string
    {
        return self::PREFIX . $this->key;
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path) . '?v=' . ($this->updated_at?->timestamp ?? 0);
    }

    /** [key => ['name' => …, 'url' => …]] — في الكاش (بيتمسح مع أي تعديل) */
    public static function map(): array
    {
        return rescue(fn () => Cache::rememberForever(self::CACHE, fn () => self::query()->orderBy('name')->get()
            ->mapWithKeys(fn (self $i) => [$i->key => ['name' => $i->name, 'url' => $i->url()]])->all()), [], false);
    }

    protected static function booted(): void
    {
        static::saving(function (self $i) {
            $i->key = Str::slug($i->key ?: $i->name) ?: 'icon-' . Str::lower(Str::random(6));
            if ($i->isDirty('path') && str_ends_with(strtolower((string) $i->path), '.svg')) {
                \Modules\System\Support\SvgSanitizer::cleanFile('public', $i->path);
            }
        });
        static::saved(fn () => Cache::forget(self::CACHE));
        static::deleted(function (self $i) {
            Cache::forget(self::CACHE);
            rescue(fn () => Storage::disk('public')->delete($i->path), report: false);
        });
    }
}
