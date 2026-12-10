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
        return ['header' => 'الهيدر', 'footer' => 'الفوتر'];
    }

    public static function types(): array
    {
        return ['home' => 'الرئيسية', 'page' => 'صفحة من الصفحات', 'url' => 'رابط (داخلي أو خارجي)'];
    }

    /** الأيقونات المتاحة للقوائم (Heroicons) — أي أيقونة جديدة تتضاف هنا */
    public static function icons(): array
    {
        return [
            'heroicon-o-home' => 'الرئيسية',
            'heroicon-o-information-circle' => 'معلومات / من نحن',
            'heroicon-o-shield-check' => 'ضمان',
            'heroicon-o-lock-closed' => 'خصوصية',
            'heroicon-o-document-text' => 'صفحة / شروط',
            'heroicon-o-question-mark-circle' => 'أسئلة شائعة',
            'heroicon-o-phone' => 'اتصال',
            'heroicon-o-chat-bubble-left-right' => 'تواصل / رسائل',
            'heroicon-o-map-pin' => 'الموقع / الفروع',
            'heroicon-o-clock' => 'المواعيد',
            'heroicon-o-truck' => 'الشحن والتوصيل',
            'heroicon-o-credit-card' => 'الدفع',
            'heroicon-o-arrow-path' => 'الاستبدال والاسترجاع',
            'heroicon-o-wrench-screwdriver' => 'الخدمات / الصيانة',
            'heroicon-o-cog-6-tooth' => 'ضبط الزوايا',
            'heroicon-o-tag' => 'العروض / الأسعار',
            'heroicon-o-sparkles' => 'جديد',
            'heroicon-o-star' => 'مميز / التقييمات',
            'heroicon-o-user-group' => 'فريقنا',
            'heroicon-o-photo' => 'معرض الصور',
            'heroicon-o-play-circle' => 'فيديوهات',
            'heroicon-o-newspaper' => 'مقالات',
            'heroicon-o-briefcase' => 'وظائف',
            'heroicon-o-link' => 'رابط',
        ];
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
