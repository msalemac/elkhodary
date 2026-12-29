<?php

namespace Modules\Content\Support;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Modules\Content\Models\HomeBox;
use Modules\Content\Models\HomeLayout;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Support\Site;

/**
 * 🧱 باني شبكة الرئيسية (STEP 15) — أنواع البوكسات: اسمها، خاناتها في اللوحة، وبياناتها للموقع.
 * الشكل = النموذج المعتمد (index.html). كل نوع ليه view في resources/views/site/home/boxes/{type}.blade.php
 * نوع جديد = سطر في TYPES + خانات في fields() + بيانات في data() + view.
 * البوكس اللي مالوش بيانات (مثلًا مفيش أصناف) بيستخبى لوحده.
 */
final class HomeGrid
{
    /** bleed = بياخد عرض الشاشة كله بخلفيته (لازم يبقى لوحده في صف "عرض كامل") */
    public const TYPES = [
        'hero' => ['label' => 'الواجهة (العجلة + الأزرار)', 'bleed' => true],
        'fitment' => ['label' => '🛞 اختار لعربيتك (بالعربية / بالمقاس)', 'bleed' => true],
        'tools' => ['label' => '🧮 أدوات المقاسات (اقرا كاوتشك · الحاسبة · قارن)', 'bleed' => false],   // F-80
        'search' => ['label' => 'البحث بالمقاس (قديم — اتبدّل بـ "اختار لعربيتك")', 'bleed' => true],
        'categories' => ['label' => 'الأقسام', 'bleed' => false],
        'items' => ['label' => 'أصناف (وصل حديثًا / مميزة / قسم)', 'bleed' => false],
        'services' => ['label' => 'الخدمات', 'bleed' => false],
        'videos' => ['label' => 'الفيديوهات', 'bleed' => false],
        'tip' => ['label' => 'شريط نصيحة (أحمر)', 'bleed' => true],
        'payments' => ['label' => 'طرق الدفع والتقسيط', 'bleed' => false],
        'contact' => ['label' => 'التواصل والخريطة', 'bleed' => true],
        'text' => ['label' => 'نص حر', 'bleed' => false],
        'banner' => ['label' => 'بانر (عنوان + زرار)', 'bleed' => false],
        'social' => ['label' => 'تابعنا (السوشيال)', 'bleed' => false],
        'jobs' => ['label' => '📸 شغل ركّبناه (موديول الخدمات)', 'bleed' => false],
        'why' => ['label' => '⭐ ليه الخضري (مميزات)', 'bleed' => false],
        'reviews' => ['label' => '💬 آراء العملاء', 'bleed' => false],   // FIX-125
    ];

    // ───────────────────────────── الموقع

    /** النسخة اللي هتترسم: المعاينة (للي يقدر يعدّل) أو المنشورة */
    public static function layout(): ?HomeLayout
    {
        $preview = request()->integer('preview');
        if ($preview && auth()->check() && rescue(fn () => auth()->user()->can('Update:HomeLayout') || auth()->user()->hasRole('developer'), false, false)) {
            return HomeLayout::find($preview);
        }

        return HomeLayout::published();
    }

    /** البيانات اللي الـ view محتاجها — null ← البوكس بيستخبى */
    public static function data(HomeBox $box): ?array
    {
        return rescue(fn () => match ($box->type) {
            'hero' => ['wa' => Site::whatsapp(t('store.fab.message', 'السلام عليكم، عندي استفسار من الموقع'))],
            'search' => self::search($box),
            'fitment' => self::fitment(),
            'tools' => class_exists(\Modules\Catalog\Support\Fitment\Widget::class) && \Modules\Catalog\Support\Fitment\Widget::tools() ? [] : null,
            'categories' => self::categories($box),
            'items' => self::items($box),
            'services' => self::services($box),
            'jobs' => self::jobs($box),
            'payments' => ($g = array_values(array_filter((array) $box->opt('groups', []), fn ($x) => filled($x['title'] ?? null)))) ? ['groups' => $g] : null,
            'videos' => self::videos($box),
            'why' => ($w = array_values(array_filter((array) $box->opt('items', []), fn ($x) => filled($x['title'] ?? null)))) ? ['items' => $w] : null,
            // FIX-125: آراء العملاء — المخفي (visible=false) مش بيظهر · زرار جوجل من الموقع والتطبيق ← لينك التقييم
            'reviews' => ($rv = array_values(array_filter((array) $box->opt('reviews', []), fn ($x) => filled($x['text'] ?? null) && filled($x['name'] ?? null) && ($x['visible'] ?? true)))) ? ['items' => $rv, 'google' => $box->opt('google', true) ? (Site::data()['store']?->review_url ?? null) : null] : null,
            'tip' => filled($box->opt('text')) ? [] : null,
            'contact' => ['contact' => Site::data()['contact']],
            'text' => filled($box->opt('content')) ? [] : null,
            'social' => ($links = Site::data()['social']) ? ['links' => $links] : null,
            'banner' => filled($box->opt('title')) ? ['url' => $box->opt('button_url') ?: Site::whatsapp($box->opt('title'))] : null,
            default => null,
        }, null, true);
    }

    /** H-1: الفيديوهات — كلها أو منصة واحدة (بأيقونتها ولونها وزرار "تابعنا") */
    private static function videos(HomeBox $box): ?array
    {
        $v = Site::data()['videos'];
        $platform = (string) $box->opt('platform', 'all');
        $items = $platform === 'all' ? $v['items'] : array_values(array_filter($v['items'], fn ($x) => ($x['source'] ?? '') === $platform));
        $items = array_slice($items, 0, max(1, min(24, (int) $box->opt('limit', 12) ?: 12)));
        if (! $items) {
            return null;
        }
        $look = \Modules\System\Settings\VideoSettings::PLATFORM_LOOK[$platform] ?? null;
        $follow = $platform === 'all' ? null : collect(Site::data()['social'])->firstWhere('platform', $platform);

        return ['items' => $items, 'title' => $v['title'], 'platform' => $platform, 'look' => $look, 'follow' => $follow,
            'name' => \Modules\System\Settings\VideoSettings::sources()[$platform] ?? null];
    }

    /** S-5: شغل ركّبناه — المميّز، ولو مفيش فالأحدث */
    private static function jobs(HomeBox $box): ?array
    {
        $cls = 'Modules\\Services\\Models\\InstalledJob';
        if (! class_exists($cls)) {
            return null;
        }
        $limit = max(1, min(12, (int) $box->opt('limit', 4)));
        $q = fn () => $cls::query()->visible()->with(['service', 'item.category'])->limit($limit);
        $jobs = $q()->where('is_featured', true)->get();
        $jobs = $jobs->isNotEmpty() ? $jobs : $q()->get();

        return $jobs->isNotEmpty() ? ['jobs' => $jobs] : null;
    }

    /** S-2: بوكس الخدمات — "من صفحات الخدمات" (موديول Services) أو المجموعات المكتوبة يدوي (القديم) */
    private static function services(HomeBox $box): ?array
    {
        $cls = 'Modules\\Services\\Models\\ServiceCategory';
        if ($box->opt('auto', true) && class_exists($cls)) {
            $groups = $cls::query()->where('is_visible', true)->orderBy('sort_order')
                ->with(['services' => fn ($q) => $q->where('is_visible', true)])->get()
                ->filter(fn ($c) => $c->services->isNotEmpty())
                ->map(fn ($c) => ['title' => $c->name, 'items' => $c->services->pluck('name')->take(6)->all(),
                    'url' => url('services') . '#' . $c->slug])->values()->all();
            if ($groups) {
                return ['groups' => $groups];
            }
        }
        $g = array_values(array_filter((array) $box->opt('groups', []), fn ($x) => filled($x['title'] ?? null)));

        return $g ? ['groups' => $g] : null;
    }

    private static function catalog(string $class): ?string
    {
        $fqcn = 'Modules\\Catalog\\' . $class;

        return class_exists($fqcn) ? $fqcn : null;
    }

    /** 🛞 بوكس "اختار لعربيتك" (STEP 25 — 01 §12: بدل بوكس البحث القديم) */
    private static function fitment(): ?array
    {
        $ctl = 'Modules\\Catalog\\Http\\Controllers\\FitmentController';
        if (! class_exists($ctl) || ! rescue(fn () => \Modules\Catalog\Support\Fitment\Engine::settings()->finder_enabled, false, false)) {
            return null;
        }
        $makes = $ctl::makes();

        return $makes ? ['makes' => $makes, 'tabs' => \Modules\Catalog\Support\Fitment\Engine::settings()->tabs] : null;
    }

    private static function search(HomeBox $box): ?array
    {
        $cat = self::catalog('Models\\Category');
        $out = ['tabs' => [], 'wa' => Site::whatsapp()];
        if ($cat) {
            foreach (['tires' => 'tires_category_id', 'rims' => 'rims_category_id'] as $tab => $key) {
                $c = $box->opt($key) ? $cat::find($box->opt($key)) : $cat::where('key', $tab)->first();
                if ($c && $c->is_visible) {
                    $out['tabs'][$tab] = \Modules\Catalog\Support\Storefront::categoryUrl($c);
                }
            }
        }
        $values = fn (string $key, array $fallback) => ($v = self::distinctNumbers($key)) ? $v : $fallback;
        $out['width'] = $values('tire_width', range(155, 285, 10));
        $out['ratio'] = $values('tire_ratio', range(35, 75, 5));
        $out['diameter'] = $values('tire_diameter', range(13, 20));
        $out['rim'] = $values('rim_diameter', range(13, 22));
        $out['pcd'] = rescue(fn () => DB::table('attribute_options')->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
            ->where('attributes.key', 'pcd')->orderBy('attribute_options.sort_order')->pluck('attribute_options.value')->all(), [], false);
        $out['car'] = (bool) $box->opt('car_tab', true) && $out['wa'];

        return ($out['tabs'] || $out['car']) ? $out : null;
    }

    /** القيم الموجودة فعلًا في الأصناف الظاهرة (عشان البحث ما يطلعش فاضي) */
    private static function distinctNumbers(string $key): array
    {
        return rescue(fn () => DB::table('item_attribute_values as v')
            ->join('attributes as a', 'a.id', '=', 'v.attribute_id')
            ->join('items as i', 'i.id', '=', 'v.item_id')
            ->where('a.key', $key)->whereNotNull('v.value_number')
            ->whereIn('i.status', ['available', 'reserved'])->where('i.is_training', false)->whereNull('i.deleted_at')
            ->distinct()->orderBy('v.value_number')->pluck('v.value_number')
            ->map(fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'))->all(), [], false);
    }

    private static function categories(HomeBox $box): ?array
    {
        $cat = self::catalog('Models\\Category');
        if (! $cat) {
            return null;
        }
        $ids = array_values(array_filter(array_map('intval', (array) $box->opt('category_ids', []))));
        $rows = $ids
            ? $cat::visible()->whereIn('id', $ids)->get()->sortBy(fn ($c) => array_search($c->id, $ids, true))
            : $cat::visible()->whereNull('parent_id')->orderBy('sort_order')->get();
        $items = $rows->take((int) $box->opt('limit', 4) ?: 4)
            ->map(fn ($c) => ['name' => $c->name, 'text' => $c->description, 'icon' => $c->icon, 'url' => \Modules\Catalog\Support\Storefront::categoryUrl($c),
                // FIX-79: صورة القسم المرفوعة (لو البوكس مش مقفول على الأيقونة)
                'image' => $c->image && $box->opt('visual', 'auto') !== 'icon' ? \Illuminate\Support\Facades\Storage::disk('public')->url($c->image) : null])->values()->all();
        foreach ((array) $box->opt('extra', []) as $x) {
            if (filled($x['title'] ?? null) && filled($x['url'] ?? null)) {
                $items[] = ['name' => $x['title'], 'text' => $x['text'] ?? null, 'icon' => $x['icon'] ?? null, 'url' => $x['url']];
            }
        }
        $size = ['sm' => 22, 'md' => 30, 'lg' => 40, 'xl' => 52][$box->opt('icon_size', 'md')] ?? 30;

        return $items ? ['items' => $items, 'icon' => $size] : null;
    }

    private static function items(HomeBox $box): ?array
    {
        if (! self::catalog('Support\\Storefront')) {
            return null;
        }
        $q = \Modules\Catalog\Support\Storefront::query();
        if ($box->opt('source') === 'featured') {
            $q->where('is_featured', true);
        }
        if ($box->opt('source') === 'category' && $box->opt('category_id')) {
            $root = \Modules\Catalog\Models\Category::find($box->opt('category_id'));
            $ids = $root ? array_merge([$root->id], $root->descendantIds()) : [];
            $q->where(fn ($w) => $w->whereIn('primary_category_id', $ids)->orWhereHas('extraCategories', fn ($e) => $e->whereIn('categories.id', $ids)));
        }
        if ($box->opt('source') === 'offers') {   // O-1: الأصناف اللي عليها عرض شغال
            $offers = \Modules\Catalog\Models\Offer::live();
            if ($offers->isEmpty()) {
                return null;
            }
            $q->where('status', '!=', 'sold')->where(function ($w) use ($offers) {
                foreach ($offers as $o) {
                    $w->orWhere(fn ($x) => $o->itemsQuery($x));
                }
            });
        }
        $cards = $q->latest('published_at')->latest('id')->limit((int) $box->opt('limit', 8))->get()
            ->map(fn ($i) => \Modules\Catalog\Support\Storefront::card($i))->all();

        return $cards ? ['cards' => $cards] : null;
    }

    /**
     * طرق الدفع لصفحة /payments (STEP 19): من بوكس "طرق الدفع" في الرئيسية المنشورة — عشان تتكتب في مكان واحد بس.
     * مفيش بوكس ← الافتراضي بتاع النموذج.
     */
    public static function paymentGroups(): array
    {
        $box = rescue(fn () => HomeBox::query()->where('type', 'payments')
            ->whereHas('row', fn ($r) => $r->whereHas('layout', fn ($l) => $l->where('is_published', true)))->first(), null, false);
        $groups = $box ? (array) $box->opt('groups', []) : [];
        if (! $groups) {
            foreach (self::defaultRows() as [, , $boxes]) {
                foreach ($boxes as $b) {
                    if ($b['type'] === 'payments') {
                        $groups = $b['settings']['groups'];
                    }
                }
            }
        }

        return array_values(array_filter($groups, fn ($g) => filled($g['title'] ?? null)));
    }

    // ───────────────────────────── اللوحة

    /** خانات كل نوع (جوه settings) — بتظهر حسب النوع */
    public static function fields(): array
    {
        $is = fn (string ...$t) => fn (Get $get) => in_array($get('type'), $t, true);
        $cats = fn () => rescue(fn () => \Modules\Catalog\Models\Category::query()->orderBy('tree_path')->get()
            ->mapWithKeys(fn ($c) => [$c->id => str_repeat('— ', (int) $c->depth) . $c->name])->all(), [], false);

        $type = fn (Get $get) => (string) $get('type');
        // FIX-61: كل خانة في settings متعرّفة مرة واحدة بس. خانتين بنفس المسار واحدة منهم مستخبية
        // ← Filament جوه الـ repeater كان بيمسح القيمة عند الحفظ ("اتحفظ" والعنوان يضيع)
        $by = fn (array $map, mixed $else = null) => fn (Get $get) => $map[$get('type')] ?? $else;

        return [
            Grid::make(2)->visible($is('categories', 'items', 'services', 'videos', 'payments', 'text', 'contact', 'social', 'why', 'reviews', 'fitment', 'hero', 'banner', 'jobs', 'tip'))->schema([
                TextInput::make('settings.title')
                    ->visible($is('categories', 'items', 'services', 'videos', 'payments', 'text', 'contact', 'social', 'why', 'reviews', 'fitment', 'hero', 'banner'))
                    ->label($by(['hero' => 'العنوان الكبير'], 'العنوان'))
                    ->maxLength($by(['fitment' => 80, 'hero' => 150, 'banner' => 150], 120))
                    ->placeholder($by(['fitment' => 'اختار لعربيتك']))
                    ->required(fn (Get $get) => $type($get) === 'hero'),
                TextInput::make('settings.lead')->label('سطر تحت العنوان')->maxLength(250)
                    ->visible($is('categories', 'items', 'services', 'videos', 'payments', 'text', 'contact', 'social', 'why', 'reviews')),
                TextInput::make('settings.tag')->label('سطر صغير فوق')->maxLength(100)->placeholder('الخضري بتاع الزوايا · الإسماعيلية')->visible($is('hero')),
                TextInput::make('settings.highlight')->label('كلمة ملوّنة في العنوان')->maxLength(60)->helperText('لازم تكون مكتوبة جوه العنوان')->visible($is('hero')),
                Textarea::make('settings.sub')->label($by(['banner' => 'سطر'], 'الوصف'))->rows(2)->maxLength($by(['banner' => 250], 300))
                    ->visible($is('hero', 'banner')),
                TextInput::make('settings.text')->label('النص')->maxLength(200)->visible($is('tip'))
                    ->helperText('حط الكلمة اللي عايزها مميّزة بين نجمتين: كل *5000* كم'),
                IconPicker::make('settings.icon')->visible($is('banner')),
                TextInput::make('settings.button_label')->visible($is('hero', 'categories', 'items', 'jobs', 'tip', 'banner'))
                    ->label($by(['hero' => 'زرار تاني (اختياري)', 'tip' => 'كلام الزرار', 'banner' => 'كلام الزرار'], 'زرار "الكل" (اختياري)'))
                    ->maxLength($by(['tip' => 50, 'banner' => 50], 40)),
                TextInput::make('settings.button_url')->visible($is('hero', 'categories', 'items', 'jobs', 'tip', 'banner'))
                    ->label($by(['tip' => 'الرابط', 'banner' => 'الرابط'], 'رابطه'))->maxLength(300)
                    ->placeholder($by(['tip' => 'فاضي ← واتساب', 'banner' => 'فاضي ← واتساب'])),
            ]),

            // H-1: الفيديوهات بمنصة · العدد (الفيديوهات والأقسام والأصناف والشغل)
            Grid::make(3)->visible($is('videos', 'categories', 'items', 'jobs'))->schema([
                Select::make('settings.platform')->label('المنصة')->native(false)->default('all')->selectablePlaceholder(false)->withHelp('home.videos_platform')
                    ->options(['all' => 'كل الفيديوهات'] + \Modules\System\Settings\VideoSettings::sources())->visible($is('videos')),
                Select::make('settings.source')->label('الأصناف')->native(false)->visible($is('items'))
                    ->options(['latest' => 'الأحدث', 'featured' => 'المميّزة بس', 'category' => 'من قسم', 'offers' => '🏷️ عليها عروض'])->default('latest')->live(),
                Select::make('settings.category_id')->label('القسم')->options($cats)->native(false)
                    ->visible(fn (Get $get) => $get('type') === 'items' && $get('settings.source') === 'category'),
                TextInput::make('settings.limit')->label($by(['videos' => 'أقصى عدد'], 'العدد'))->numeric()->minValue(1)->maxValue(24)
                    ->default($by(['videos' => 12], 8)),
            ]),

            // FIX-68: بوكس الأقسام — أنهي أقسام وبأي ترتيب · حجم الأيقونة · مربعات إضافية بروابط (زي "تجديد الجنوط")
            Grid::make(2)->visible($is('categories'))->schema([
                Select::make('settings.category_ids')->label('الأقسام اللي تظهر (بالترتيب)')->multiple()->options($cats)->native(false)->withHelp('home.categories')
                    ->helperText('فاضي = الأقسام الرئيسية بترتيبها. الترتيب هنا هو ترتيب الظهور.'),
                Select::make('settings.icon_size')->label('حجم الأيقونة')->native(false)->selectablePlaceholder(false)->default('md')
                    ->options(['sm' => 'صغير', 'md' => 'متوسط', 'lg' => 'كبير', 'xl' => 'كبير جدًا']),
                Select::make('settings.visual')->label('صورة القسم ولا الأيقونة')->native(false)->selectablePlaceholder(false)->default('auto')
                    ->options(['auto' => 'صورة القسم لو موجودة، وإلا الأيقونة', 'icon' => 'الأيقونة بس'])->withHelp('home.categories_visual'),
                Repeater::make('settings.extra')->label('مربعات إضافية (روابط)')->columnSpanFull()
                    ->schema([
                        IconPicker::make('icon'),
                        TextInput::make('title')->label('العنوان')->required()->maxLength(40),
                        TextInput::make('text')->label('سطر صغير')->maxLength(80),
                        TextInput::make('url')->label('الرابط')->required()->maxLength(300)->placeholder('/services'),
                    ])->columns(2)->reorderable()->collapsible()->defaultItems(0)->maxItems(8)
                    ->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('مربع'),
            ]),

            // FIX-125: آراء العملاء
            Repeater::make('settings.reviews')->label('الآراء')->visible($is('reviews'))->withHelp('home.reviews')
                ->schema([
                    TextInput::make('name')->label('اسم العميل')->required()->maxLength(60),
                    TextInput::make('car')->label('العربية / الخدمة')->maxLength(60)->placeholder('مثال: هيونداي توسان · ضبط زوايا'),
                    Select::make('rating')->label('التقييم')->native(false)->selectablePlaceholder(false)->default(5)
                        ->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★']),
                    Toggle::make('visible')->label('ظاهر')->default(true)->inline(false),
                    Textarea::make('text')->label('الرأي')->rows(3)->required()->maxLength(400)->columnSpanFull(),
                ])->columns(2)->reorderable()->collapsible()->maxItems(12)->defaultItems(0)->addActionLabel('رأي')
                ->itemLabel(fn (array $state) => ($state['name'] ?? null) . (($state['visible'] ?? true) ? '' : ' (مخفي)')),
            Toggle::make('settings.google')->label('زرار "قيّمنا على جوجل" تحت الآراء')->visible($is('reviews'))->default(true)->inline(false)
                ->helperText('اللينك من الموقع والتطبيق ← لينك تقييم جوجل'),

            // H-1: ليه الخضري
            Repeater::make('settings.items')->label('المميزات')->visible($is('why'))->withHelp('home.why')
                ->schema([
                    IconPicker::make('icon'),
                    TextInput::make('title')->label('العنوان')->required()->maxLength(60),
                    Textarea::make('text')->label('سطرين')->rows(2)->maxLength(200)->columnSpanFull(),
                ])->columns(2)->reorderable()->collapsible()->maxItems(8)->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('ميزة')
                ->default([
                    ['icon' => 'crosshair', 'title' => 'أجهزة Hunter', 'text' => 'ضبط زوايا بأجهزة Hunter الأمريكية، وتقرير قبل وبعد لكل عربية.'],
                    ['icon' => 'camera', 'title' => 'صور حقيقية وكود', 'text' => 'كل طقم بصوره الحقيقية وكوده — اللي هتشوفه هو اللي هتستلمه.'],
                    ['icon' => 'magnifying-glass', 'title' => 'تقرير فحص', 'text' => 'نسبة الوش وسنة الصنع وأي ملاحظة مكتوبة لكل طقم استيراد.'],
                    ['icon' => 'wallet', 'title' => 'ادفع وقسّط', 'text' => 'كاش وفيزا وتقسيط — وشحن لكل المحافظات.'],
                ]),

            Grid::make(2)->visible($is('hero'))->schema([
                TagsInput::make('settings.trust')->label('شارات الثقة')->reorderable()->columnSpanFull(),
                Toggle::make('settings.wheel')->label('العجلة المتحركة')->default(true)->inline(false),
                Toggle::make('settings.whatsapp')->label('زرار واتساب')->default(true)->inline(false),
            ]),

            Grid::make(2)->visible($is('search'))->schema([
                Select::make('settings.tires_category_id')->label('قسم الكاوتش (تاب المقاس)')->options($cats)->native(false)->placeholder('تلقائي (key = tires)'),
                Select::make('settings.rims_category_id')->label('قسم الجنوط')->options($cats)->native(false)->placeholder('تلقائي (key = rims)'),
                Toggle::make('settings.car_tab')->label('تاب "بالعربية" (لحد "اختار لعربيتك" ← واتساب)')->default(true)->inline(false)->columnSpanFull(),
            ]),

            Toggle::make('settings.auto')->withHelp('home.services_auto')->label('من صفحات الخدمات (أقسامها وخدماتها) — S-2')->default(true)->inline(false)->live()
                ->visible($is('services'))->helperText('مقفولة = المجموعات اللي تحت (يدوي)'),
            Repeater::make('settings.groups')->label('المجموعات')
                ->visible(fn (Get $get) => $get('type') === 'payments' || ($get('type') === 'services' && ! $get('settings.auto')))
                ->schema([
                    TextInput::make('title')->label('العنوان')->required()->maxLength(80),
                    TextInput::make('url')->label('رابط (اختياري)')->maxLength(300),
                    TagsInput::make('items')->label('البنود (Enter بعد كل واحدة)')->reorderable()->columnSpanFull(),
                    TextInput::make('note')->label('سطر صغير (اختياري)')->maxLength(120)->columnSpanFull(),
                ])->columns(2)->collapsible()->reorderable()->defaultItems(0)
                ->itemLabel(fn (array $state) => $state['title'] ?? null)->addActionLabel('إضافة مجموعة'),

            Grid::make(2)->visible($is('contact'))->schema([
                Toggle::make('settings.hours')->label('المواعيد')->default(true)->inline(false),
                Toggle::make('settings.map')->label('الخريطة')->default(true)->inline(false),
            ]),

            RichEditor::make('settings.content')->label('المحتوى')->visible($is('text'))
                ->toolbarButtons(['bold', 'italic', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote']),
        ];
    }

    // ───────────────────────────── البداية (نفس النموذج)

    public static function defaultRows(): array
    {
        $box = fn (string $type, array $settings = []) => ['type' => $type, 'settings' => $settings];

        return [
            ['full', 'default', [$box('hero', [
                'tag' => 'الخضري بتاع الزوايا · الإسماعيلية',
                'title' => 'ضبط زوايا وترصيص على أجهزة Hunter الأمريكية', 'highlight' => 'Hunter',
                'sub' => 'كاوتش وجنوط جديد واستيراد، وإكسسوارات، وتجديد جنوط. اسأل عن أي حاجة وإحنا نرد عليك بالسعر والتفاصيل.',
                'trust' => ['تقسيط في المركز', 'شحن لكل المحافظات', 'تقرير فحص لكل طقم استيراد'],
                'wheel' => true, 'whatsapp' => true, 'button_label' => 'تصفّح الجنوط',
            ])]],
            ['full', 'default', [$box('fitment', ['title' => 'اختار لعربيتك'])]],
            ['full', 'default', [$box('categories', ['limit' => 4])]],
            ['full', 'default', [$box('items', ['title' => 'وصل حديثًا', 'lead' => 'أطقم استيراد وأستوك، كل طقم ليه صوره وكوده وتقرير فحص.', 'source' => 'latest', 'limit' => 8])]],
            ['full', 'soft', [$box('services', ['title' => 'خدماتنا في المركز', 'lead' => 'بأحدث الأجهزة، وعلى يد فنيين محترفين.', 'groups' => [
                ['title' => 'الزوايا والعفشة', 'items' => ['ضبط زوايا بالكمبيوتر (Hunter)', 'أعمال عفشة على يد فنيين محترفين', 'خرط طنابير بأحدث الأجهزة', 'فتح وقفل الشاسيه (هيدروليك)', 'استعدال الأكس الخلفي']],
                ['title' => 'الكاوتش', 'items' => ['ترصيص عجل (Hunter)', 'فك وتركيب كاوتش بأحدث الأجهزة', 'لحام كاوتش عالي الجودة', 'تركيب جميع أنواع البلوف']],
                ['title' => 'تجديد الجنوط', 'items' => ['استعدال جميع أنواع الجنوط', 'لحام أرجون عالي الجودة', 'تشكيل الجنوط (هاند ميد)', 'إزالة الخرابيش', 'دهان جنوط (فرن)']],
                ['title' => 'حساسات ضغط الإطارات', 'items' => ['تكويد الحساسات', 'برمجة الحساسات', 'صيانة الحساسات لجميع السيارات'], 'note' => 'بالتعاون مع مركز الدهمشاوي'],
            ]])]],
            ['full', 'soft', [$box('videos', ['title' => 'أحدث فيديوهاتنا'])]],
            ['full', 'default', [$box('tip', ['text' => 'اضبط الزوايا كل *5000* كم أو كل 3 شهور، حفاظًا على العفشة والكاوتش'])]],
            ['full', 'default', [$box('payments', ['title' => 'ادفع وقسّط بسهولة', 'lead' => 'التقسيط متاح في المركز.', 'groups' => [
                ['title' => 'كاش', 'items' => ['كاش في المركز']],
                ['title' => 'كروت', 'items' => ['Visa', 'Mastercard', 'ميزة']],
                ['title' => 'تقسيط', 'items' => ['valU', 'Contact', 'sympl', 'سهولة', 'Premium Card', 'فرصة', 'أمان', 'حالا', 'klivvr', 'خزنة', 'seven', 'TRU']],
                ['title' => 'محافظ', 'items' => ['المحافظ الإلكترونية']],
            ]])]],
            ['full', 'soft', [$box('social', ['title' => 'تابعنا', 'lead' => 'أحدث الأطقم والشغل في المركز أول بأول.'])]],
            ['full', 'default', [$box('contact', ['title' => 'تواصل معنا', 'lead' => 'الأسعار والشحن بالتواصل، لأنها بتتغير حسب الصنف والمحافظة.', 'hours' => true, 'map' => true])]],
        ];
    }

    /** بيعمل النسخة الافتراضية ومنشورة — لو مفيش ولا نسخة */
    public static function seedDefault(): ?HomeLayout
    {
        if (HomeLayout::query()->exists()) {
            return null;
        }
        $layout = HomeLayout::create(['name' => 'الرئيسية — النموذج المعتمد', 'is_published' => true, 'published_at' => now()]);
        foreach (self::defaultRows() as $i => [$preset, $bg, $boxes]) {
            $row = $layout->rows()->create(['preset' => $preset, 'background' => $bg, 'sort_order' => $i + 1]);
            foreach ($boxes as $slot => $b) {
                $row->boxes()->create($b + ['slot' => $slot, 'devices' => 'both', 'is_visible' => true]);
            }
        }
        $layout->duplicate('قالب: النموذج المعتمد', true);

        return $layout;
    }
}
