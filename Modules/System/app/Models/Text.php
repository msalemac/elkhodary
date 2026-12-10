<?php

namespace Modules\System\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\System\Support\Texts;

/**
 * نص قابل للتعديل: المفتاح والافتراضي من الكود، والقيمة من اللوحة.
 */
class Text extends Model
{
    protected $fillable = ['key', 'group', 'default', 'value', 'in_code'];

    protected function casts(): array
    {
        return ['in_code' => 'boolean'];
    }

    /** النص الفعلي اللي بيظهر */
    public function effective(): ?string
    {
        return filled($this->value) ? $this->value : $this->default;
    }

    public static function groupFromKey(string $key): string
    {
        return str_contains($key, '.') ? strstr($key, '.', true) : 'general';
    }

    protected static function booted(): void
    {
        static::saving(fn (Text $text) => $text->group = static::groupFromKey($text->key));
        static::saved(fn () => Texts::flush());
        static::deleted(fn () => Texts::flush());
    }
}
