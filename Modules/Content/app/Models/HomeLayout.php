<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Modules\System\Models\Concerns\LogsChanges;

/** نسخة من الرئيسية — واحدة بس منشورة · والقوالب نسخ جاهزة تتنسخ منها */
class HomeLayout extends Model
{
    use LogsChanges;

    protected static string $logName = 'home';

    protected static string $logLabel = 'نسخة الرئيسية';

    protected $fillable = ['name', 'is_template', 'is_published', 'published_at', 'user_id'];

    protected function casts(): array
    {
        return ['is_template' => 'boolean', 'is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(HomeRow::class, 'layout_id')->orderBy('sort_order')->orderBy('id');
    }

    public static function published(): ?self
    {
        return rescue(fn () => static::query()->where('is_published', true)->latest('published_at')->first(), null, false);
    }

    /** نشر = النسخة دي بس اللي منشورة (والرجوع = نشر نسخة قديمة) */
    /** نشر (H-3: بيتسجّل في سجل النشر — action: publish أو rollback) */
    public function publish(string $action = 'publish'): void
    {
        DB::transaction(function () use ($action) {
            $prev = static::query()->whereKeyNot($this->id)->where('is_published', true)->latest('published_at')->first();
            static::query()->whereKeyNot($this->id)->where('is_published', true)->update(['is_published' => false]);
            $this->forceFill(['is_published' => true, 'published_at' => now()])->save();
            rescue(fn () => HomePublishLog::create(['home_layout_id' => $this->id, 'layout_name' => $this->name, 'previous_id' => $prev?->id,
                'previous_name' => $prev?->name, 'action' => $action, 'user_id' => auth()->id()]), report: false);
        });
    }

    /** نسخة كاملة (الصفوف والبوكسات) — مش منشورة */
    public function duplicate(string $name, bool $template = false): self
    {
        return DB::transaction(function () use ($name, $template) {
            $copy = static::create(['name' => $name, 'is_template' => $template, 'is_published' => false, 'user_id' => auth()->id()]);
            foreach ($this->rows()->with('boxes')->get() as $row) {
                $newRow = $copy->rows()->create($row->only(['preset', 'background', 'sort_order']));
                foreach ($row->boxes as $box) {
                    $newRow->boxes()->create($box->only(['slot', 'type', 'settings', 'devices', 'starts_at', 'ends_at', 'mobile_sort', 'is_visible']));
                }
            }

            return $copy;
        });
    }
}
