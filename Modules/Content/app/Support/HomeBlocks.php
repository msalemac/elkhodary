<?php

namespace Modules\Content\Support;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Content\Models\HomeBlock;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Support\Site;

/**
 * 🧱 بلوكات الرئيسية — كل نوع: اسمه، أيقونته، خاناته في اللوحة، وبياناته للموقع.
 *
 * نوع جديد = سطر في TYPES + خانات في fields() + بيانات في data() + view في resources/views/site/blocks/{type}.blade.php
 * البلوكات اللي بتعتمد على الكتالوج (أقسام، أصناف، ماركات) بتختفي لوحدها لو الموديول مقفول أو مفيش بيانات.
 */
final class HomeBlocks
{
    public const TYPES = [
        'hero' => ['label' => 'الواجهة + البحث بالمقاس', 'icon' => 'magnifying-glass'],
        'services' => ['label' => 'الخدمات', 'icon' => 'wrench'],
        'categories' => ['label' => 'الأقسام', 'icon' => 'squares-four'],
        'featured' => ['label' => 'أصناف مميزة', 'icon' => 'star'],
        'brands' => ['label' => 'الماركات', 'icon' => 'tag'],
        'features' => ['label' => 'ليه إحنا (المميزات)', 'icon' => 'seal-check'],
        'location' => ['label' => 'الموقع والمواعيد', 'icon' => 'map-pin'],
        'videos' => ['label' => 'الفيديوهات', 'icon' => 'video'],
        'banner' => ['label' => 'بانر (دعوة لإجراء)', 'icon' => 'megaphone'],
        'text' => ['label' => 'نص حر', 'icon' => 'text-aa'],
    ];

    public const BACKGROUNDS = [
        'default' => 'لون الصفحة',
        'white' => 'أبيض',
        'tint' => 'فاتح بلون الموقع',
        'dark' => 'غامق (اللون الثانوي)',
        'brand' => 'اللون الأساسي',
    ];

    /** ألوان الكروت لما البلوك نفسه ما يحددش */
    public const PALETTE = ['#EA580C', '#2563EB', '#0D9488', '#7C3AED', '#DB2777', '#16A34A'];

    public const SEARCH_TABS = ['tires' => 'كاوتش بالمقاس', 'rims' => 'جنوط', 'car' => 'بنوع العربية'];

    /** البلوكات الظاهرة بالترتيب — لو الجدول مش موجود (migrate لسه) ← فاضي والرئيسية بترجع للشكل القديم */
    public static function visible(): Collection
    {
        return rescue(fn () => Schema::hasTable('home_blocks')
            ? HomeBlock::active()->orderBy('sort')->orderBy('id')->get()
            : collect(), collect(), false);
    }

    // ───────────────────────────── اللوحة

    /** خانات كل نوع (جوه settings) — بتظهر حسب النوع المختار */
    public static function fields(): array
    {
        $is = fn (string ...$types) => fn (Get $get) => in_array($get('type'), $types, true);

        $items = Repeater::make('settings.items')->label('العناصر')
            ->schema([
                IconPicker::make('icon'),
                TextInput::make('title')->label('العنوان')->required()->maxLength(80),
                ColorPicker::make('color')->label('لون الأيقونة')->helperText('للخدمات — فاضي ← لون تلقائي'),
                Textarea::make('text')->label('سطر وصف')->rows(2)->maxLength(200)->columnSpanFull(),
            ])
            ->columns(3)->reorderable()->collapsible()->defaultItems(0)
            ->itemLabel(fn (array $state) => $state['title'] ?? null)
            ->addActionLabel('إضافة عنصر')
            ->visible($is('services', 'features'));

        return [
            Section::make('الواجهة')->visible($is('hero'))->columns(2)->schema([
                TextInput::make('settings.highlight')->label('سطر ملوّن تحت العنوان')->maxLength(80)->placeholder('في مكان واحد'),
                TextInput::make('settings.badge')->label('شارة صغيرة فوق')->maxLength(80)->placeholder('لو فاضي ← العنوان من التواصل'),
                Toggle::make('settings.search')->label('صندوق البحث بالمقاس')->default(true)->live()->inline(false),
                Toggle::make('settings.buttons')->label('أزرار واتساب واتصال')->default(false)->inline(false),
                Select::make('settings.search_tabs')->label('تابات البحث')->multiple()->options(self::SEARCH_TABS)
                    ->default(array_keys(self::SEARCH_TABS))->visible(fn (Get $get) => (bool) $get('settings.search'))
                    ->withHelp('content.home.search'),
            ]),

            Toggle::make('settings.overlap')->label('الكروت تركب على الواجهة (تطلع لفوق شوية)')->inline(false)->visible($is('services')),
            $items,

            Section::make('العرض')->visible($is('categories', 'featured', 'brands'))->columns(3)->schema([
                ToggleButtons::make('settings.limit')->label('العدد')->inline()->grouped()
                    ->options([3 => '3', 4 => '4', 6 => '6', 8 => '8', 12 => '12'])->default(4),
                Toggle::make('settings.only_featured')->label('المميّزة بس (لو فيه)')->default(true)->inline(false)->visible($is('featured')),
                Toggle::make('settings.logos')->label('اللوجوهات (لو موجودة)')->default(true)->inline(false)->visible($is('brands')),
            ]),

            Section::make('الموقع والمواعيد')->visible($is('location'))->columns(2)->schema([
                Toggle::make('settings.hours')->label('مواعيد العمل')->default(true)->inline(false),
                Toggle::make('settings.map')->label('الخريطة (لو متسجّلة في التواصل)')->default(true)->inline(false),
            ]),

            Section::make('الزرار')->visible($is('banner', 'featured', 'categories'))->columns(2)->schema([
                TextInput::make('settings.button_label')->label('كلام الزرار')->maxLength(60)->placeholder('لو فاضي ← الكلام الافتراضي'),
                TextInput::make('settings.button_url')->label('الرابط')->maxLength(500)
                    ->placeholder('لو فاضي ← واتساب')->visible($is('banner'))
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if ($value && ! preg_match('~^(/|#|https?://|tel:)~i', $value)) {
                            $fail('الرابط لازم يبدأ بـ / أو # أو https:// أو tel:');
                        }
                    }),
                IconPicker::make('settings.icon')->visible($is('banner')),
            ]),

            Section::make('المحتوى')->visible($is('text'))->schema([
                RichEditor::make('settings.content')->hiddenLabel()->toolbarButtons([
                    'bold', 'italic', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote',
                ]),
            ]),
        ];
    }

    // ───────────────────────────── الموقع

    /** البيانات اللي الـ view محتاجها — null ← البلوك مش هيظهر (مفيش محتوى) */
    public static function data(HomeBlock $block): ?array
    {
        return rescue(fn () => match ($block->type) {
            'hero' => self::hero($block),
            'services', 'features' => self::items($block),
            'categories' => self::categories($block),
            'featured' => self::featured($block),
            'brands' => self::brands($block),
            'location' => ['contact' => Site::data()['contact']],
            'videos' => ($v = Site::data()['videos'])['items'] ? $v : null,
            'banner' => ['url' => $block->opt('button_url') ?: Site::whatsapp($block->title)],
            'text' => filled($block->opt('content')) ? [] : null,
            default => null,
        }, null, true);
    }

    private static function hero(HomeBlock $b): array
    {
        $tabs = array_values(array_intersect(array_keys(self::SEARCH_TABS), (array) $b->opt('search_tabs', array_keys(self::SEARCH_TABS))));

        return [
            'badge' => $b->opt('badge') ?: Site::data()['contact']['address'],
            'tabs' => $b->opt('search', true) ? $tabs : [],
            'wa' => Site::whatsapp(),
            'sizes' => [
                'width' => range(135, 335, 10),
                'ratio' => range(25, 85, 5),
                'diameter' => range(12, 24),
            ],
            'pcd' => self::options('pcd'),
        ];
    }

    private static function items(HomeBlock $b): ?array
    {
        $items = array_values(array_filter((array) $b->opt('items', []), fn ($i) => filled($i['title'] ?? null)));
        foreach ($items as $n => &$item) {
            $item['color'] = ($item['color'] ?? null) ?: self::PALETTE[$n % count(self::PALETTE)];
        }

        return $items ? ['items' => $items] : null;
    }

    private static function categories(HomeBlock $b): ?array
    {
        $model = 'Modules\\Catalog\\Models\\Category';
        if (! class_exists($model)) {
            return null;
        }

        $cats = $model::visible()->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')
            ->limit((int) $b->opt('limit', 6))->get();

        $out = [];
        foreach ($cats as $n => $c) {
            $out[] = [
                'name' => $c->name,
                'text' => $c->description,
                'icon' => $c->icon,
                'color' => self::PALETTE[$n % count(self::PALETTE)],
                'url' => Route::has('catalog.category') ? route('catalog.category', $c->slug) : Site::whatsapp('عايز أسأل عن ' . $c->name),
            ];
        }

        return $out ? ['items' => $out] : null;
    }

    private static function featured(HomeBlock $b): ?array
    {
        $model = 'Modules\\Catalog\\Models\\Item';
        if (! class_exists($model)) {
            return null;
        }

        $base = fn () => $model::query()->where('status', 'available')->with(['brand', 'condition', 'media'])
            ->latest('published_at')->latest('id');
        $limit = (int) $b->opt('limit', 4);

        $items = $b->opt('only_featured', true) ? $base()->where('is_featured', true)->limit($limit)->get() : collect();
        if ($items->isEmpty()) {
            $items = $base()->limit($limit)->get();
        }

        $out = $items->map(fn ($i) => [
            'title' => $i->title,
            'code' => $i->code,
            'brand' => $i->brand?->name,
            'badge' => $i->condition?->name,
            'badge_color' => $i->condition?->color ?: '#16A34A',
            'image' => $i->coverUrl('thumb'),
            'url' => Route::has('catalog.item') ? route('catalog.item', $i->slug) : null,
            'wa' => Site::whatsapp('مهتم بـ ' . $i->title . ' — كود ' . $i->code),
        ])->all();

        return $out ? ['items' => $out] : null;
    }

    private static function brands(HomeBlock $b): ?array
    {
        $model = 'Modules\\Catalog\\Models\\Brand';
        if (! class_exists($model)) {
            return null;
        }

        $brands = $model::query()->where('is_visible', true)->orderBy('sort_order')->orderBy('name')
            ->limit((int) $b->opt('limit', 12))->get(['name', 'logo']);

        $out = $brands->map(fn ($br) => [
            'name' => $br->name,
            'logo' => ($b->opt('logos', true) && $br->logo) ? \Illuminate\Support\Facades\Storage::disk('public')->url($br->logo) : null,
        ])->all();

        return $out ? ['items' => $out] : null;
    }

    /** اختيارات خاصية من الكتالوج (مثلًا PCD) */
    private static function options(string $key): array
    {
        $model = 'Modules\\Catalog\\Models\\Attribute';

        return class_exists($model)
            ? rescue(fn () => $model::where('key', $key)->first()?->options()->pluck('value')->all() ?? [], [], false)
            : [];
    }

    // ───────────────────────────── البداية

    /** البلوكات الافتراضية (نفس التصوّر المتفق عليه) — HomeBlocksSeeder بيعملها لو الجدول فاضي */
    public static function defaults(): array
    {
        return [
            ['type' => 'hero', 'title' => 'كاوتش وجنوط وضبط زوايا', 'subtitle' => 'دوّر بالمقاس أو بنوع عربيتك، واطلب على واتساب في ثانية.',
                'background' => 'dark', 'settings' => ['highlight' => 'في مكان واحد', 'search' => true, 'search_tabs' => array_keys(self::SEARCH_TABS)]],
            ['type' => 'services', 'title' => null, 'background' => 'default', 'settings' => ['overlap' => true, 'items' => [
                ['icon' => 'steering-wheel', 'title' => 'ضبط زوايا', 'text' => 'لثبات العربية وعمر أطول للكاوتش.', 'color' => '#2563EB'],
                ['icon' => 'scales', 'title' => 'ترصيص', 'text' => 'من غير رعشة في الدركسيون على السرعات العالية.', 'color' => '#0D9488'],
                ['icon' => 'tire', 'title' => 'تركيب كاوتش', 'text' => 'فك وتركيب ونفخ وفحص الصبابات.', 'color' => '#EA580C'],
                ['icon' => 'wrench', 'title' => 'إصلاح جنوط', 'text' => 'عدل الجنط ودهان وتلميع.', 'color' => '#7C3AED'],
            ]]],
            ['type' => 'categories', 'eyebrow' => 'تصفّح', 'title' => 'الأقسام', 'background' => 'default', 'settings' => ['limit' => 6]],
            ['type' => 'featured', 'eyebrow' => 'وصل حديثًا', 'title' => 'أصناف مميزة', 'background' => 'default', 'settings' => ['limit' => 4, 'only_featured' => true]],
            ['type' => 'brands', 'title' => null, 'background' => 'default', 'settings' => ['limit' => 12, 'logos' => true]],
            ['type' => 'features', 'title' => null, 'background' => 'dark', 'settings' => ['items' => [
                ['icon' => 'shield-check', 'title' => 'ضمان على الشغل', 'text' => 'كل صنف وكل خدمة مكتوب ضمانها قدامك.'],
                ['icon' => 'steering-wheel', 'title' => 'خبرة في الزوايا', 'text' => 'الاسم اللي الناس بتقوله: الخضري بتاع الزوايا.'],
                ['icon' => 'whatsapp-logo', 'title' => 'رد سريع على واتساب', 'text' => 'ابعت المقاس واحنا نقولك المتاح فورًا.'],
            ]]],
            ['type' => 'videos', 'title' => null, 'background' => 'white', 'settings' => []],
            ['type' => 'location', 'eyebrow' => 'زورنا', 'title' => 'الموقع والمواعيد', 'background' => 'default', 'settings' => ['hours' => true, 'map' => true]],
        ];
    }
}
