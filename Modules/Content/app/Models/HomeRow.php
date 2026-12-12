<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HomeRow extends Model
{
    protected $fillable = ['layout_id', 'preset', 'background', 'sort_order'];

    public const PRESETS = [
        'full' => 'عرض كامل', 'half_half' => 'نص ونص', 'two_one' => 'تلتين + تلت',
        'one_two' => 'تلت + تلتين', 'thirds' => '3 أعمدة',
    ];

    public const SLOTS = ['full' => 1, 'half_half' => 2, 'two_one' => 2, 'one_two' => 2, 'thirds' => 3];

    public const BACKGROUNDS = ['default' => 'عادي', 'soft' => 'رمادي فاتح', 'dark' => 'غامق', 'red' => 'اللون الأساسي'];

    public function layout(): BelongsTo
    {
        return $this->belongsTo(HomeLayout::class, 'layout_id');
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(HomeBox::class, 'row_id')->orderBy('slot')->orderBy('id');
    }
}
