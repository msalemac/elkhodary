<?php

namespace Modules\Catalog\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemUnit;
use Modules\Catalog\Models\ItemVariant;
use Modules\System\Settings\VideoSettings;
use Modules\System\Support\Site;

/**
 * 🛞 صفحة الصنف (STEP 17) — شكل النموذج: معرض (سحب + تكبير) · الحالة والكود · النسخ (?v=) والوحدات (?u=) · المواصفات ·
 * تقرير الفحص (DOT + المداس + البنود) · الضمان · خدمات مع الطقم · استفسر/واتساب (وزرار ثابت على الموبايل) · ممكن يعجبك · مشاركة.
 * 🔒 مفيش تكلفة ولا تاجر ولا كود تاجر — أبدًا. الصنف المش ظاهر ← 404 (إلا للموظف: معاينة noindex).
 */
final class ItemPage
{
    public static function show(Request $request, Category $root, string $slug)
    {
        $item = Item::query()->where('slug', $slug)
            ->with(['condition', 'brand', 'category', 'media', 'inspection.wheels', 'units',
                'variants' => fn ($q) => $q->where('is_visible', true)->with('axisValues.attribute', 'axisValues.option')])
            ->first();
        if (! $item || ! CatalogRoutes::belongsToRoot($item, $root)) {
            return null;
        }

        $public = in_array($item->status, Storefront::PUBLIC_STATUSES, true) && ! $item->is_training;
        // STEP 21b (01 §13): الطقم المباع يفضل برابطه وعليه "اتباع" + "عايز زيه؟" — إلا لو اتقفل من المظهر ← الموقع والتطبيق
        $sold = $item->status === 'sold' && ! $item->is_training
            && (rescue(fn () => app(\Modules\System\Settings\StoreSettings::class)->sold_mode, 'show', false) ?? 'show') === 'show';
        if (! $public && ! $sold && ! CatalogRoutes::staff()) {
            abort(404);
        }

        return view('site.catalog.item', self::build($request, $item, $public || $sold) + ['sold' => $sold]);
    }

    public static function build(Request $request, Item $item, bool $public = true): array
    {
        $chain = $item->category ? array_merge($item->category->ancestors(), [$item->category]) : [];
        $root = $chain[0] ?? null;
        $base = Storefront::itemUrl($item);

        // ── النسخ والوحدات (اختيار بالرابط عشان الرسالة تبقى مظبوطة من غير JS)
        $variants = $item->variants->filter(fn (ItemVariant $v) => $v->axisValues->isNotEmpty())->values();
        $variant = $variants->firstWhere('id', $request->integer('v')) ?? $variants->firstWhere('is_default', true) ?? $variants->first();
        $units = $item->units->filter(fn (ItemUnit $u) => $u->sellable)->values();
        $unit = $units->firstWhere('id', $request->integer('u')) ?? $units->firstWhere('is_base', true) ?? $units->first();
        $link = fn (array $q) => $base . (($p = http_build_query(array_filter(array_merge(['v' => $variant?->id, 'u' => $unit?->id], $q)))) ? '?' . $p : '');

        $code = $variants->count() > 1 && $variant ? $variant->sku : $item->code;
        $what = trim($item->title . ($variant && $variants->count() > 1 ? ' — ' . self::variantLabel($variant) : '') . ($unit && $units->count() > 1 ? ' (' . $unit->name . ')' : ''));
        $offer = $item->status !== 'sold' ? \Modules\Catalog\Models\Offer::bestFor($item) : null;   // O-1: الموظف يعرف إن العميل جاي على عرض
        $what .= $offer ? ' — ' . t('offer.in_message', 'عليه عرض: :o', ['o' => $offer->label()]) : '';
        $wa = Site::whatsapp(t('store.ask.message', 'السلام عليكم، بسأل على :title (كود :code)', ['title' => $what, 'code' => $code]));

        // ── المعرض
        $gallery = $item->getMedia('images')->map(fn ($m) => [
            'web' => $m->hasGeneratedConversion('web') ? $m->getUrl('web') : $m->getUrl(),
            'thumb' => $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : $m->getUrl(),
            'large' => $m->hasGeneratedConversion('web') ? $m->getUrl('web') : $m->getUrl(),
        ])->values()->all();

        // ── الفيديو
        $video = null;
        if (filled($item->video_url)) {
            $yt = VideoSettings::youtubeId($item->video_url);
            $video = $yt ? ['embed' => 'https://www.youtube-nocookie.com/embed/' . $yt] : ['link' => $item->video_url];
        } elseif ($m = $item->getFirstMedia('video')) {
            $video = ['mp4' => $m->getUrl()];
        }

        // ── المواصفات (+ قيم النسخة المختارة)
        $specs = Storefront::specs($item);
        if ($variant) {
            foreach ($variant->axisValues as $av) {
                if ($av->attribute?->show_in_specs) {
                    $specs[] = [$av->attribute->name, $av->display() . ($av->attribute->unit && $av->value_number !== null ? ' ' . $av->attribute->unit : ''), $av->attribute->key];
                }
            }
        }
        if ($item->brand) {
            array_unshift($specs, [t('store.item.brand', 'الماركة'), $item->brand->name]);
        }
        if ($item->sale_mode === 'set_only' && $item->set_size) {
            $specs[] = [t('store.item.sale', 'البيع'), t('store.item.set_only', 'طقم كامل (:n قطع)', ['n' => $item->set_size])];
        }

        // ── خدمات مع الطقم (من النصوص حسب القسم الجذر)
        $servicesText = $root ? t('store.item.services.' . ($root->key ?: 'other'), match ($root->key) {
            'tires' => 'فك وتركيب، ترصيص Hunter، ضبط زوايا، بلوف جديدة',
            'rims' => 'تركيب، ترصيص Hunter، ضبط زوايا، حساسات TPMS',
            default => 'تركيب في المركز',
        }) : '';

        $related = Storefront::query()->where('items.id', '!=', $item->id)
            ->when($item->primary_category_id, fn ($q) => $q->where('primary_category_id', $item->primary_category_id))
            ->latest('published_at')->limit(4)->get()->map(fn ($i) => Storefront::card($i))->all();

        return [
            'item' => $item,
            'public' => $public,
            'card' => Storefront::card($item),
            'crumbs' => array_merge([[t('nav.home', 'الرئيسية'), url('/')]], array_map(fn (Category $c) => [$c->name, Storefront::categoryUrl($c)], $chain), [[$item->code, null]]),
            'url' => $base,
            'code' => $code,
            'gallery' => $gallery,
            'video' => $video,
            'variants' => $variants->count() > 1 ? $variants->map(fn ($v) => ['label' => self::variantLabel($v), 'url' => $link(['v' => $v->id]), 'on' => $v->is($variant)])->all() : [],
            'units' => $units->count() > 1 ? $units->map(fn ($u) => ['label' => $u->name, 'url' => $link(['u' => $u->id]), 'on' => $u->is($unit)])->all() : [],
            'specs' => $specs,
            'inspection' => self::inspection($item),
            'services' => array_values(array_filter(array_map('trim', preg_split('/[،,]/u', (string) $servicesText)))),
            'wa' => $wa,
            'price' => PublicPrice::for($item, $variants->count() > 1 ? $variant : null),   // PV-1
            'supplierCode' => PublicPrice::supplierCode($item, $variant),
            'ask' => ['title' => $what, 'code' => $code, 'img' => $gallery[0]['thumb'] ?? null, 'wa' => $wa, 'item' => $item->id],
            'phone' => Site::data()['contact']['phones'][0]['number'] ?? null,
            'related' => $related,
            // 🚗 "هيركب على عربيتي؟" + "يركب على: …" (STEP 26 — 01 §9.6)
            'fitment' => self::fitment($item),
            // "بلّغني" لطقم زيه (المباع): نفس القسم + خصائص الفلتر بتاعته
            'notifyCategory' => $item->category,
            'notifyFilters' => self::filterValues($item),
            'similarWa' => Site::whatsapp(t('store.sold.wa', 'السلام عليكم، شفت :title (كود :code) واتباع — عندكم زيه؟', ['title' => $item->title, 'code' => $item->code])),
            'share' => ['url' => $base, 'text' => $item->title . ' — ' . $item->code, 'wa' => 'https://wa.me/?text=' . rawurlencode($item->title . ' ' . $base)],
            'image' => $gallery[0]['web'] ?? null,
        ];
    }

    /** بيانات "هيركب على عربيتي؟" — بس للجنوط والكاوتش والإكسسوارات، ولما الأداة شغالة وفيه عربيات */
    public static function fitment(Item $item): ?array
    {
        return rescue(function () use ($item) {
            if (! class_exists(\Modules\Catalog\Support\Fitment\Engine::class) || ! \Modules\Catalog\Support\Fitment\Engine::settings()->finder_enabled
                || ! \Illuminate\Support\Facades\Route::has('fitment.api.check')) {
                return null;
            }
            $x = \Modules\Catalog\Support\Fitment\StockIndex::all()[$item->id] ?? null;
            if (! $x || ! in_array($x['root'], ['rims', 'tires', 'accessories'], true)) {
                return null;
            }
            $makes = \Modules\Catalog\Http\Controllers\FitmentController::makes();

            return $makes ? ['makes' => $makes, 'fits' => \Modules\Catalog\Support\Fitment\Engine::fitsCars($item), 'root' => $x['root']] : null;
        }, null, true);
    }

    /** قيم خصائص الفلتر للصنف ← نفس شكل ?f[] (عشان "بلّغني" بطقم زيه يتطابق لوحده) */
    public static function filterValues(Item $item): array
    {
        return rescue(fn () => \Modules\Catalog\Models\ItemAttributeValue::query()->with(['attribute', 'option'])
            ->where('item_id', $item->id)->get()
            ->filter(fn ($v) => $v->attribute?->show_in_filter)
            ->mapWithKeys(fn ($v) => [$v->attribute->key => match (true) {
                $v->option !== null => $v->option->value,
                $v->value_number !== null => CategoryListing::num($v->value_number),
                default => (string) $v->value_text,
            }])->filter(fn ($x) => $x !== '')->take(10)->all(), [], false);
    }

    /** "سُمك 15 مم · ألومنيوم" */
    public static function variantLabel(ItemVariant $v): string
    {
        return $v->axisValues->map(fn ($av) => $av->display() . ($av->attribute?->unit && $av->value_number !== null ? ' ' . $av->attribute->unit : ''))->implode(' · ');
    }

    /** تقرير الفحص للموقع (لو موجود ومش متخطّي) */
    public static function inspection(Item $item): ?array
    {
        $insp = $item->inspection;
        if (! $insp || $insp->skipped) {
            return null;
        }
        $warn = (int) (Inspection::settings()?->tread_warn_pct ?? 30);
        $wheels = $insp->wheels->sortBy('position')->map(fn ($w) => [
            'label' => t('store.insp.wheel', 'عجلة :n', ['n' => $w->position]),
            'mm' => $w->tread_mm !== null ? rtrim(rtrim(number_format((float) $w->tread_mm, 1, '.', ''), '0'), '.') : null,
            'pct' => $w->tread_pct,
            'low' => $w->tread_pct !== null && $w->tread_pct < $warn,
        ])->values()->all();
        $checks = array_values(array_filter((array) $insp->checks, fn ($c) => filled($c['label'] ?? null) && filled($c['value'] ?? null)));
        $data = [
            'dot' => $insp->dotCode(),
            'year' => $insp->dot_year,
            'dot_photo' => $insp->dot_photo ? Storage::disk('public')->url($insp->dot_photo) : null,
            'wheels' => $wheels,
            'checks' => $checks,
            'grade' => $insp->overall_grade,
            'repairs' => array_values(array_filter((array) $insp->repairs)),
            'notes' => $insp->notes,
        ];

        return array_filter($data, fn ($v) => filled($v)) ? $data : null;
    }
}
