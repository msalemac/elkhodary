<?php

namespace Modules\Reports\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 🔑 رمز موظف لوضع الأسعار (R-4) — الرمز نفسه مش متخزّن، الـ Hash بس */
class PriceModePin extends Model
{
    protected $fillable = ['user_id', 'pin_hash', 'is_active', 'last_used_at', 'set_by'];

    protected $hidden = ['pin_hash'];

    protected $casts = ['is_active' => 'boolean', 'last_used_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function setBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'set_by');
    }
}
