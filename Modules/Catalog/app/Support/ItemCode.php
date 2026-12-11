<?php

namespace Modules\Catalog\Support;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;
use Modules\Catalog\Models\Item;

/**
 * كود الصنف: البادئة (القسم/الحالة — docs/01 §7.4) + رقم متسلسل لكل بادئة: ST-0001
 * أي تعارض نادر بيتصد بالـ unique في القاعدة.
 */
final class ItemCode
{
    public const FALLBACK_PREFIX = 'IT';

    public static function prefixFor(?int $categoryId, ?int $conditionId): string
    {
        $category = $categoryId ? Category::with('conditions')->find($categoryId) : null;
        $condition = $conditionId ? Condition::find($conditionId) : null;
        $prefix = ($category && $condition) ? $category->codePrefixFor($condition) : $condition?->code_prefix;

        return strtoupper($prefix ?: self::FALLBACK_PREFIX);
    }

    public static function next(Item $item): string
    {
        $prefix = self::prefixFor($item->primary_category_id, $item->condition_id);

        $last = DB::table('items')->where('code', 'like', $prefix . '-%')
            ->pluck('code')
            ->map(fn ($c) => (int) substr($c, strlen($prefix) + 1))
            ->max() ?? 0;

        return $prefix . '-' . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
