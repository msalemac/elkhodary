<?php

namespace Modules\Catalog\Support;

use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemVariant;
use Modules\Catalog\Models\VariantAttributeValue;

/**
 * توليد النسخ: محاور النسخ (خصائص "بتعمل نسخ") × القيم المختارة = كل التركيبات.
 * التركيبة الموجودة ما بتتكررش · أول مرة: النسخة الافتراضية بتاخد أول تركيبة.
 */
final class VariantGenerator
{
    /**
     * @param  array<string, array>  $selected  [attribute_key => [values…]] (option ids أو أرقام/نصوص)
     * @return int عدد النسخ الجديدة
     */
    public static function generate(Item $item, array $selected): int
    {
        $axes = ItemAttributes::forCategory($item->primary_category_id, true)->keyBy('key');
        $lists = [];
        foreach ($axes as $key => $attr) {
            $values = array_values(array_unique(array_filter((array) ($selected[$key] ?? []), fn ($v) => $v !== null && $v !== '')));
            if ($values) {
                $lists[$key] = $values;
            }
        }
        if (! $lists) {
            return 0;
        }

        $combos = [[]];
        foreach ($lists as $key => $values) {
            $next = [];
            foreach ($combos as $combo) {
                foreach ($values as $v) {
                    $next[] = $combo + [$key => $v];
                }
            }
            $combos = $next;
        }

        $existing = $item->variants()->with('axisValues')->get();
        $signature = fn (array $combo) => collect($combo)->map(fn ($v, $k) => $k . '=' . $v)->sort()->implode('|');
        $have = $existing->mapWithKeys(fn (ItemVariant $v) => [
            $v->axisValues->mapWithKeys(fn ($av) => [
                $axes->firstWhere('id', $av->attribute_id)?->key ?? $av->attribute_id => $av->option_id ?? ($av->value_number !== null ? (float) $av->value_number + 0 : $av->value_text),
            ])->map(fn ($v, $k) => $k . '=' . $v)->sort()->implode('|') => true,
        ])->all();

        $default = $existing->firstWhere('is_default', true);
        $defaultFree = $default && $default->axisValues->isEmpty();
        $n = $existing->count();
        $created = 0;

        foreach ($combos as $combo) {
            $norm = collect($combo)->map(fn ($v, $k) => $axes[$k]->type === 'number' ? (float) $v + 0 : $v)->all();
            if (isset($have[$signature($norm)])) {
                continue;
            }

            if ($defaultFree) {
                $variant = $default;          // أول تركيبة على النسخة الافتراضية
                $defaultFree = false;
            } else {
                $variant = $item->variants()->create([
                    'sku' => $item->code . '-' . (++$n),
                    'is_default' => false, 'is_visible' => true, 'sort_order' => $n, 'is_training' => (bool) $item->is_training,
                ]);
                $created++;
            }

            foreach ($norm as $key => $value) {
                /** @var Attribute $attr */
                $attr = $axes[$key];
                VariantAttributeValue::updateOrCreate(
                    ['variant_id' => $variant->id, 'attribute_id' => $attr->id],
                    match ($attr->type) {
                        'select', 'multiselect' => ['option_id' => (int) $value, 'value_number' => null, 'value_text' => null],
                        'number' => ['value_number' => (float) $value, 'option_id' => null, 'value_text' => null],
                        default => ['value_text' => (string) $value, 'option_id' => null, 'value_number' => null],
                    },
                );
            }
        }

        $item->forceFill(['has_variants' => $item->variants()->count() > 1 || $item->variants()->whereHas('axisValues')->exists()])->saveQuietly();

        return $created;
    }
}
