<?php

namespace Modules\Catalog\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;

/**
 * 🗂️ صفحة القسم (STEP 16) — شكل النموذج: تابات الأقسام الفرعية · فلاتر من خصائص القسم · الحالة · "بتقرير فحص" · ترتيب · صفحات.
 * الفلاتر في الرابط: ?f[tire_width]=205&f[tire_ratio]=55&c=import&checked=1&sort=size&page=2
 * F-87: أكتر من قيمة لنفس الفلتر = "أو": ?f[rim_d][]=13&f[rim_d][]=14 (أو ?f[rim_d]=13,14 — اللينك القديم بقيمة واحدة زي ما هو)
 * القيم في الفلاتر = الموجودة فعلًا في أصناف القسم الظاهرة (مفيش اختيار يطلّع صفر).
 * فاضي ← فورم "بلّغني لما ييجي" (STEP 18) أو واتساب.
 */
final class CategoryListing
{
    public const PER_PAGE = 24;

    public static function show(Request $request, Category $category)
    {
        return view('site.catalog.category', self::build($request, $category));
    }

    public static function build(Request $request, Category $category): array
    {
        $chain = array_merge($category->ancestors(), [$category]);
        $ids = array_merge([$category->id], $category->descendantIds());
        $base = fn () => Storefront::query()->where(fn (Builder $w) => $w->whereIn('primary_category_id', $ids)
            ->orWhereHas('extraCategories', fn ($e) => $e->whereIn('categories.id', $ids)));

        // ── الفلاتر المتاحة
        $attrs = $category->effectiveAttributes()->filter(fn (Attribute $a) => $a->show_in_filter)->values();
        $itemIds = $base()->pluck('items.id')->all();
        $filters = $sizeOpts = [];
        foreach ($attrs as $a) {
            $options = self::options($a, $itemIds);
            if ($options) {
                $sizeOpts[$a->key] = ['attr' => $a, 'label' => $a->name, 'options' => $options];   // FIX-129: أزرار المقاس تظهر حتى لو مقاس واحد
            }
            if (count($options) > 1 || filled($request->input("f.{$a->key}"))) {
                $filters[$a->key] = ['attr' => $a, 'label' => $a->name, 'options' => $options];
            }
        }

        // ── المختار
        $selected = collect((array) $request->input('f', []))
            ->only(array_keys($filters))->map(fn ($v) => self::values($v))->filter()->all();   // F-87: [key => [قيم]]
        $conditionKey = (string) $request->input('c', '');
        $checked = $request->boolean('checked');
        $sort = in_array($request->input('sort'), ['new', 'old', 'size'], true) ? $request->input('sort') : 'new';

        $q = $base();
        foreach ($selected as $key => $value) {
            self::applyFilter($q, $filters[$key]['attr'], $value);
        }
        $conditions = Condition::query()->where('is_visible', true)->whereIn('id', $base()->select('condition_id'))->orderBy('sort_order')->get();
        if ($conditionKey !== '' && ($cond = $conditions->firstWhere('key', $conditionKey))) {
            $q->where('condition_id', $cond->id);
        } else {
            $conditionKey = '';
        }
        $hasInspected = $base()->whereHas('inspection', fn ($i) => $i->where('skipped', false))->exists();
        if ($checked) {
            $q->whereHas('inspection', fn ($i) => $i->where('skipped', false));
        }

        // ── الترتيب (المقاس = أول خاصية رقمية في الفلاتر)
        $sizeAttr = collect($filters)->first(fn ($f) => $f['attr']->type === 'number')['attr'] ?? null;
        match (true) {
            $sort === 'size' && $sizeAttr => $q->orderBy(DB::table('item_attribute_values')->selectRaw('MIN(value_number)')
                ->whereColumn('item_id', 'items.id')->where('attribute_id', $sizeAttr->id))->orderByDesc('items.id'),
            $sort === 'old' => $q->oldest('published_at')->oldest('items.id'),
            default => $q->latest('published_at')->latest('items.id'),
        };

        $page = $q->paginate(self::PER_PAGE)->withQueryString();
        $cards = $page->getCollection()->map(fn ($item) => Storefront::card($item))->all();

        // ── التابات: أولاد القسم، ولو مالوش ← إخواته
        $tabsParent = $category->children()->where('is_visible', true)->exists() ? $category : ($category->parent ?? $category);
        $tabs = [];
        if ($tabsParent->children()->where('is_visible', true)->exists()) {
            $tabs[] = ['label' => t('store.cat.all', 'الكل'), 'url' => Storefront::categoryUrl($tabsParent), 'on' => $category->is($tabsParent)];
            foreach ($tabsParent->children()->where('is_visible', true)->get() as $child) {
                $tabs[] = ['label' => $child->name, 'url' => Storefront::categoryUrl($child), 'on' => $category->is($child)];
            }
        }

        $summary = collect($selected)->map(fn ($v, $k) => self::label($filters[$k]['attr'], $v, $filters[$k]['options']))->values()
            ->when($conditionKey, fn ($c) => $c->push($conditions->firstWhere('key', $conditionKey)?->name))
            ->when($checked, fn ($c) => $c->push(t('store.cat.checked', 'بتقرير فحص')))->implode(' · ');

        return [
            'category' => $category,
            'crumbs' => array_merge([[t('nav.home', 'الرئيسية'), url('/')]], array_map(fn (Category $c) => [$c->name, $c->is($category) ? null : Storefront::categoryUrl($c)], $chain)),
            'url' => Storefront::categoryUrl($category),
            'tabs' => $tabs,
            'filters' => $filters,
            'sizeBar' => SizeBar::build($request, $category, $sizeOpts, $itemIds),   // FIX-128
            'selected' => $selected,
            'conditions' => $conditions,
            'conditionKey' => $conditionKey,
            'hasInspected' => $hasInspected,
            'checked' => $checked,
            'sort' => $sort,
            'canSortSize' => (bool) $sizeAttr,
            'page' => $page,
            'cards' => $cards,
            'filtered' => $selected || $conditionKey || $checked,
            'summary' => $summary,
            'notify' => Route::has('store.notify'),
            'notifyConditions' => $category->effectiveConditions()->where('is_visible', true)->pluck('name', 'id')->all(),
            'notifyFilters' => array_map(fn ($v) => implode(',', $v), $selected),   // بلّغني: "13,14" نص (NotifyMatcher بيفهمه)
        ];
    }

    /** القيم الموجودة فعلًا (الصنف أو نسخه الظاهرة) → [value => label] */
    public static function options(Attribute $a, array $itemIds): array
    {
        if (! $itemIds) {
            return [];
        }
        $rows = collect();
        foreach (['item' => 'item_attribute_values', 'variant' => 'variant_attribute_values'] as $kind => $table) {
            $q = DB::table("{$table} as v")->where('v.attribute_id', $a->id);
            if ($kind === 'item') {
                $q->whereIn('v.item_id', $itemIds);
            } else {
                $q->join('item_variants as iv', 'iv.id', '=', 'v.variant_id')->whereIn('iv.item_id', $itemIds)
                    ->where('iv.is_visible', true)->whereNull('iv.deleted_at');
            }
            $rows = $rows->merge(match ($a->type) {
                'select', 'multiselect' => $q->join('attribute_options as o', 'o.id', '=', 'v.option_id')
                    ->select('o.value', 'o.label', 'o.sort_order')->distinct()->get()
                    ->map(fn ($r) => ['value' => $r->value, 'label' => $r->label ?: $r->value, 'sort' => $r->sort_order]),
                'number' => $q->whereNotNull('v.value_number')->distinct()->pluck('v.value_number')
                    ->map(fn ($n) => ['value' => self::num($n), 'label' => self::num($n) . ($a->unit ? ' ' . $a->unit : ''), 'sort' => (float) $n]),
                'boolean' => $q->where('v.value_number', 1)->exists() ? collect([['value' => '1', 'label' => t('store.yes', 'أيوه'), 'sort' => 1]]) : collect(),
                default => $q->whereNotNull('v.value_text')->distinct()->limit(60)->pluck('v.value_text')
                    ->map(fn ($t) => ['value' => $t, 'label' => $t, 'sort' => $t]),
            });
        }

        return $rows->unique('value')->sortBy('sort')->mapWithKeys(fn ($r) => [$r['value'] => $r['label']])->all();
    }

    /** الصنف بيطابق لو القيمة عنده هو أو عند نسخة ظاهرة منه */
    /** F-87: قيمة الفلتر ← قايمة قيم (array من الخانات، أو "13,14"، أو قيمة واحدة) */
    public static function values(mixed $v): array
    {
        $list = is_array($v) ? $v : explode(',', is_scalar($v) ? (string) $v : '');

        return array_slice(array_values(array_unique(array_filter(array_map(fn ($x) => is_scalar($x) ? trim((string) $x) : '', $list), fn ($x) => $x !== '' && mb_strlen($x) <= 60))), 0, 20);
    }

    /** الصنف بيطابق أي قيمة من القيم المختارة (أو) */
    public static function applyFilter(Builder $q, Attribute $a, string|array $value): void
    {
        $values = self::values($value);
        if (! $values) {
            return;
        }
        $match = function (QB $v) use ($a, $values) {
            $v->where('v.attribute_id', $a->id);
            match ($a->type) {
                'select', 'multiselect' => $v->whereIn('v.option_id', DB::table('attribute_options')->select('id')->where('attribute_id', $a->id)->whereIn('value', $values)),
                'number' => $v->where(function (QB $w) use ($values) {
                    foreach ($values as $n) {
                        $w->orWhereBetween('v.value_number', [(float) $n - 0.00005, (float) $n + 0.00005]);
                    }
                }),
                'boolean' => $v->where('v.value_number', $values[0] ? 1 : 0),
                default => $v->whereIn('v.value_text', $values),
            };
        };

        $q->where(fn (Builder $w) => $w
            ->whereExists(fn (QB $v) => $v->from('item_attribute_values as v')->whereColumn('v.item_id', 'items.id')->where($match))
            ->orWhereExists(fn (QB $v) => $v->from('variant_attribute_values as v')->join('item_variants as iv', 'iv.id', '=', 'v.variant_id')
                ->whereColumn('iv.item_id', 'items.id')->where('iv.is_visible', true)->whereNull('iv.deleted_at')->where($match)));
    }

    public static function label(Attribute $a, string|array $value, array $options): string
    {
        return $a->name . ' ' . implode(' أو ', array_map(fn ($v) => $options[$v] ?? $v, self::values($value)));
    }

    public static function num(mixed $n): string
    {
        return rtrim(rtrim(number_format((float) $n, 4, '.', ''), '0'), '.');
    }
}
