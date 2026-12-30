<?php

namespace Modules\Catalog\Support;

use Illuminate\Http\Request;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Item;

/**
 * 🧭 روابط الكتالوج على الموقع (STEP 16/17) — بتتسجّل في SiteRoutes من CatalogServiceProvider:
 *   /{قسم}/{قسم فرعي}/…   ← صفحة القسم
 *   /{قسم الجذر}/{slug الصنف} ← صفحة الصنف (STEP 17)
 * القسم المخفي ← 404 · الصنف المش ظاهر ← 404 (إلا للي داخل اللوحة: معاينة noindex)
 */
final class CatalogRoutes
{
    public static function resolve(Request $request, array $segments): mixed
    {
        $root = Category::query()->whereNull('parent_id')->where('slug', $segments[0])->first();
        if (! $root) {
            return null;
        }

        $current = $root;
        foreach (array_slice($segments, 1) as $i => $slug) {
            $child = Category::query()->where('parent_id', $current->id)->where('slug', $slug)->first();
            if ($child) {
                $current = $child;

                continue;
            }
            // آخر جزء ومش قسم ← صنف (تحت الجذر)
            if ($i === count($segments) - 2 && class_exists(ItemPage::class)) {
                return ItemPage::show($request, $root, $slug);
            }

            return null;
        }

        if (! $root->is_visible || ! $current->is_visible) {
            abort(404);
        }

        return CategoryListing::show($request, $current);
    }

    /** روابط الـ sitemap: الأقسام الظاهرة (وكل اللي فوقها ظاهر) + الأصناف الظاهرة لما صفحة الصنف تبقى موجودة */
    public static function sitemap(): array
    {
        $urls = [];
        foreach (Category::query()->where('is_visible', true)->orderBy('tree_path')->get() as $c) {
            if (collect($c->ancestors())->every(fn ($a) => $a->is_visible)) {
                $urls[] = ['loc' => Storefront::categoryUrl($c), 'lastmod' => $c->updated_at?->toAtomString()];
            }
        }
        if (class_exists(ItemPage::class)) {
            Storefront::query()->without(['media', 'inspection.wheels'])->orderBy('id')->each(function (Item $item) use (&$urls) {
                $urls[] = ['loc' => Storefront::itemUrl($item), 'lastmod' => $item->updated_at?->toAtomString()];
            });
        }
        // F-80: "اختار لعربيتك" وصفحة الأدوات وكل أداة · FIX-89: تواصل معانا وطرق الدفع
        foreach (['store.contact', 'store.payments', 'store.shop', 'fitment', 'fitment.tools', 'fitment.read', 'fitment.calculator', 'fitment.compare'] as $r) {
            $lockedTool = str_starts_with($r, 'fitment.') && rescue(fn () => (bool) \Modules\Catalog\Support\TireMath::settings()->tools_locked, false, false);   // FIX-137
            if (\Illuminate\Support\Facades\Route::has($r) && ! $lockedTool) {
                $urls[] = ['loc' => route($r), 'lastmod' => null];
            }
        }

        return $urls;
    }

    /** المعاينة: موظف داخل اللوحة */
    public static function staff(): bool
    {
        return auth()->check() && rescue(fn () => auth()->user()->can('ViewAny:Item') || auth()->user()->hasRole('developer'), false, false);
    }

    /** القسم ده تحت الجذر؟ (عشان الصنف ما يتفتحش من جذر غلط) */
    public static function belongsToRoot(Item $item, Category $root): bool
    {
        $cat = $item->category;

        return $cat && (array_merge($cat->ancestors(), [$cat])[0]?->id === $root->id);
    }
}
