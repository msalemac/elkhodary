<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Content\Support\Menus;
use Modules\System\Models\Concerns\LogsChanges;

class MenuItem extends Model
{
    use LogsChanges;

    protected static string $logName = 'menus';

    protected static string $logLabel = 'عنصر قائمة';

    protected $fillable = ['menu', 'label', 'icon', 'type', 'page_id', 'url', 'new_tab', 'is_visible', 'sort'];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean', 'is_visible' => 'boolean', 'sort' => 'integer'];
    }

    public static function menus(): array
    {
        return ['header' => 'الهيدر', 'footer' => 'الفوتر', 'mobile' => 'شريط الموبايل (تحت — لحد 5)'];
    }

    public static function types(): array
    {
        return ['home' => 'الرئيسية', 'page' => 'صفحة من الصفحات', 'url' => 'رابط (داخلي أو خارجي)'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** الرابط الفعلي — null لو الصفحة مش منشورة أو اتمسحت */
    public function href(): ?string
    {
        return match ($this->type) {
            'home' => route('home'),
            'page' => $this->page?->is_published ? $this->page->url() : null,
            default => $this->url ? (str_starts_with($this->url, '/') ? url($this->url) : $this->url) : null,
        };
    }

    protected static function booted(): void
    {
        static::saved(fn () => Menus::flush());
        static::deleted(fn () => Menus::flush());
    }
}
