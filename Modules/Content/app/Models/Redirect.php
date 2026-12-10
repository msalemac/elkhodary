<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\System\Models\Concerns\LogsChanges;

class Redirect extends Model
{
    use LogsChanges;

    protected static string $logName = 'redirects';

    protected static string $logLabel = 'تحويل';

    protected $fillable = ['from_path', 'to_url', 'status_code', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'hits' => 'integer', 'status_code' => 'integer', 'last_hit_at' => 'datetime'];
    }

    /** أي شكل (رابط كامل، من غير /، بـ / في الآخر، عربي متشفّر) ← /path */
    public static function normalizePath(?string $value): string
    {
        $path = parse_url(trim((string) $value), PHP_URL_PATH) ?? '';

        return '/' . trim(rawurldecode($path), '/');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        static::saving(fn (Redirect $r) => $r->from_path = static::normalizePath($r->from_path));
    }
}
