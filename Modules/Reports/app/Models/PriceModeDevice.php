<?php

namespace Modules\Reports\Models;

use Illuminate\Database\Eloquent\Model;

/** 📱 جهاز معرض متسجّل (R-4) — بكوكي مشفّرة فيها توكن (المخزّن SHA-256) */
class PriceModeDevice extends Model
{
    protected $fillable = ['name', 'token_hash', 'user_agent', 'last_seen_at', 'revoked_at', 'created_by'];

    protected $hidden = ['token_hash'];

    protected $casts = ['last_seen_at' => 'datetime', 'revoked_at' => 'datetime'];
}
