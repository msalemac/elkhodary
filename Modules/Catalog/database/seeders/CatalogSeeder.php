<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;

/**
 * البداية حسب docs/01 §7: الأقسام · الحالات وبادئات الكود · الخصائص وربطها بالأقسام.
 * آمن تشغّله أكتر من مرة: بيضيف الناقص بس، وعمره ما بيغيّر حاجة اتعدّلت من اللوحة.
 *   php artisan db:seed --class="Modules\Catalog\Database\Seeders\CatalogSeeder"
 */
class CatalogSeeder extends Seeder
{
    /** FIX-79: أسماء قديمة لنفس القسم (عشان ما يتعملش قسم مكرر على قاعدة فيها الاسم القديم) */
    public const FORMER = ['رينجات' => ['رينجات (دبل)']];

    public function run(): void
    {
        $conditions = $this->conditions();
        $attrs = $this->attributes();
        $this->categories($conditions, $attrs);

        Category::rebuildTree();
        $this->command?->info('✔ الكتالوج: ' . Category::count() . ' قسم · ' . Condition::count() . ' حالة · ' . Attribute::count() . ' خاصية');
    }

    /** @return array<string, Condition> */
    private function conditions(): array
    {
        $rows = [
            // key => [الاسم, اللون, طقم فريد, البادئة, تقرير فحص]
            'new' => ['جديد', '#16A34A', false, 'N', false],
            'import' => ['استيراد', '#2563EB', true, 'I', true],
            'stock' => ['أستوكات', '#D97706', true, 'ST', true],
            'iron' => ['حديد', '#6B7280', true, 'SR', false],
        ];

        $out = [];
        $sort = 0;
        foreach ($rows as $key => [$name, $color, $unique, $prefix, $inspection]) {
            $c = Condition::firstOrNew(['key' => $key]);
            if (! $c->exists) {
                $c->fill([
                    'name' => $name, 'color' => $color, 'is_unique_set' => $unique,
                    'code_prefix' => $prefix, 'inspection_enabled' => $inspection, 'sort_order' => ++$sort,
                ]);
                $c->is_system = true;
                $c->save();
            }
            $out[$key] = $c;
        }

        return $out;
    }

    /** @return array<string, Attribute> */
    private function attributes(): array
    {
        $rows = [
            // key => [الاسم, النوع, الوحدة, الكسور, شكل الفلتر, في الكارت, في العنوان, اختيارات]
            'rim_diameter' => ['القطر', 'number', 'بوصة', 0, 'chips', true, true, []],
            'rim_width' => ['العرض', 'number', 'J', 1, 'chips', false, false, []],
            'pcd' => ['PCD (الأبعاد)', 'select', null, 0, 'list', true, true,
                ['4x98', '4x100', '4x108', '4x114.3', '5x100', '5x108', '5x110', '5x112', '5x114.3', '5x120', '5x127', '5x130', '5x139.7', '6x114.3', '6x139.7']],
            'offset' => ['الأوفست (ET)', 'number', 'مم', 0, 'range', false, false, []],
            'center_bore' => ['السنتر (CB)', 'number', 'مم', 1, 'list', false, false, []],
            'color' => ['اللون', 'select', null, 0, 'chips', false, false, ['فضي', 'أسود', 'أسود مطفي', 'جن ميتال', 'برونز', 'كروم', 'أبيض', 'مشكّل']],
            'material' => ['المادة', 'select', null, 0, 'chips', false, false, ['ألومنيوم', 'حديد', 'مطروق (فورجد)']],

            'tire_width' => ['عرض الكاوتش', 'number', 'مم', 0, 'chips', true, true, []],
            'tire_ratio' => ['النسبة (الارتفاع)', 'number', '%', 0, 'chips', true, true, []],
            'tire_diameter' => ['قطر الكاوتش', 'number', 'بوصة', 0, 'chips', true, true, []],
            'load_index' => ['مؤشر الحمل', 'text', null, 0, 'list', false, false, []],
            'speed_index' => ['مؤشر السرعة', 'select', null, 0, 'chips', false, false, ['L', 'M', 'N', 'P', 'Q', 'R', 'S', 'T', 'H', 'V', 'W', 'Y', 'Z']],
            'tire_model' => ['الموديل', 'text', null, 0, 'list', false, true, []],
            'made_in' => ['بلد الصنع', 'text', null, 0, 'list', false, false, []],

            'pcd_from' => ['من PCD', 'select', null, 0, 'list', true, true, []],   // نفس اختيارات PCD
            'pcd_to' => ['إلى PCD', 'select', null, 0, 'list', true, true, []],
            'thickness' => ['السُمك', 'number', 'مم', 0, 'chips', true, true, []],
            'outer_diameter' => ['القطر الخارجي', 'number', 'مم', 1, 'list', true, true, []],
            'inner_diameter' => ['القطر الداخلي', 'number', 'مم', 1, 'list', true, true, []],
            'ring_material' => ['خامة الرينج', 'select', null, 0, 'chips', false, true, ['بلاستيك', 'ألومنيوم']],
            'thread' => ['مقاس السن', 'select', null, 0, 'chips', true, true, ['M12x1.25', 'M12x1.5', 'M14x1.5', 'M14x1.25', '1/2-20']],
            'seat_type' => ['شكل القاعدة', 'select', null, 0, 'chips', false, false, ['مخروطي', 'كروي', 'مسطّح']],
        ];

        $pcdOptions = $rows['pcd'][7];
        $rows['pcd_from'][7] = $pcdOptions;
        $rows['pcd_to'][7] = $pcdOptions;

        $out = [];
        $sort = 0;
        foreach ($rows as $key => [$name, $type, $unit, $decimals, $style, $card, $title, $options]) {
            $a = Attribute::firstOrNew(['key' => $key]);
            if (! $a->exists) {
                $a->fill([
                    'name' => $name, 'type' => $type, 'unit' => $unit, 'decimals' => $decimals,
                    'filter_style' => $type === 'number' && $style === 'range' ? 'range' : $style,
                    'show_in_card' => $card, 'show_in_title' => $title, 'sort_order' => ++$sort,
                ])->save();
                foreach ($options as $i => $value) {
                    $a->options()->create(['value' => $value, 'sort_order' => $i + 1]);
                }
            }
            $out[$key] = $a;
        }

        return $out;
    }

    private function categories(array $cond, array $attr): void
    {
        // [key, الاسم, الأيقونة, الحالات (key => بادئة خاصة), الخصائص (key => [إجباري, نسخ]), الأقسام الفرعية]
        $tree = [
            ['tires', 'كاوتش', 'tire', ['new' => 'NT', 'import' => 'TI'], [
                'tire_width' => [true, false], 'tire_ratio' => [true, false], 'tire_diameter' => [true, false],
                'load_index' => [false, false], 'speed_index' => [false, false], 'tire_model' => [false, false], 'made_in' => [false, false],
            ], [
                [null, 'جديد', null, [], [], []],
                [null, 'استيراد', null, [], [], []],
            ]],
            ['rims', 'جنوط', 'circle-dashed', ['new' => 'NR', 'import' => 'IR', 'stock' => 'ST', 'iron' => 'SR'], [
                'rim_diameter' => [true, false], 'pcd' => [true, false], 'rim_width' => [false, false],
                'offset' => [false, false], 'center_bore' => [false, false], 'color' => [false, false], 'material' => [false, false],
            ], [
                [null, 'جديد', null, [], [], []],
                [null, 'استيراد', null, [], [], []],
                [null, 'أستوكات', null, [], [], []],
                [null, 'حديد', null, [], [], []],
            ]],
            ['accessories', 'إكسسوارات', 'wrench', ['new' => 'AC'], [], [
                [null, 'فلانشات', null, [], ['thickness' => [true, true]], [
                    [null, 'تغيير أبعاد', null, [], ['pcd_from' => [true, false], 'pcd_to' => [true, false]], []],
                    [null, 'طرد', null, [], ['pcd' => [true, false]], []],
                ]],
                [null, 'رينجات', null, [], ['outer_diameter' => [true, true], 'inner_diameter' => [true, true], 'ring_material' => [false, true]], []],
                [null, 'طبب', null, [], ['rim_diameter' => [false, false]], []],
                [null, 'صواميل ومسامير', null, [], ['thread' => [true, true], 'seat_type' => [false, true]], []],
            ]],
        ];

        $sort = 0;
        foreach ($tree as $node) {
            $this->node($node, null, ++$sort, $cond, $attr);
        }
    }

    private function node(array $node, ?Category $parent, int $sort, array $cond, array $attr): void
    {
        [$key, $name, $icon, $conditions, $attributes, $children] = $node;

        $query = $key ? Category::where('key', $key) : Category::where('parent_id', $parent?->id)->whereIn('name', [$name, ...(self::FORMER[$name] ?? [])]);
        $category = $query->first();

        if (! $category) {
            $category = new Category([
                'parent_id' => $parent?->id, 'name' => $name, 'icon' => $icon, 'is_visible' => true, 'sort_order' => $sort,
                // الجذور بالإنجليزي (/tires /rims /accessories — docs/01 §19)، والفرعي: أبوه + اسمه
                'slug' => $key ?: $parent->slug . '-' . Category::makeSlug($name),
            ]);
            $category->key = $key;
            $category->save();

            foreach ($conditions as $condKey => $prefix) {
                $category->conditions()->attach($cond[$condKey]->id, ['code_prefix' => $prefix]);
            }
            $i = 0;
            foreach ($attributes as $attrKey => [$required, $axis]) {
                $category->catalogAttributes()->attach($attr[$attrKey]->id, [
                    'is_required' => $required, 'is_variant_axis' => $axis, 'sort_order' => ++$i,
                ]);
            }
        }

        $childSort = 0;
        foreach ($children as $child) {
            $this->node($child, $category, ++$childSort, $cond, $attr);
        }
    }
}
