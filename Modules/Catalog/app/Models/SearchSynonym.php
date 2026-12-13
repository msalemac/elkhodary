<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** 🔤 مرادفات البحث (CLOSE-3): "جنط" = جنوط = rim … */
class SearchSynonym extends Model
{
    protected $fillable = ['term', 'words', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('search:synonyms'));
        static::deleted(fn () => Cache::forget('search:synonyms'));
    }

    /** @return list<string> كل كلمات المجموعة (الأساسية + المرادفات) */
    public function allWords(): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($w) => mb_strtolower(trim($w)),
            array_merge([$this->term], preg_split('/[,،]+/u', (string) $this->words))))));
    }

    /** كلمة ← كل الكلمات اللي بنفس المعنى (هي منهم) */
    public static function expand(string $word): array
    {
        $w = mb_strtolower(trim($word));
        $map = Cache::remember('search:synonyms', 3600, function () {
            $map = [];
            foreach (static::query()->where('is_active', true)->get() as $s) {
                $group = $s->allWords();
                foreach ($group as $x) {
                    $map[$x] = array_values(array_unique(array_merge($map[$x] ?? [], $group)));
                }
            }

            return $map;
        });

        return $map[$w] ?? [$w];
    }
}
