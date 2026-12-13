<?php

namespace Modules\Services\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** 👷 عضو في فريق العمل (S-3) */
class TeamMember extends Model
{
    protected $fillable = ['name', 'role', 'photo', 'bio', 'years', 'is_visible', 'sort_order'];

    protected $casts = ['is_visible' => 'boolean', 'years' => 'integer'];

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_visible', true)->orderBy('sort_order');
    }
}
