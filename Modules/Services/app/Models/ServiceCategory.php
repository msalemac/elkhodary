<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\System\Models\Concerns\LogsChanges;

/** قسم خدمات (S-1): الزوايا والعفشة · الكاوتش · تجديد الجنوط · الحساسات */
class ServiceCategory extends Model
{
    use LogsChanges;

    protected $fillable = ['name', 'slug', 'icon', 'summary', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort_order')->orderBy('id');
    }

    protected static function booted(): void
    {
        static::saving(fn (ServiceCategory $c) => $c->slug = Service::slugify($c->slug ?: $c->name));
    }
}
