<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeBox extends Model
{
    protected $fillable = ['row_id', 'slot', 'type', 'settings', 'devices', 'starts_at', 'ends_at', 'mobile_sort', 'is_visible'];

    public const DEVICES = ['both' => 'الكل', 'desktop' => 'كمبيوتر وتابلت بس', 'mobile' => 'موبايل بس'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_visible' => 'boolean', 'mobile_sort' => 'integer', 'slot' => 'integer'];
    }

    public function row(): BelongsTo
    {
        return $this->belongsTo(HomeRow::class, 'row_id');
    }

    public function opt(string $key, mixed $default = null): mixed
    {
        $v = data_get($this->settings ?? [], $key);

        return ($v === null || $v === '' || $v === []) ? $default : $v;
    }

    /** ظاهر دلوقتي؟ (الإخفاء + الجدولة) */
    public function isLive(): bool
    {
        return $this->is_visible
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture());
    }
}
