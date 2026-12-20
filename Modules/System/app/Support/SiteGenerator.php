<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Models\MenuItem;
use Modules\Content\Models\Page;
use Modules\Content\Support\HomeGrid;

/**
 * W-1: "توليد الموقع" — بيبني الهيكل من الإعدادات الحالية (المديولات الشغالة + الأقسام الظاهرة):
 * القوايم · الصفحات الأساسية · الأقسام والماركات (من المعالج) · رئيسية مسودة.
 * القاعدة: اللي فيه بيانات ما بيتلمسش (القوايم بتتبني لو فاضية، أو لو اخترت "ابنيها من جديد").
 * نسخة احتياطية قبل أي كتابة ← restore() بيرجّع القوايم وظهور الأقسام ويمسح اللي اتعمل جديد.
 *
 * $opt: rebuild_menus (bool) · pages (bool=true) · home (bool=true)
 *       categories: ['visible' => [ids] | null, 'new' => [['name' => …, 'parent_id' => id|null]]] · brands: [names]
 */
class SiteGenerator
{
    public const BACKUP_DIR = 'storage/app/generate-backups';

    /** إعدادات لسه ما اتحفظتش (المعالج بيعرض الخطة قبل الحفظ): ['fleet.enabled' => true, …] + الأقسام الظاهرة */
    private static array $override = [];

    private static ?array $visible = null;

    /** [slug => [العنوان، الأيقونة، المحتوى]] — نفس صفحات ContentSeeder (مسودة لحد ما تتراجع) */
    private const PAGES = [
        'من-نحن' => ['من نحن', 'info', '<h2>الخضري بتاع الزوايا</h2><p>اكتب هنا نبذة عن المركز.</p>'],
        'الضمان-والاستبدال' => ['الضمان والاستبدال', 'shield-check', '<p>اكتب هنا شروط الضمان والاستبدال.</p>'],
        'سياسة-الخصوصية' => ['سياسة الخصوصية', 'lock', '<p>بياناتك (الاسم والتليفون) بنستخدمها للتواصل معاك بس، ومش بنشاركها مع حد.</p>'],
        'الشروط-والأحكام' => ['الشروط والأحكام', 'scroll', '<p>اكتب هنا الشروط والأحكام.</p>'],
        'الشحن-والتوصيل' => ['الشحن والتوصيل', 'truck', '<p>اكتب هنا طريقة الشحن ومصاريفه ومدته.</p>'],
    ];

    // ── الإعدادات (من الجدول مباشرة عشان الشغل يمشي حتى لو مديول مقفول)
    public static function setting(string $group, string $name, mixed $default = null): mixed
    {
        $p = DB::table('settings')->where('group', $group)->where('name', $name)->value('payload');

        return $p === null ? $default : json_decode($p, true);
    }

    private static function on(string $group, string $name = 'enabled'): bool
    {
        return (bool) (self::$override["{$group}.{$name}"] ?? self::setting($group, $name, false));
    }

    private static function prepare(array $opt): array
    {
        self::$override = $opt['settings'] ?? [];
        self::$visible = isset($opt['categories']['visible']) ? array_map('intval', $opt['categories']['visible']) : null;

        return $opt + ['rebuild_menus' => false, 'pages' => true, 'home' => true, 'categories' => [], 'brands' => []];
    }

    private static function visibleRoots()
    {
        return Category::query()->whereNull('parent_id')
            ->when(self::$visible !== null, fn ($q) => $q->whereIn('id', self::$visible), fn ($q) => $q->where('is_visible', true));
    }

    /** القايمة: [[الاسم، الأيقونة، رابط أو page:slug]] */
    public static function headerItems(): array
    {
        $items = [['الرئيسية', null, '/']];
        if (self::on('fitment', 'finder_enabled')) {
            $items[] = ['اختار لعربيتك', null, '/fitment'];
        }
        foreach (self::visibleRoots()->orderBy('sort_order')->limit(3)->get() as $c) {
            $items[] = [$c->name, null, '/' . $c->slug];
        }
        $items[] = ['الخدمات', null, '/services'];
        if (count($items) < 6) {
            $items[] = ['شغلنا', null, '/our-work'];
        }
        $items[] = ['تواصل معنا', null, '/contact'];

        return $items;   // FIX-67: من غير أيقونات وبحد 7 عشان الهيدر ما يتقصش
    }

    public static function footerItems(): array
    {
        return array_values(array_filter([
            ['خدماتنا', 'wrench', '/services'],
            \Modules\Catalog\Models\Offer::query()->exists() ? ['العروض والخصومات', 'percent', '/offers'] : null,   // O-1
            self::on('booking') ? ['احجز ميعاد', 'calendar-check', '/booking'] : null,
            ['الأسئلة الشائعة', 'question', '/faq'],
            self::on('fitment', 'tools_enabled') ? ['حاسبة المقاسات', 'calculator', '/fitment/calculator'] : null,
            ['من نحن', 'info', 'page:من-نحن'],
            self::on('trade_in') ? ['بيع طقمك القديم', 'arrows-clockwise', '/sell-your-set'] : null,
            self::on('fleet') ? ['الشركات والأساطيل', 'truck', '/fleet'] : null,
            ['طرق الدفع والتقسيط', 'credit-card', '/payments'],
            ['الضمان والاستبدال', 'shield-check', 'page:الضمان-والاستبدال'],
            ['الشروط والأحكام', 'scroll', 'page:الشروط-والأحكام'],
            ['الشحن والتوصيل', 'truck', 'page:الشحن-والتوصيل'],
            ['سياسة الخصوصية', 'lock', 'page:سياسة-الخصوصية'],
            ['تواصل معنا', 'phone', '/contact'],
        ]));
    }

    /** اللي هيتعمل (للعرض قبل التنفيذ): [['do'|'skip', النص]] */
    public static function plan(array $opt = []): array
    {
        $opt = self::prepare($opt);
        $out = [];
        if (! Category::query()->exists()) {
            $out[] = ['do', 'الكتالوج الأساسي: كاوتش · جنوط · إكسسوارات بالأقسام الفرعية والخصائص والحالات'];
        }
        if (isset($opt['categories']['visible'])) {
            $out[] = ['do', 'ظهور الأقسام: ' . count($opt['categories']['visible']) . ' ظاهر في الموقع، والباقي مستخبي'];
        }
        foreach ($opt['categories']['new'] ?? [] as $c) {
            $out[] = Category::query()->where('parent_id', $c['parent_id'] ?? null)->where('name', $c['name'])->exists()
                ? ['skip', "قسم \"{$c['name']}\" موجود"] : ['do', "قسم جديد: {$c['name']}"];
        }
        foreach ($opt['brands'] as $b) {
            $out[] = Brand::query()->where('name', $b)->exists() ? ['skip', "ماركة \"{$b}\" موجودة"] : ['do', "ماركة جديدة: {$b}"];
        }
        foreach (['header' => 'قايمة الهيدر', 'footer' => 'روابط الفوتر'] as $menu => $label) {
            $n = MenuItem::query()->where('menu', $menu)->count();
            $count = count($menu === 'header' ? self::headerItems() : self::footerItems());
            $more = $menu === 'header' && ! Category::query()->exists() ? ' + الأقسام' : '';
            $out[] = $n && ! $opt['rebuild_menus'] ? ['skip', "{$label}: فيها {$n} رابط — ما اتلمستش"] : ['do', "{$label}: {$count} رابط{$more} من المديولات الشغالة" . ($n ? ' (بدل الحالية)' : '')];
        }
        if ($opt['pages']) {
            $missing = array_diff(array_keys(self::PAGES), Page::query()->pluck('slug')->all());
            $out[] = $missing ? ['do', 'صفحات (مسودة): ' . implode(' · ', array_map(fn ($s) => self::PAGES[$s][0], $missing))] : ['skip', 'الصفحات الأساسية موجودة'];
        }
        if ($opt['home']) {
            $out[] = ['do', HomeLayout::query()->where('is_published', true)->exists()
                ? 'رئيسية جديدة كمسودة (' . count(self::homeRows()) . ' قسم) — المنشورة ما بتتلمسش'
                : 'رئيسية جديدة (' . count(self::homeRows()) . ' قسم) — وبتتنشر لأن مفيش رئيسية منشورة'];
        }

        return $out;
    }

    /** التنفيذ: ['backup' => path, 'layout' => HomeLayout|null, 'log' => plan] */
    public static function run(array $opt = []): array
    {
        $log = self::plan($opt);
        $opt = self::prepare($opt);
        $created = ['pages' => [], 'categories' => [], 'brands' => [], 'layouts' => []];
        $backup = self::backup();

        if (! Category::query()->exists()) {
            Artisan::call('db:seed', ['--class' => 'Modules\Catalog\Database\Seeders\CatalogSeeder', '--force' => true]);
        }
        $layout = DB::transaction(function () use ($opt, &$created) {
            if (isset($opt['categories']['visible'])) {
                $ids = array_map('intval', $opt['categories']['visible']);
                Category::query()->update(['is_visible' => false]);
                Category::query()->whereIn('id', $ids)->update(['is_visible' => true]);
            }
            foreach ($opt['categories']['new'] ?? [] as $c) {
                $parent = ($c['parent_id'] ?? null) ? Category::find($c['parent_id']) : null;
                if (filled($c['name'] ?? null) && ! Category::query()->where('parent_id', $parent?->id)->where('name', $c['name'])->exists()) {
                    $created['categories'][] = Category::create(['parent_id' => $parent?->id, 'name' => $c['name'], 'is_visible' => true,
                        'slug' => ($parent ? $parent->slug . '-' : '') . Category::makeSlug($c['name']), 'icon' => $parent?->icon])->id;
                }
            }
            foreach (array_filter(array_map('trim', $opt['brands'])) as $b) {
                if (! Brand::query()->where('name', $b)->exists()) {
                    $created['brands'][] = Brand::create(['name' => $b, 'is_visible' => true])->id;
                }
            }
            if ($opt['pages']) {
                foreach (self::PAGES as $slug => [$title, , $content]) {
                    if (! Page::query()->where('slug', $slug)->exists()) {
                        $created['pages'][] = Page::create(['slug' => $slug, 'title' => $title, 'content' => $content, 'is_published' => false])->id;
                    }
                }
            }
            foreach (['header' => self::headerItems(), 'footer' => self::footerItems()] as $menu => $items) {
                if (MenuItem::query()->where('menu', $menu)->exists() && ! $opt['rebuild_menus']) {
                    continue;
                }
                MenuItem::query()->where('menu', $menu)->delete();
                $pages = Page::query()->pluck('id', 'slug');
                foreach ($items as $i => [$label, $icon, $target]) {
                    $pageId = str_starts_with($target, 'page:') ? ($pages[substr($target, 5)] ?? null) : null;
                    if (str_starts_with($target, 'page:') && ! $pageId) {
                        continue;
                    }
                    MenuItem::create(['menu' => $menu, 'label' => $label, 'icon' => $icon, 'type' => $pageId ? 'page' : 'url', 'page_id' => $pageId,
                        'url' => $pageId ? null : $target, 'new_tab' => false, 'is_visible' => true, 'sort' => $i + 1]);
                }
            }

            return $opt['home'] ? self::homeDraft() : null;
        });
        if ($created['categories']) {
            Category::rebuildTree();
        }
        $created['layouts'] = $layout ? [$layout->id] : [];
        self::saveBackup($backup, ['created' => $created]);
        DB::table('settings')->updateOrInsert(['group' => 'setup', 'name' => 'generated_at'], ['payload' => json_encode(now()->toDateTimeString()), 'locked' => false]);
        rescue(fn () => Artisan::call('optimize:clear'), null, false);

        return ['backup' => $backup, 'layout' => $layout, 'log' => $log];
    }

    private static function backup(): string
    {
        $path = self::BACKUP_DIR . '/generate-' . now()->format('Ymd-His-v') . '.json';
        File::ensureDirectoryExists(base_path(self::BACKUP_DIR));
        self::saveBackup($path, [
            'menu_items' => DB::table('menu_items')->whereIn('menu', ['header', 'footer'])->get()->map(fn ($r) => (array) $r)->all(),
            'categories' => DB::table('categories')->get(['id', 'is_visible'])->map(fn ($r) => (array) $r)->all(),
            'created' => [],
        ]);

        return $path;
    }

    private static function saveBackup(string $path, array $merge): void
    {
        $data = is_file(base_path($path)) ? json_decode((string) file_get_contents(base_path($path)), true) : [];
        File::put(base_path($path), json_encode(array_merge($data ?: [], $merge), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    /** رجوع: القوايم وظهور الأقسام زي ما كانوا، ويمسح اللي اتعمل جديد (لو مش مستخدم) */
    public static function restore(string $file): array
    {
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (! is_array($data) || ! isset($data['menu_items'], $data['categories'])) {
            throw new \InvalidArgumentException("الملف مش موجود أو مش نسخة احتياطية لتوليد الموقع: {$file}");
        }
        $kept = [];
        DB::transaction(function () use ($data, &$kept) {
            DB::table('menu_items')->whereIn('menu', ['header', 'footer'])->delete();
            foreach (array_chunk($data['menu_items'], 100) as $chunk) {
                DB::table('menu_items')->insert($chunk);
            }
            foreach ($data['categories'] as $c) {
                DB::table('categories')->where('id', $c['id'])->update(['is_visible' => $c['is_visible']]);
            }
            $c = $data['created'] ?? [];
            HomeLayout::query()->whereIn('id', $c['layouts'] ?? [])->where('is_published', false)->get()->each->delete();
            foreach (Page::query()->whereIn('id', $c['pages'] ?? [])->get() as $p) {
                $p->is_published ? $kept[] = "صفحة {$p->title} (اتنشرت)" : $p->delete();
            }
            foreach (Brand::query()->whereIn('id', $c['brands'] ?? [])->get() as $b) {
                DB::table('items')->where('brand_id', $b->id)->exists() ? $kept[] = "ماركة {$b->name} (عليها أصناف)" : $b->delete();
            }
            foreach (Category::query()->whereIn('id', $c['categories'] ?? [])->get() as $cat) {
                DB::table('items')->where('primary_category_id', $cat->id)->exists() ? $kept[] = "قسم {$cat->name} (عليه أصناف)" : $cat->delete();
            }
        });
        rescue(fn () => Artisan::call('optimize:clear'), null, false);

        return $kept;
    }

    /** الرئيسية حسب المديولات الشغالة (نفس ترتيب نسخة العرض) */
    public static function homeRows(): array
    {
        $def = collect(HomeGrid::defaultRows())->keyBy(fn ($r) => $r[2][0]['type']);
        $box = fn (string $type, array $settings = []) => ['type' => $type, 'settings' => array_merge($def[$type][2][0]['settings'] ?? [], $settings)];
        $root = self::visibleRoots()->orderBy('sort_order')->value('slug');

        return array_values(array_filter([
            ['default', $box('hero', ['button_url' => $root ? '/' . $root : '/contact'])],
            self::on('fitment', 'finder_enabled') ? ['default', $box('fitment')] : null,
            ['default', $box('categories', ['icon_size' => 'md'])],
            ['default', $box('items', $root ? ['button_url' => '/' . $root] : [])],
            ['soft', $box('services')],
            ['default', $box('why')],
            self::on('videos', 'section_enabled') ? ['soft', $box('videos')] : null,
            ['default', $box('tip', ['button_url' => self::on('booking') ? '/booking' : '/services'])],
            ['default', $box('jobs', ['button_url' => '/our-work', 'limit' => 4])],
            ['default', $box('payments')],
            ['soft', $box('social')],
            ['default', $box('contact')],
        ]));
    }

    private static function homeDraft(): HomeLayout
    {
        $first = ! HomeLayout::query()->where('is_published', true)->exists();   // موقع جديد ← تتنشر على طول
        $layout = HomeLayout::create(['name' => 'توليد الموقع — ' . now()->format('Y-m-d H:i'), 'is_template' => false, 'is_published' => false]);
        foreach (self::homeRows() as $i => [$bg, $b]) {
            $layout->rows()->create(['preset' => 'full', 'background' => $bg, 'sort_order' => $i + 1])
                ->boxes()->create($b + ['slot' => 0, 'devices' => 'both', 'is_visible' => true]);
        }
        if ($first) {
            $layout->publish();
        }

        return $layout;
    }
}
