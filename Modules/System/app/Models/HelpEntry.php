<?php

namespace Modules\System\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\System\Models\Concerns\LogsChanges;
use Modules\System\Support\Help;

/** شرح ⓘ — المحتوى الأصلي من ملفات help/ar.php في الموديولات (help:sync)، والتعديل من اللوحة */
class HelpEntry extends Model
{
    use LogsChanges;

    protected static string $logName = 'help';

    protected static string $logLabel = 'شرح';

    protected static array $logHidden = ['body_staff', 'body_customer', 'default_snapshot', 'examples_ok', 'examples_bad'];

    public const CONTENT = ['area', 'title', 'short', 'body_staff', 'body_customer', 'examples_ok', 'examples_bad'];

    protected $fillable = ['key', 'area', 'title', 'short', 'body_staff', 'body_customer', 'examples_ok', 'examples_bad', 'image', 'is_visible'];

    protected function casts(): array
    {
        return [
            'examples_ok' => 'array', 'examples_bad' => 'array', 'default_snapshot' => 'array',
            'is_visible' => 'boolean', 'in_code' => 'boolean',
        ];
    }

    public static function areas(): array
    {
        return ['panel' => 'اللوحة (للموظف)', 'site' => 'الموقع (للعميل)', 'both' => 'الاتنين'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(HelpVersion::class)->latest('id');
    }

    public function snapshot(): array
    {
        return $this->only(self::CONTENT);
    }

    /** المحتوى اتغيّر عن الأصل اللي في الكود؟ */
    public function isModified(): bool
    {
        $default = $this->default_snapshot ?? [];
        foreach (self::CONTENT as $field) {
            if (($default[$field] ?? null) != $this->{$field}) {
                return true;
            }
        }

        return false;
    }

    public function resetToDefault(): void
    {
        $this->fill(array_intersect_key($this->default_snapshot ?? [], array_flip(self::CONTENT)))->save();
    }

    protected static function booted(): void
    {
        // أي تعديل ← نسخة من القديم (تقدر ترجعلها)
        static::updating(function (HelpEntry $entry) {
            if (array_intersect(array_keys($entry->getDirty()), self::CONTENT)) {
                $old = [];
                foreach (self::CONTENT as $f) {
                    $old[$f] = $entry->getOriginal($f);
                }
                HelpVersion::create([
                    'help_entry_id' => $entry->id, 'snapshot' => $old,
                    'user_id' => auth()->id(), 'created_at' => now(),
                ]);
            }
        });
        static::saved(fn () => Help::flush());
        static::deleted(fn () => Help::flush());
    }
}
