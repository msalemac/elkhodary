<?php

namespace Modules\Catalog\Support;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Collection;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemAttributeValue;

/**
 * خصائص الصنف حسب قسمه (باني الخصائص):
 *  - fields(): خانات الفورم (attrs.{key}) — الإجباري، الوحدة، الشرح ⓘ attr.{key}
 *  - load()/save(): من/إلى item_attribute_values
 *  - suggestTitle(): اسم مقترح من القسم + الماركة + الخصائص اللي "في العنوان"
 */
final class ItemAttributes
{
    /** خصائص القسم (المشتركة، أو محاور النسخ) */
    public static function forCategory(?int $categoryId, ?bool $variantAxis = false): Collection
    {
        $category = $categoryId ? Category::with(['catalogAttributes.options', 'parent'])->find($categoryId) : null;
        if (! $category) {
            return collect();
        }

        return $category->effectiveAttributes()
            ->when($variantAxis !== null, fn ($c) => $c->filter(fn (Attribute $a) => (bool) $a->pivot->is_variant_axis === $variantAxis))
            ->sortBy(fn (Attribute $a) => [$a->pivot->sort_order, $a->sort_order])
            ->values();
    }

    public static function fields(?int $categoryId, bool $requiredOnly = false): array
    {
        $fields = [];
        foreach (self::forCategory($categoryId, false) as $attr) {
            if ($requiredOnly && ! $attr->pivot->is_required) {
                continue;
            }
            $fields[] = self::field($attr, 'attrs.' . $attr->key, (bool) $attr->pivot->is_required);
        }

        return $fields;
    }

    public static function field(Attribute $attr, string $name, bool $required = false)
    {
        $field = match ($attr->type) {
            'number' => TextInput::make($name)->numeric()
                ->step($attr->decimals ? 1 / (10 ** $attr->decimals) : 1)
                ->suffix($attr->unit),
            'select' => Select::make($name)->native(false)->searchable()
                ->options($attr->options->mapWithKeys(fn ($o) => [$o->id => $o->display()])->all()),
            'multiselect' => Select::make($name)->multiple()->native(false)
                ->options($attr->options->mapWithKeys(fn ($o) => [$o->id => $o->display()])->all()),
            'boolean' => Toggle::make($name)->inline(false),
            default => TextInput::make($name)->maxLength(300)->suffix($attr->unit),
        };

        $field->label($attr->name)->required($required && $attr->type !== 'boolean');
        if ($attr->help_text) {
            $field->helperText($attr->help_text);
        }

        return $field->withHelp('attr.' . $attr->key);
    }

    /** قيم الصنف ← [key => value] للفورم */
    public static function load(Item $item): array
    {
        $out = [];
        foreach ($item->attributeValues()->with('attribute')->get() as $v) {
            $a = $v->attribute;
            if (! $a) {
                continue;
            }
            $out[$a->key] = match ($a->type) {
                'number' => $v->value_number !== null ? (float) $v->value_number : null,
                'select' => $v->option_id,
                'multiselect' => array_values(array_filter(array_merge((array) ($out[$a->key] ?? []), [$v->option_id]))),
                'boolean' => (bool) $v->value_number,
                default => $v->value_text,
            };
        }

        return $out;
    }

    /** حفظ قيم الفورم (بس خصائص القسم الحالي — القديم اللي مش تبع القسم بيتمسح) */
    public static function save(Item $item, array $values): void
    {
        $attrs = self::forCategory($item->primary_category_id, false)->keyBy('key');
        $item->attributeValues()->delete();

        foreach ($attrs as $key => $attr) {
            $value = $values[$key] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $rows = match ($attr->type) {
                'number' => [['value_number' => (float) $value]],
                'select' => [['option_id' => (int) $value]],
                'multiselect' => array_map(fn ($id) => ['option_id' => (int) $id], (array) $value),
                'boolean' => [['value_number' => $value ? 1 : 0]],
                default => [['value_text' => trim((string) $value)]],
            };
            foreach ($rows as $row) {
                ItemAttributeValue::create($row + ['item_id' => $item->id, 'attribute_id' => $attr->id]);
            }
        }
    }

    public static function formatNumber($value, ?Attribute $attr): string
    {
        $n = (float) $value;
        $decimals = $attr?->decimals ?? 0;
        $s = number_format($n, max($decimals, 0), '.', '');
        if (str_contains($s, '.')) {   // FIX-94: الأصفار بتتشال من الكسور بس — كانت بتشيلها من الرقم الصحيح (60 ← 6 · ET30 ← 3)
            $s = rtrim(rtrim($s, '0'), '.');
        }

        return $s === '' ? '0' : $s;
    }

    /** "جنط BBS 17 بوصة 5x114.3" — من القسم والماركة والخصائص اللي "في العنوان" */
    public static function suggestTitle(?int $categoryId, ?string $brandName, array $values): string
    {
        $category = $categoryId ? Category::find($categoryId) : null;
        $root = $category ? (collect($category->ancestors())->first() ?? $category) : null;
        $noun = match ($root?->key) {
            'rims' => 'جنط',
            'tires' => 'كاوتش',
            default => $category?->name,
        };

        $parts = array_filter([$noun, $brandName]);
        $attrs = self::forCategory($categoryId, null);

        // مقاس الكاوتش بالشكل المعروف 205/55 R16
        $w = $values['tire_width'] ?? null;
        $r = $values['tire_ratio'] ?? null;
        $d = $values['tire_diameter'] ?? null;
        $skip = [];
        if ($w && $r && $d) {
            $parts[] = self::formatNumber($w, null) . '/' . self::formatNumber($r, null) . ' R' . self::formatNumber($d, null);
            $skip = ['tire_width', 'tire_ratio', 'tire_diameter'];
        }

        foreach ($attrs as $attr) {
            if (! $attr->show_in_title || in_array($attr->key, $skip, true) || $attr->pivot->is_variant_axis) {
                continue;
            }
            $value = $values[$attr->key] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $parts[] = match ($attr->type) {
                'number' => self::formatNumber($value, $attr) . ($attr->unit ? ' ' . $attr->unit : ''),
                'select' => optional($attr->options->firstWhere('id', (int) $value))->display(),
                'multiselect' => $attr->options->whereIn('id', (array) $value)->map->display()->implode(' / '),
                'boolean' => $value ? $attr->name : null,
                default => (string) $value,
            };
        }

        return trim(implode(' ', array_filter($parts)));
    }
}
