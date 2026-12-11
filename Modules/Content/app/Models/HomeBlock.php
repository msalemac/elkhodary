<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Content\Support\HomeBlocks;
use Modules\System\Models\Concerns\LogsChanges;

/** بلوك في الرئيسية — الأنواع والإعدادات والبيانات في HomeBlocks */
class HomeBlock extends Model
{
    use LogsChanges;

    protected static string $logName = 'home';

    protected static string $logLabel = 'بلوك الرئيسية';

    protected $fillable = ['type', 'eyebrow', 'title', 'subtitle', 'background', 'settings', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** إعداد من settings بقيمة افتراضية */
    public function opt(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }

    public function typeLabel(): string
    {
        return HomeBlocks::TYPES[$this->type]['label'] ?? $this->type;
    }
}
