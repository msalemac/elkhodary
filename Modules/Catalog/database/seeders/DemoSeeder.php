<?php

namespace Modules\Catalog\Database\Seeders;

use Modules\Catalog\Models\Customer;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Models\NotifyRequest;
use Modules\Catalog\Support\Storefront;
use Illuminate\Database\Seeder;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemInspection;
use Modules\Catalog\Models\StorageLocation;
use Modules\Catalog\Models\Supplier;
use Modules\Catalog\Support\Inspection;
use Modules\Catalog\Support\ItemAttributes;
use Modules\Catalog\Support\VariantGenerator;
use Modules\System\Support\Demo;

/**
 * بيانات تجريبية: الكتالوج (بيتشغّل من demo:seed).
 * الأقسام والحالات والخصائص الأساسية من CatalogSeeder (حقيقية مش تجريبية).
 * الأصناف التجريبية (STEP 09): جنوط أستوكات واستيراد · كاوتش جديد · فلانشة بـ 3 نسخ · رينج بـ 4 نسخ · صواميل بوحدتين.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $sort = (int) Brand::max('sort_order');
        foreach ([
            ['Michelin', 'فرنسا'], ['Bridgestone', 'اليابان'], ['Pirelli', 'إيطاليا'], ['Continental', 'ألمانيا'],
            ['Hankook', 'كوريا'], ['Yokohama', 'اليابان'], ['BBS', 'ألمانيا'], ['OZ Racing', 'إيطاليا'],
            ['Enkei', 'اليابان'], ['Rays', 'اليابان'], ['Vossen', 'أمريكا'], ['Momo', 'إيطاليا'],
        ] as [$name, $country]) {
            Demo::firstOrCreate(Brand::class, ['slug' => \Modules\Catalog\Models\Category::makeSlug($name)], [
                'name' => $name, 'country' => $country, 'is_visible' => true, 'sort_order' => ++$sort,
            ]);
        }

        foreach ([
            ['A-01', 'رف الجنوط 1 — الصالة'], ['A-02', 'رف الجنوط 2 — الصالة'], ['B-01', 'رف الكاوتش — المخزن'],
            ['B-02', 'رف الكاوتش 2 — المخزن'], ['C-01', 'درج الإكسسوارات'], ['C-02', 'صندوق الصواميل'],
        ] as [$code, $name]) {
            Demo::firstOrCreate(StorageLocation::class, ['code' => $code], ['name' => $name, 'is_active' => true]);
        }

        $this->items();

        $this->customers();
    }

    private function cat(string $rootKey, ?string ...$path): ?Category
    {
        $node = Category::where('key', $rootKey)->first();
        foreach ($path as $name) {
            $node = $node ? Category::where('parent_id', $node->id)->whereIn('name', [$name, ...(CatalogSeeder::FORMER[$name] ?? [])])->first() : null;
        }

        return $node;
    }

    /** قيم الخصائص بالمفتاح — الاختيارات بالاسم ← id */
    private function values(array $byKey): array
    {
        $out = [];
        foreach ($byKey as $key => $value) {
            $attr = Attribute::with('options')->where('key', $key)->first();
            if (! $attr) {
                continue;
            }
            $out[$key] = $attr->hasOptions()
                ? $attr->options->first(fn ($o) => $o->value === (string) $value)?->id
                : $value;
        }

        return $out;
    }

    private function optionIds(string $key, array $values): array
    {
        $attr = Attribute::with('options')->where('key', $key)->first();

        return $attr ? $attr->options->whereIn('value', $values)->pluck('id')->all() : [];
    }

    private function item(?Category $category, string $conditionKey, ?string $brand, array $attrs, array $extra = [], array $variant = []): ?Item
    {
        $condition = Condition::where('key', $conditionKey)->first();
        if (! $category || ! $condition) {
            return null;
        }
        $values = $this->values($attrs);
        $brandModel = $brand ? Brand::where('name', $brand)->first() : null;

        /** @var Item $item */
        $item = Demo::create(Item::class, $extra + [
            'primary_category_id' => $category->id,
            'condition_id' => $condition->id,
            'brand_id' => $brandModel?->id,
            'title' => ItemAttributes::suggestTitle($category->id, $brandModel?->name, $values) ?: $category->name,
            'status' => 'available',
            'sale_mode' => 'single',
        ]);
        ItemAttributes::save($item, $values);
        if ($variant) {
            $item->ensureDefaultVariant()->update($variant);
        }
        $this->placeholderImage($item, crc32($item->code) % 3);
        if ($item->sale_mode === 'set_only') {
            $this->placeholderImage($item, (crc32($item->code) + 1) % 3);   // الأطقم: صورتين
        }

        return $item;
    }

    /** صورة تجريبية بسيطة (GD): دايرة جنط/كاوتش + الكود — من غير أي تحميل من النت */
    private function placeholderImage(Item $item, int $variant = 0): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }
        $w = 1200;
        $h = 900;
        $img = imagecreatetruecolor($w, $h);
        $bg = [[27, 42, 74], [40, 40, 46], [200, 16, 46]][$variant % 3];
        imagefill($img, 0, 0, imagecolorallocate($img, ...$bg));
        $dark = imagecolorallocate($img, 20, 20, 22);
        $metal = imagecolorallocate($img, 190, 194, 200);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefilledellipse($img, (int) ($w / 2), 400, 560, 560, $dark);
        imagefilledellipse($img, (int) ($w / 2), 400, 380, 380, $metal);
        imagefilledellipse($img, (int) ($w / 2), 400, 90, 90, $dark);
        for ($i = 0; $i < 5; $i++) {
            $a = deg2rad(72 * $i + 18 * $variant);
            imagefilledellipse($img, (int) ($w / 2 + cos($a) * 120), (int) (400 + sin($a) * 120), 34, 34, $dark);
        }
        // النص صغير وبيتكبّر (خط GD الافتراضي)
        $label = $item->code . '  DEMO';
        $small = imagecreatetruecolor(strlen($label) * 9 + 8, 20);
        imagefill($small, 0, 0, imagecolorallocate($small, ...$bg));
        imagestring($small, 5, 4, 2, $label, imagecolorallocate($small, 255, 255, 255));
        imagecopyresampled($img, $small, (int) (($w - imagesx($small) * 4) / 2), 740, 0, 0, imagesx($small) * 4, 80, imagesx($small), 20);
        imagerectangle($img, 0, 0, $w - 1, $h - 1, $white);

        $path = tempnam(sys_get_temp_dir(), 'demo') . '.jpg';
        imagejpeg($img, $path, 85);
        imagedestroy($img);
        imagedestroy($small);

        rescue(fn () => $item->addMedia($path)->usingName($item->code)->toMediaCollection('images'), report: false);
    }

    /** تقرير فحص تجريبي (بيتمسح مع الصنف — cascade) */
    private function inspect(?Item $item, array $data, array $treads = []): void
    {
        if (! $item) {
            return;
        }
        $insp = ItemInspection::create($data + ['item_id' => $item->id, 'skipped' => false]);
        foreach ($treads as $i => $mm) {
            $insp->wheels()->create(['position' => $i + 1, 'tread_mm' => $mm, 'tread_pct' => Inspection::pct($mm), 'tread_pct_is_manual' => false]);
        }
    }

    private function items(): void
    {
        $sup = [];
        foreach ([['الحاج سعيد للاستيراد', '01000000001'], ['مخازن النصر للكاوتش', '01000000002'], ['ورشة الأمانة للإكسسوارات', '01000000003']] as $i => [$name, $phone]) {
            $sup[$i] = Demo::create(Supplier::class, ['name' => $name, 'phone' => $phone, 'is_active' => true]);
        }
        $loc = fn (string $code) => StorageLocation::where('code', $code)->value('id');

        // جنوط أستوكات (طقم فريد — بيتباع كامل)
        $stock = $this->cat('rims', 'أستوكات');
        foreach ([
            ['BBS', 17, 7.5, '5x114.3', 45, 73.1, 'فضي', 'DEMO-R101'],
            ['OZ Racing', 18, 8, '5x112', 35, 66.6, 'أسود مطفي', 'DEMO-R102'],
            ['Enkei', 16, 7, '4x100', 40, 56.1, 'جن ميتال', 'DEMO-R103'],
        ] as [$brand, $d, $w, $pcd, $et, $cb, $color, $code]) {
            $rim = $this->item($stock, 'stock', $brand,
                ['rim_diameter' => $d, 'rim_width' => $w, 'pcd' => $pcd, 'offset' => $et, 'center_bore' => $cb, 'color' => $color, 'material' => 'ألومنيوم'],
                ['sale_mode' => 'set_only', 'set_size' => 4, 'warranty' => 'مفحوص — بتقرير فحص'],
                ['supplier_id' => $sup[0]->id, 'supplier_code' => $code, 'stock_qty' => 4, 'storage_location_id' => $loc('A-01')]);
            // 📋 تقرير فحص تجريبي (بنود حرة)
            $this->inspect($rim, ['overall_grade' => 'جيد جدًا', 'checks' => [
                ['label' => 'الاستدارة', 'value' => 'سليمة'], ['label' => 'اللحام', 'value' => 'من غير لحام'],
                ['label' => 'الوش والدهان', 'value' => 'خدش خفيف في فردة واحدة'],
            ]]);
        }

        // كاوتش استيراد بتقرير فحص (DOT + المداس لكل فردة)
        foreach ([
            ['Continental', 205, 55, 16, 'DEMO-T401', 35, 2023, [6.4, 6.4, 6.0, 6.0], 'ممتاز', []],
            ['Pirelli', 225, 45, 17, 'DEMO-T402', 18, 2022, [5.6, 5.6, 5.4, 5.4], 'جيد جدًا', ['رقعة من جوه']],
        ] as [$brand, $w, $r, $d, $code, $week, $year, $treads, $grade, $repairs]) {
            $tire = $this->item($this->cat('tires', 'استيراد'), 'import', $brand,
                ['tire_width' => $w, 'tire_ratio' => $r, 'tire_diameter' => $d, 'made_in' => 'ألمانيا'],
                ['sale_mode' => 'set_only', 'set_size' => 4],
                ['supplier_id' => $sup[1]->id, 'supplier_code' => $code, 'stock_qty' => 4, 'storage_location_id' => $loc('B-02')]);
            $this->inspect($tire, ['dot_week' => $week, 'dot_year' => $year, 'overall_grade' => $grade, 'repairs' => $repairs,
                'notes' => 'من غير تشققات · من غير انتفاخ'], $treads);
        }

        // جنوط استيراد
        $this->item($this->cat('rims', 'استيراد'), 'import', 'Rays',
            ['rim_diameter' => 18, 'rim_width' => 8.5, 'pcd' => '5x114.3', 'offset' => 38, 'color' => 'برونز', 'material' => 'مطروق (فورجد)'],
            ['sale_mode' => 'set_only', 'set_size' => 4],
            ['supplier_id' => $sup[0]->id, 'supplier_code' => 'DEMO-R201', 'stock_qty' => 4, 'storage_location_id' => $loc('A-02')]);

        // كاوتش جديد (بالقطعة)
        $tires = $this->cat('tires', 'جديد');
        foreach ([
            ['Michelin', 205, 55, 16, '91', 'V', 'Primacy 4', 8, 'DEMO-T301'],
            ['Bridgestone', 195, 65, 15, '91', 'H', 'Turanza T005', 12, 'DEMO-T302'],
            ['Hankook', 225, 45, 17, '94', 'W', 'Ventus Prime 4', 6, 'DEMO-T303'],
        ] as [$brand, $w, $r, $d, $load, $speed, $model, $qty, $code]) {
            $this->item($tires, 'new', $brand,
                ['tire_width' => $w, 'tire_ratio' => $r, 'tire_diameter' => $d, 'load_index' => $load, 'speed_index' => $speed, 'tire_model' => $model, 'made_in' => 'تايلاند'],
                ['warranty' => 'ضمان الوكيل ضد عيوب الصناعة'],
                ['supplier_id' => $sup[1]->id, 'supplier_code' => $code, 'stock_qty' => $qty, 'storage_location_id' => $loc('B-01')]);
        }

        // فلانشة طرد بـ 3 نسخ (السُمك)
        $flange = $this->item($this->cat('accessories', 'فلانشات', 'طرد'), 'new', null, ['pcd' => '5x114.3'], ['title' => 'فلانشة طرد 5x114.3', 'summary' => 'فلانشة ألومنيوم مع مسامير']);
        if ($flange) {
            VariantGenerator::generate($flange, ['thickness' => [15, 20, 25]]);
            foreach ($flange->variants()->with('axisValues')->get() as $i => $v) {
                $v->update(['supplier_id' => $sup[2]->id, 'supplier_code' => 'DEMO-F40' . ($i + 1), 'stock_qty' => [6, 8, 2][$i] ?? 0, 'storage_location_id' => $loc('C-01')]);
            }
        }

        // رينج سنتر بـ 4 نسخ: القطر الداخلي × الخامة
        $ring = $this->item($this->cat('accessories', 'رينجات'), 'new', null, [], ['title' => 'رينج سنتر 73.1']);
        if ($ring) {
            VariantGenerator::generate($ring, [
                'outer_diameter' => [73.1], 'inner_diameter' => [67.1, 66.1],
                'ring_material' => $this->optionIds('ring_material', ['بلاستيك', 'ألومنيوم']),
            ]);
            $ring->variants()->update(['stock_qty' => 20, 'storage_location_id' => $loc('C-01')]);
        }

        // صواميل بوحدتين (قطعة + طقم 20 + علبة 100) × مقاس السن
        $nuts = $this->item($this->cat('accessories', 'صواميل ومسامير'), 'new', null, [], ['title' => 'صامولة جنط مخروطي']);
        if ($nuts) {
            VariantGenerator::generate($nuts, [
                'thread' => $this->optionIds('thread', ['M12x1.5', 'M12x1.25']),
                'seat_type' => $this->optionIds('seat_type', ['مخروطي']),
            ]);
            $nuts->variants()->update(['stock_qty' => 200, 'storage_location_id' => $loc('C-02')]);
            $nuts->units()->create(['name' => 'طقم', 'factor' => 20, 'sellable' => true, 'purchasable' => false, 'sort_order' => 2]);
            $nuts->units()->create(['name' => 'علبة', 'factor' => 100, 'sellable' => true, 'purchasable' => true, 'sort_order' => 3]);
        }
    }

    /**
     * F-87: مجموعة "أصناف تجريبية" لوحدها (من صفحة البيانات التجريبية) — جنوط بمقاسات مختلفة (13 → 17) عشان فلتر المقاس،
     * وكاوتش جديد بأكتر من مقاس، وإكسسوارات. مستقلة: ما بتعتمدش على باقي البيانات التجريبية، وبتتمسح لوحدها.
     */
    public function extraItems(?\Illuminate\Console\Command $cmd = null): void
    {
        $n = 0;
        $rims = $this->cat('rims', 'جديد');
        foreach ([
            [13, 5.5, '4x100', 35, 'فضي'], [14, 6, '4x100', 38, 'أسود لامع'], [14, 6, '4x114.3', 40, 'جن ميتال'],
            [15, 6.5, '4x100', 40, 'فضي'], [15, 6.5, '5x114.3', 42, 'أسود مطفي'], [16, 7, '5x114.3', 45, 'فضي مكنة'],
            [17, 7.5, '5x112', 45, 'جن ميتال'],
        ] as [$d, $w, $pcd, $et, $color]) {
            $n += (int) (bool) $this->item($rims, 'new', null,
                ['rim_diameter' => $d, 'rim_width' => $w, 'pcd' => $pcd, 'offset' => $et, 'color' => $color, 'material' => 'ألومنيوم'],
                ['sale_mode' => 'set_only', 'set_size' => 4, 'warranty' => 'ضمان سنة ضد عيوب الصناعة', 'summary' => 'صنف تجريبي — بيتمسح مع البيانات التجريبية'],
                ['stock_qty' => 4, 'sale_price' => 1800 + $d * 250]);
        }
        $tires = $this->cat('tires', 'جديد');
        foreach ([[175, 70, 13, '82', 'T'], [185, 65, 14, '86', 'H'], [185, 60, 15, '84', 'H'], [195, 55, 15, '85', 'V'], [215, 55, 17, '94', 'W']] as [$w, $r, $d, $load, $speed]) {
            $n += (int) (bool) $this->item($tires, 'new', null,
                ['tire_width' => $w, 'tire_ratio' => $r, 'tire_diameter' => $d, 'load_index' => $load, 'speed_index' => $speed],
                ['warranty' => 'ضمان ضد عيوب الصناعة', 'summary' => 'صنف تجريبي — بيتمسح مع البيانات التجريبية'],
                ['stock_qty' => 8, 'sale_price' => 900 + $d * 120]);
        }
        foreach ([
            [['accessories', 'فلانشات', 'طرد'], ['pcd' => '4x100'], 'فلانشة طرد 4x100 (تجريبي)'],
            [['accessories', 'رينجات'], [], 'رينج سنتر 60.1 (تجريبي)'],
            [['accessories', 'صواميل ومسامير'], [], 'مسمار جنط M14x1.5 (تجريبي)'],
        ] as [$path, $attrs, $title]) {
            $n += (int) (bool) $this->item($this->cat(...$path), 'new', null, $attrs, ['title' => $title, 'summary' => 'صنف تجريبي'], ['stock_qty' => 20, 'sale_price' => 150]);
        }
        $cmd?->line("   {$n} صنف (جنوط 13 → 17 · كاوتش · إكسسوارات)");
    }

    /** 👥 عملاء واستفسارات وطلبات "بلّغني" تجريبية (STEP 18) — أرقام وهمية 0100000000x */
    private function customers(): void
    {
        $tires = Category::where('key', 'tires')->first();
        $item = Storefront::query()->latest('id')->first();
        $people = [['أحمد سمير', '01000000001', 'الإسماعيلية'], ['محمود علي', '01000000002', 'القاهرة'], ['كريم حسن', '01000000003', 'بورسعيد']];

        foreach ($people as $i => [$name, $phone, $gov]) {
            $c = Demo::firstOrCreate(Customer::class, ['phone' => $phone], ['name' => $name, 'governorate' => $gov, 'last_contact_at' => now()->subHours($i * 5)]);
            if ($i < 2) {
                Demo::create(Inquiry::class, [
                    'customer_id' => $c->id, 'item_id' => $i === 0 ? $item?->id : null, 'name' => $name, 'phone' => $phone, 'governorate' => $gov,
                    'subject' => $i === 0 && $item ? $item->title . ' (' . $item->code . ')' : 'طقم جنوط 17 لإلنترا',
                    'status' => $i === 0 ? 'new' : 'contacted', 'contacted_at' => $i === 0 ? null : now()->subHour(), 'source' => 'callback',
                ]);
            }
            if ($i === 2) {   // رسالة من صفحة تواصل معنا (STEP 19)
                Demo::create(Inquiry::class, [
                    'customer_id' => $c->id, 'name' => $name, 'phone' => $phone, 'governorate' => $gov, 'source' => 'contact',
                    'subject' => 'شحن لبورسعيد', 'message' => 'عايز أعرف تكلفة شحن طقم كاوتش لبورسعيد ومدته.', 'status' => 'new',
                ]);
            }
            if ($i === 2 && $tires) {
                Demo::create(NotifyRequest::class, [
                    'customer_id' => $c->id, 'category_id' => $tires->id, 'filters' => ['tire_width' => '205', 'tire_ratio' => '55', 'tire_diameter' => '16'],
                    'name' => $name, 'phone' => $phone, 'governorate' => $gov, 'expires_at' => now()->addDays(NotifyRequest::DAYS),
                ]);
            }
        }
    }
}
