<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 📜 سجل نشر الرئيسية (H-3) */
class HomePublishLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['home_layout_id', 'layout_name', 'previous_id', 'previous_name', 'action', 'user_id'];

    public function layout(): BelongsTo
    {
        return $this->belongsTo(HomeLayout::class, 'home_layout_id');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(HomeLayout::class, 'previous_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
