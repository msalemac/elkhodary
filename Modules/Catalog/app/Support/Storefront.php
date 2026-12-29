<?php

namespace Modules\Catalog\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\ItemAttributeValue;
use Modules\System\Support\Site;

/**
 * 🛞 الكتالوج للموقع (STEP 14+) — مكان واحد لكل اللي العميل بيشوفه من الأصناف.
 * 🔒 مفيش هنا أي تكلفة أو تاجر أو كود تاجر — أبدًا (الملف 01: الحسابات سرية).
 */
final class Storefront
{
    /** الحالات اللي بتظهر للعميل */
    public const PUBLIC_STATUSES = ['available', 'reserved'];

    /** الأصناف الظاهرة: متاح/محجوز · مش تدريب · مش محذوفة */
    public static function query(): Builder
    {
        return Item::query()
            ->whereIn('status', self::PUBLIC_STATUSES)
            ->where('is_training', false)
            ->with(['condition', 'brand', 'category', 'media', 'inspection.wheels']);
    }

    // ───────────────────────────── الروابط

    /** /كاوتش/استيراد … (مسار القسم بالـ slugs من الجذر) */
    public static function categoryUrl(Category $category): string
    {
        $slugs = array_map(fn (Category $c) => $c->slug, array_merge($category->ancestors(), [$category]));

        return url('/' . implode('/', array_map('rawurlencode', $slugs)));
    }

    /** /{قسم الجذر}/{slug الصنف} */
    public static function itemUrl(Item $item, ?int $variantId = null): string
    {
        $root = $item->category ? (array_merge($item->category->ancestors(), [$item->category])[0]) : null;

        return url('/' . rawurlencode($root?->slug ?? 'p') . '/' . rawurlencode($item->slug)) . ($variantId ? '?v=' . $variantId : '');
    }

    public static function whatsapp(Item $item): ?string
    {
        return Site::whatsapp(t('store.ask.message', 'السلام عليكم، بسأل على :title (كود :code)', ['title' => $item->title, 'code' => $item->code]));
    }

    // ───────────────────────────── الكارت

    /** كل اللي الكارت محتاجه (مصفوفة بسيطة — الـ view مالوش دعوة بالموديلات) */
    public static function card(Item $item): array
    {
        $insp = $item->relationLoaded('inspection') ? $item->inspection : null;
        $badges = [];
        if ($item->status !== 'sold' && ($offer = \Modules\Catalog\Models\Offer::bestFor($item))) {   // O-1
            $badges[] = ['label' => $offer->label(), 'color' => \Modules\System\Support\Brand::forWhiteText($offer->badge_color), 'class' => 'offer'];
        }
        if ($item->status === 'reserved') {
            $badges[] = ['label' => t('store.badge.reserved', 'محجوز'), 'class' => 'res'];
        }
        if ($insp && ! $insp->skipped) {
            $badges[] = ['label' => t('store.badge.checked', 'تم الفحص'), 'class' => 'chk'];
        }
        if ($item->condition) {
            $badges[] = ['label' => $item->condition->name, 'color' => $item->condition->color ? \Modules\System\Support\Brand::forWhiteText($item->condition->color) : null];
        }

        return [
            'id' => $item->id,
            'code' => $item->code,
            'title' => $item->title,
            'brand' => $item->brand?->name,
            'url' => self::itemUrl($item),
            'image' => $item->coverUrl('thumb'),
            'image_large' => $item->coverUrl('web'),
            'badges' => $badges,
            'chips' => array_values(array_filter(array_merge(self::cardValues($item), [
                $item->sale_mode === 'set_only' && $item->set_size ? t('store.set_of', 'طقم :n', ['n' => $item->set_size]) : null,
            ]))),
            'summary' => Inspection::summary($insp),
            'video' => filled($item->video_url ?? null) || $item->getFirstMedia('video') !== null,
            'wa' => self::whatsapp($item),
            'price' => PublicPrice::for($item),   // PV-1: null = مستخبي
        ];
    }

    /** قيم الخصائص المعلّمة "تظهر في الكارت" */
    public static function cardValues(Item $item): array
    {
        return self::values($item, 'show_in_card')->pluck('value')->all();
    }

    /** المواصفات (للصفحة): [[name, value], …] بالترتيب */
    public static function specs(Item $item): array
    {
        // [الاسم, القيمة, مفتاح الخاصية] — المفتاح للـ ⓘ (attr.{key}) في صفحة الطقم (FIX-41)
        return self::values($item, 'show_in_specs')->map(fn ($r) => [$r['name'], $r['value'], $r['key'] ?? null])->all();
    }

    private static function values(Item $item, string $flag): Collection
    {
        $rows = ItemAttributeValue::query()->with(['attribute', 'option'])
            ->where('item_id', $item->id)->get()
            ->filter(fn ($v) => $v->attribute && $v->attribute->{$flag});

        return $rows->groupBy('attribute_id')->map(function (Collection $group) {
            $attr = $group->first()->attribute;
            $parts = $group->map(fn ($v) => match (true) {
                $v->option !== null => $v->option->display(),
                $attr->type === 'boolean' => $v->value_number ? t('yes', 'نعم') : t('no', 'لا'),
                $v->value_number !== null => ItemAttributes::formatNumber($v->value_number, $attr),
                default => (string) $v->value_text,
            })->filter(fn ($s) => $s !== '')->implode('، ');

            return ['sort' => $attr->sort_order, 'key' => $attr->key, 'name' => $attr->name, 'value' => $parts . ($parts !== '' && $attr->unit ? ' ' . $attr->unit : '')];
        })->filter(fn ($r) => $r['value'] !== '')->sortBy('sort')->values();
    }

    /** FIX-95: المحرر بيسيب <p></p> أو &nbsp; لما الخانة تتمسح — نعتبرها فاضية عشان الصندوق ما يظهرش */
    public static function hasHtml(?string $html): bool
    {
        $text = html_entity_decode(strip_tags((string) $html, '<img><iframe><video>'), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $text)) !== '';
    }

    /** HTML من المحرر (وصف الصنف، نص السيو للقسم) بعد التنضيف — مفيش سكريبت ولا أحداث (STEP 20) */
    public static function safeHtml(?string $html): string
    {
        $html = (string) $html;

        return \Illuminate\Support\Str::hasMacro('sanitizeHtml')
            ? (string) \Illuminate\Support\Str::of($html)->sanitizeHtml()
            : preg_replace('/href\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*\1/i', 'href="#"', preg_replace('/\s(on\w+|style)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', strip_tags($html, '<p><br><h2><h3><h4><strong><b><em><i><u><a><ul><ol><li><blockquote><table><thead><tbody><tr><th><td>')));
    }
}
