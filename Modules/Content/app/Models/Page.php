<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Content\Support\Menus;
use Modules\System\Models\Concerns\LogsChanges;

class Page extends Model
{
    use LogsChanges;

    protected static string $logName = 'pages';

    protected static string $logLabel = 'صفحة';

    protected static array $logHidden = ['content', 'password_hash'];   // F-83: الباسورد عمره ما يتسجّل

    protected $hidden = ['password_hash'];

    protected $fillable = ['title', 'slug', 'content', 'blocks', 'meta_title', 'meta_description', 'is_published', 'is_protected', 'password_hash', 'unlock_hours'];   // blocks: S-2

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'blocks' => 'array', 'is_protected' => 'boolean', 'password_changed_at' => 'datetime', 'unlock_hours' => 'integer'];
    }

    /** روابط محجوزة لأجزاء تانية في الموقع — ما ينفعش صفحة تاخدها */
    public static function reservedSlugs(): array
    {
        return array_unique([
            trim((string) config('app.admin_path', 'admin'), '/'), 'admin', 'storage', 'livewire', 'build',
            'css', 'js', 'fonts', 'filament', 'up', 'robots.txt', 'sitemap.xml', 'login', 'logout',
            'register', 'api', 'products', 'categories', 'brands', 'search', 'cart', 'p',
            'tires', 'rims', 'accessories', 'fitment', 'services', 'item', 'contact', 'payments', 'inquiry', 'notify-me', 'offers',
        ]);
    }

    /** رابط مقروء: عربي أو إنجليزي، والمسافات شرطة */
    public static function makeSlug(?string $text): string
    {
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower(trim((string) $text)));

        return trim((string) $slug, '-');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** F-83: الصفحة مقفولة بباسورد دلوقتي؟ (القفل شغال + فيه باسورد) */
    public function locked(): bool
    {
        return $this->is_protected && filled($this->password_hash);
    }

    /** بصمة الباسورد الحالي — بتتغيّر مع أي باسورد جديد فالفتح القديم يبطل */
    private function unlockSig(): string
    {
        return hash_hmac('sha256', $this->id . '|' . $this->password_hash, (string) config('app.key'));
    }

    public function isUnlocked(): bool
    {
        $s = session('page_unlock.' . $this->id);

        return is_array($s) && hash_equals($this->unlockSig(), (string) ($s['sig'] ?? '')) && (int) ($s['until'] ?? 0) > time();
    }

    public function unlock(): void
    {
        session()->put('page_unlock.' . $this->id, ['sig' => $this->unlockSig(), 'until' => time() + max(1, (int) $this->unlock_hours) * 3600]);
    }

    public function url(): string
    {
        return url($this->slug);
    }

    /** المحتوى بعد التنضيف (المحرر بيطلع HTML — بنشيل أي سكريبت) */
    public function safeContent(): string
    {
        $html = (string) $this->content;

        return Str::hasMacro('sanitizeHtml')
            ? (string) Str::of($html)->sanitizeHtml()
            : strip_tags($html, '<p><br><h2><h3><h4><strong><b><em><i><u><s><a><ul><ol><li><blockquote><img><hr><table><thead><tbody><tr><th><td><figure><figcaption>');
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            $page->slug = static::makeSlug($page->slug ?: $page->title);
            if ($page->isDirty('password_hash')) {
                $page->password_changed_at = now();   // F-83: باسورد جديد ← اللي فاتحين بيتقفل عليهم (البصمة اتغيّرت)
            }
        });
        static::saved(fn () => Menus::flush());       // القوائم فيها روابط صفحات
        static::deleted(fn () => Menus::flush());
    }
}
