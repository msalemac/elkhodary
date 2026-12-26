<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ❓ قسم أسئلة (S-4) */
class FaqCategory extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'sort_order'];

    protected static function booted(): void
    {
        static::saving(function (self $c) {
            $c->slug = \Modules\Services\Support\ServiceLinks::legacy($c->slug ?: $c->name);   // F-82: رابط داخلي (#) — زي ما كان
        });
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->orderBy('sort_order');
    }
}
