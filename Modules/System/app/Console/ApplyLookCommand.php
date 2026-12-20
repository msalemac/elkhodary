<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Models\Page;
use Modules\Content\Support\HomeGrid;

/**
 * LOOK-1: شكل "نسخة العرض" (الألوان والخط واللوجو والقايمة والفوتر والإعلانات + رئيسية مسودة).
 *   php artisan site:apply-look              ← يعرض اللي هيتغيّر بس (مفيش كتابة)
 *   php artisan site:apply-look --apply      ← نسخة احتياطية الأول، وبعدين التطبيق
 *   php artisan site:apply-look --restore=storage/app/look-backups/look-….json
 * الرئيسية بتتعمل نسخة مسودة جديدة (المنشورة ما بتتلمسش) ← راجعها وانشرها من "الرئيسية".
 * التليفونات والسوشيال والفيديوهات بتتملا لو فاضية بس (بيانات حقيقية ما بتتمسحش).
 */
class ApplyLookCommand extends Command
{
    protected $signature = 'site:apply-look {--apply : طبّق فعلًا (من غيرها عرض بس)} {--restore= : رجّع نسخة احتياطية (مسار ملف JSON)}';

    protected $description = 'شكل نسخة العرض: الألوان والخط واللوجو والقايمة والفوتر والإعلانات + رئيسية مسودة';

    private const GROUPS = ['appearance', 'general', 'contact', 'social', 'videos'];

    /** إعدادات الشكل: بتتكتب فوق الحالي (بعد النسخة الاحتياطية) */
    private const STYLE = [
        'appearance' => ['primary_color' => '#E31E24', 'secondary_color' => '#0D0E10', 'font' => 'cairo', 'site_radius' => 'medium',
            'site_shadow' => 'none', 'theme_toggle' => true, 'panel_brand_colors' => true, 'panel_font' => 'cairo', 'footer_show_social' => true, 'footer_show_hours' => true],
        'general' => ['site_name' => 'الخضري بتاع الزوايا',
            'description' => 'ضبط زوايا وترصيص على أجهزة Hunter · كاوتش وجنوط جديد واستيراد · تجديد جنوط — الإسماعيلية.'],
    ];

    // FIX-67: روابط الهيدر من غير أيقونات — 7 روابط بأيقونات ما كانتش بتكفي والأخير كان بيتقص
    private const HEADER = [['الرئيسية', null, '/'], ['اختار لعربيتك', null, '/fitment'], ['الجنوط', null, '/rims'], ['الكاوتش', null, '/tires'],
        ['الخدمات', null, '/services'], ['شغلنا', null, '/our-work'], ['تواصل معنا', null, '/contact']];

    /** [الاسم، الأيقونة، رابط أو "page:عنوان الصفحة"] */
    private const FOOTER = [['خدماتنا', 'wrench', '/services'], ['الأسئلة الشائعة', 'question', '/faq'], ['حاسبة المقاسات', 'calculator', '/fitment/calculator'],
        ['من نحن', 'info', 'page:من نحن'], ['بيع طقمك القديم', 'arrows-clockwise', '/sell-your-set'], ['الشركات والأساطيل', 'truck', '/fleet'],
        ['الشروط والأحكام', 'scroll', 'page:الشروط والأحكام'], ['الشحن والتوصيل', 'truck', 'page:الشحن والتوصيل'], ['تواصل معنا', 'phone', '/contact']];

    public function handle(): int
    {
        if ($file = $this->option('restore')) {
            return $this->restore(base_path($file));
        }
        $apply = (bool) $this->option('apply');
        $this->info($apply ? '▶ تطبيق شكل نسخة العرض' : '👀 عرض بس (مفيش كتابة) — ضيف --apply للتطبيق');

        $this->line('• الألوان: أحمر #E31E24 + أسود #0D0E10 · خط Cairo · حواف متوسطة · من غير ظلال · نفس الألوان والخط في اللوحة');
        $this->line('• اللوجو (فاتح + غامق) واسم الموقع "الخضري بتاع الزوايا" ووصف الفوتر');
        $this->line('• قايمة الهيدر (' . count(self::HEADER) . ') وروابط الفوتر (' . count(self::FOOTER) . ') — بتتستبدل');
        $this->line('• إعلان تحت الهيدر وفوق الفوتر (لو مفيش صورة) · التليفونات والسوشيال والفيديوهات ووصف الأقسام (لو فاضية بس)');
        $this->line('• رئيسية جديدة "نسخة العرض" كمسودة (12 قسم) — المنشورة دلوقتي ما بتتلمسش');
        if (! $apply) {
            return self::SUCCESS;
        }

        $backup = $this->backup();
        $this->info("✔ نسخة احتياطية: {$backup}");

        DB::transaction(function () {
            $this->style();
            $this->menus();
            $this->content();
            $this->ads();
        });
        $layout = $this->homeDraft();
        rescue(fn () => Artisan::call('optimize:clear'), null, false);

        $this->info("✔ اتطبّق. الرئيسية الجديدة: \"{$layout->name}\" (مسودة #{$layout->id}) ← الرئيسية ← معاينة ← نشر");
        $this->line("للرجوع: php artisan site:apply-look --restore={$backup}");

        return self::SUCCESS;
    }

    private function backup(): string
    {
        $data = [
            'settings' => DB::table('settings')->whereIn('group', self::GROUPS)->get(['group', 'name', 'payload'])->map(fn ($r) => (array) $r)->all(),
            'menu_items' => DB::table('menu_items')->whereIn('menu', ['header', 'footer'])->get()->map(fn ($r) => (array) $r)->all(),
            'ad_slots' => DB::table('ad_slots')->whereIn('key', ['header', 'footer'])->get()->map(fn ($r) => (array) $r)->all(),
            'categories' => DB::table('categories')->whereNull('parent_id')->get(['id', 'description'])->map(fn ($r) => (array) $r)->all(),
        ];
        $path = 'storage/app/look-backups/look-' . now()->format('Ymd-His') . '.json';
        File::ensureDirectoryExists(base_path('storage/app/look-backups'));
        File::put(base_path($path), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return $path;
    }

    private function restore(string $file): int
    {
        if (! is_file($file) || ! is_array($data = json_decode((string) file_get_contents($file), true)) || ! isset($data['settings'], $data['menu_items'], $data['ad_slots'])) {
            $this->error("الملف مش موجود أو مش نسخة احتياطية: {$file}");

            return self::FAILURE;
        }
        DB::transaction(function () use ($data) {
            foreach ($data['settings'] as $s) {
                DB::table('settings')->where('group', $s['group'])->where('name', $s['name'])->update(['payload' => $s['payload']]);
            }
            DB::table('menu_items')->whereIn('menu', ['header', 'footer'])->delete();
            foreach (array_chunk($data['menu_items'], 100) as $chunk) {
                DB::table('menu_items')->insert($chunk);
            }
            foreach ($data['ad_slots'] as $a) {
                DB::table('ad_slots')->where('id', $a['id'])->update($a);
            }
            foreach ($data['categories'] ?? [] as $c) {
                DB::table('categories')->where('id', $c['id'])->update(['description' => $c['description']]);
            }
        });
        rescue(fn () => Artisan::call('optimize:clear'), null, false);
        $this->info('✔ رجعت الإعدادات والقايمة والفوتر والإعلانات ووصف الأقسام زي ما كانت. (الرئيسية المسودة لو مش عايزها امسحها من "الرئيسية")');

        return self::SUCCESS;
    }

    private function set(string $group, string $name, mixed $value): void
    {
        DB::table('settings')->updateOrInsert(['group' => $group, 'name' => $name], ['payload' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'locked' => false]);
    }

    private function get(string $group, string $name): mixed
    {
        $p = DB::table('settings')->where('group', $group)->where('name', $name)->value('payload');

        return $p === null ? null : json_decode($p, true);
    }

    private function style(): void
    {
        foreach (self::STYLE as $group => $values) {
            foreach ($values as $name => $value) {
                $this->set($group, $name, $value);
            }
        }
        Storage::disk('public')->put('branding/look-logo.png', file_get_contents(module_path('System', 'resources/look/logo.png')));
        $this->set('general', 'logo_light', 'branding/look-logo.png');
        $this->set('general', 'logo_dark', 'branding/look-logo.png');
    }

    private function menus(): void
    {
        $pages = Page::query()->pluck('id', 'title');
        foreach (['header' => self::HEADER, 'footer' => self::FOOTER] as $menu => $items) {
            DB::table('menu_items')->where('menu', $menu)->delete();
            foreach ($items as $i => [$label, $icon, $target]) {
                $pageId = str_starts_with($target, 'page:') ? ($pages[substr($target, 5)] ?? null) : null;
                if (str_starts_with($target, 'page:') && ! $pageId) {
                    continue;   // الصفحة مش موجودة على النسخة دي
                }
                DB::table('menu_items')->insert(['menu' => $menu, 'label' => $label, 'icon' => $icon, 'type' => $pageId ? 'page' : 'url', 'page_id' => $pageId,
                    'url' => $pageId ? null : $target, 'new_tab' => false, 'is_visible' => true, 'sort' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    /** محتوى تجريبي — بيتملا لو الخانة فاضية بس */
    private function content(): void
    {
        $empty = fn (string $g, string $n) => blank($this->get($g, $n));
        if ($empty('contact', 'phones')) {
            $this->set('contact', 'phones', [['label' => 'الإدارة', 'number' => '0100 000 0000', 'visible' => true], ['label' => 'الورشة', 'number' => '0111 111 1111', 'visible' => true]]);
        }
        if ($empty('contact', 'whatsapp_numbers')) {
            $this->set('contact', 'whatsapp_numbers', [['label' => 'المبيعات', 'number' => '201000000000', 'visible' => true]]);
        }
        if ($empty('contact', 'address')) {
            $this->set('contact', 'address', 'الإسماعيلية — عنوان تجريبي للعرض');
        }
        // وصف مربعات الأقسام في الرئيسية (لو فاضي)
        foreach (['tires' => 'جديد واستيراد بتقرير فحص', 'rims' => 'جديد · استيراد · أستوكات · حديد', 'accessories' => 'فلانشات · رينجات · صواميل وطبب'] as $slug => $text) {
            DB::table('categories')->where('slug', $slug)->whereNull('parent_id')->where(fn ($q) => $q->whereNull('description')->orWhere('description', ''))->update(['description' => $text]);
        }
        if ($empty('social', 'links')) {
            $this->set('social', 'links', array_map(fn ($p) => ['platform' => $p[0], 'label' => $p[1], 'url' => '#', 'visible' => true],
                [['facebook', 'فيسبوك'], ['instagram', 'إنستجرام'], ['tiktok', 'تيك توك'], ['youtube', 'يوتيوب']]));
        }
        if ($empty('videos', 'items')) {
            $this->set('videos', 'section_enabled', true);
            $this->set('videos', 'items', array_map(fn ($t) => ['title' => $t, 'source' => 'facebook', 'url' => '#', 'visible' => true],
                ['ضبط زوايا على جهاز Hunter — خطوة بخطوة', 'ليه العربية بترعش على 100؟', 'جنط معووج رجع جديد', 'طقم استيراد وصل — تقرير الفحص', 'تكويد حساسات TPMS']));
        }
    }

    private function ads(): void
    {
        foreach (['header' => ['ad-header.svg', 'عرض تجريبي'], 'footer' => ['ad-footer.svg', 'إعلان شريك']] as $key => [$img, $alt]) {
            $slot = DB::table('ad_slots')->where('key', $key)->first();
            if (! $slot || filled($slot->image)) {
                continue;
            }
            Storage::disk('public')->put("ads/look-{$img}", file_get_contents(module_path('System', "resources/look/{$img}")));
            DB::table('ad_slots')->where('id', $slot->id)->update(['image' => "ads/look-{$img}", 'alt' => $alt, 'url' => '#', 'is_active' => true, 'updated_at' => now()]);
        }
    }

    /** نفس رئيسية نسخة العرض (12 قسم) — مسودة جديدة */
    private function homeDraft(): HomeLayout
    {
        $def = collect(HomeGrid::defaultRows())->keyBy(fn ($r) => $r[2][0]['type']);
        $box = fn (string $type, array $settings = []) => ['type' => $type, 'settings' => array_merge($def[$type][2][0]['settings'] ?? [], $settings)];
        $rows = [
            ['default', $box('hero', ['button_url' => '/rims'])],
            ['default', $box('fitment')],
            ['default', $box('categories', ['icon_size' => 'md', 'extra' => [['icon' => 'paint-brush', 'title' => 'تجديد الجنوط', 'text' => 'استعدال · لحام أرجون · دهان فرن', 'url' => '/services']]])],
            ['default', $box('items', ['button_label' => 'كل الجنوط', 'button_url' => '/rims'])],
            ['soft', $box('services')],
            ['default', $box('why', ['title' => 'ليه الخضري؟', 'lead' => 'اللي بيفرّقنا عن غيرنا.', 'items' => [
                ['icon' => 'crosshair', 'title' => 'أجهزة Hunter', 'text' => 'ضبط زوايا بأجهزة Hunter الأمريكية، وتقرير قبل وبعد لكل عربية.'],
                ['icon' => 'camera', 'title' => 'صور حقيقية وكود', 'text' => 'كل طقم بصوره الحقيقية وكوده — اللي هتشوفه هو اللي هتستلمه.'],
                ['icon' => 'magnifying-glass', 'title' => 'تقرير فحص', 'text' => 'نسبة الوش وسنة الصنع وأي ملاحظة مكتوبة لكل طقم استيراد.'],
                ['icon' => 'credit-card', 'title' => 'ادفع وقسّط', 'text' => 'كاش وفيزا وتقسيط — وشحن لكل المحافظات.'],
            ]])],
            ['soft', $box('videos', ['lead' => 'بتتسحب لوحدها من قناة يوتيوب كل 6 ساعات.'])],
            ['default', $box('tip', ['button_label' => 'احجز ضبط زوايا', 'button_url' => '/services'])],
            ['default', $box('jobs', ['title' => 'شغل ركّبناه', 'lead' => 'صور حقيقية من المركز — على عربيات عملائنا.', 'button_label' => 'كل الشغل', 'button_url' => '/our-work', 'limit' => 4])],
            ['default', $box('payments')],
            ['soft', $box('social')],
            ['default', $box('contact')],
        ];

        return DB::transaction(function () use ($rows) {
            $layout = HomeLayout::create(['name' => 'نسخة العرض — ' . now()->format('Y-m-d H:i'), 'is_template' => false, 'is_published' => false]);
            foreach ($rows as $i => [$bg, $b]) {
                $layout->rows()->create(['preset' => 'full', 'background' => $bg, 'sort_order' => $i + 1])
                    ->boxes()->create($b + ['slot' => 0, 'devices' => 'both', 'is_visible' => true]);
            }

            return $layout;
        });
    }
}
