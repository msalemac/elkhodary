<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\Filament\Resources\Inquiries\InquiryResource;
use Modules\Catalog\Filament\Resources\NotifyRequests\NotifyRequestResource;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\NotifyRequest;
use Modules\Catalog\Support\Egypt;
use Modules\Catalog\Support\Phone;
use Modules\Catalog\Support\SearchRouter;
use Modules\Catalog\Support\StaffAlerts;
use Modules\Catalog\Support\Storefront;

/** 🛒 الموقع (STEP 18): البحث · "اطلب نكلمك" · "بلّغني لما ييجي" — الفورمات JSON (store.js data-ajax) */
class StoreController
{
    public function search(Request $request)
    {
        $result = SearchRouter::route((string) $request->query('q', ''));
        if (isset($result['redirect'])) {
            $this->logSearch($request, $result, 1);

            return redirect()->to($result['redirect']);
        }

        $page = isset($result['query'])
            ? $result['query']->latest('published_at')->paginate(24)->withQueryString()
            : null;
        if ($page && $page->currentPage() === 1) {
            $this->logSearch($request, $result, $page->total());
        }

        return view('site.catalog.search', [
            'q' => $result['q'] ?? '',
            'page' => $page,
            'cards' => $page ? $page->getCollection()->map(fn ($i) => Storefront::card($i))->all() : [],
            'categories' => Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->get()
                ->map(fn ($c) => ['name' => $c->name, 'url' => Storefront::categoryUrl($c), 'icon' => $c->icon])->all(),
        ]);
    }

    /** 🔎 اقتراحات وانت بتكتب (CLOSE-3) — JSON */
    public function suggest(Request $request): JsonResponse
    {
        return response()->json(SearchRouter::suggest((string) $request->query('q', '')))
            ->header('Cache-Control', 'public, max-age=300');
    }

    /** سجل البحث (CLOSE-3): من غير IP — وكود التاجر ما بيتسجّلش نفسه */
    private function logSearch(Request $request, array $result, int $results): void
    {
        rescue(fn () => \Illuminate\Support\Facades\DB::table('search_logs')->insert([
            'q' => ($result['kind'] ?? '') === 'supplier' ? '[كود تاجر]' : mb_substr(mb_strtolower((string) ($result['q'] ?? $request->query('q', ''))), 0, 80),
            'kind' => $result['kind'] ?? 'name', 'results' => $results, 'is_staff' => auth()->check(),
            'visitor' => substr(sha1($request->ip() . '|' . date('Y-m-d') . '|' . config('app.key')), 0, 16), 'created_at' => now(),
        ]), report: false);
    }

    /** 📍 /contact (STEP 19) */
    public function contact()
    {
        return view('site.contact');
    }

    /** 💳 /payments (STEP 19) — نفس مجموعات بوكس طرق الدفع في الرئيسية */
    public function payments()
    {
        $groups = class_exists(\Modules\Content\Support\HomeGrid::class) ? \Modules\Content\Support\HomeGrid::paymentGroups() : [];

        return view('site.payments', [
            'groups' => $groups,
            'wa' => \Modules\System\Support\Site::whatsapp(t('payments.wa', 'السلام عليكم، عايز أعرف تفاصيل التقسيط')),
        ]);
    }

    /** 🏷️ /offers (O-1) — العروض الشغالة + أصناف كل عرض */
    /** 🏬 FIX-103/105: المعرض — كل الأصناف · ?cat=قسم رئيسي ← نفس فلاتر صفحة القسم (المقاس والمواصفات والحالة) */
    public function shop(Request $request)
    {
        $tops = Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->get();
        $only = array_map('intval', (array) rescue(fn () => app(\Modules\System\Settings\StoreSettings::class)->shop_categories, [], false));
        if ($only) {
            $tops = $tops->whereIn('id', $only)->values();   // FIX-106: الأقسام اللي تظهر في المعرض
        }
        $cur = $tops->firstWhere('slug', (string) $request->query('cat'));
        if ($cur) {
            $data = \Modules\Catalog\Support\CategoryListing::build($request, $cur);

            return view('site.catalog.shop', array_merge($data, [
                'tops' => $tops, 'cur' => $cur, 'listing' => true, 'noSeo' => true, 'keep' => ['cat' => $cur->slug],
                'url' => route('store.shop', ['cat' => $cur->slug]),
            ]));
        }
        // FIX-106: "الكل" ليه فلاتر كمان — القسم + الحالة + بتقرير فحص (المقاسات بتظهر لما تختار قسم)
        $q = Storefront::query();
        $conditions = \Modules\Catalog\Models\Condition::query()->where('is_visible', true)
            ->whereIn('id', Storefront::query()->select('condition_id'))->orderBy('sort_order')->get();
        $cond = $conditions->firstWhere('key', (string) $request->query('c'));
        if ($cond) {
            $q->where('condition_id', $cond->id);
        }
        $hasInspected = Storefront::query()->whereHas('inspection', fn ($i) => $i->where('skipped', false))->exists();
        $checked = $hasInspected && $request->boolean('checked');
        if ($checked) {
            $q->whereHas('inspection', fn ($i) => $i->where('skipped', false));
        }
        $sort = $request->query('sort') === 'old' ? 'old' : 'new';
        $page = ($sort === 'old' ? $q->oldest('published_at') : $q->latest('published_at'))->paginate(24)->withQueryString();

        return view('site.catalog.shop', [
            'page' => $page,
            'cards' => $page->getCollection()->map(fn ($i) => Storefront::card($i))->all(),
            'tops' => $tops, 'cur' => null, 'listing' => false, 'sort' => $sort,
            'conditions' => $conditions, 'conditionKey' => $cond?->key ?? '', 'hasInspected' => $hasInspected, 'checked' => $checked,
        ]);
    }

    public function offers()
    {
        $offers = \Modules\Catalog\Models\Offer::live()->where('show_on_page', true)->values()->map(fn ($o) => [
            'offer' => $o,
            'cards' => $o->itemsQuery(\Modules\Catalog\Support\Storefront::query()->where('status', '!=', 'sold'))
                ->latest('published_at')->limit(12)->get()->map(fn ($i) => \Modules\Catalog\Support\Storefront::card($i))->all(),
        ])->filter(fn ($x) => $x['cards'] || $x['offer']->applies_to === 'all')->values();

        return view('site.offers', [
            'offers' => $offers,
            'wa' => \Modules\System\Support\Site::whatsapp(t('offer.wa', 'السلام عليكم، عايز أعرف تفاصيل العروض')),
        ]);
    }

    public function inquiry(Request $request): JsonResponse
    {
        $data = $this->validated($request, [
            'item_id' => ['nullable', 'integer'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:1000'],
            'source' => ['nullable', Rule::in(array_keys(Inquiry::SOURCES))],
            'preferred_time' => ['nullable', Rule::in(array_keys(Inquiry::TIMES))],
        ]);
        $item = ! empty($data['item_id']) ? Storefront::query()->find($data['item_id']) : null;
        $customer = Customer::touchFromContact($data['name'], $data['phone'], $data['governorate'] ?? null);

        $inquiry = Inquiry::create([
            'customer_id' => $customer->id, 'item_id' => $item?->id,
            'name' => $data['name'], 'phone' => $customer->phone, 'governorate' => $data['governorate'] ?? null,
            'subject' => $item ? $item->title . ' (' . $item->code . ')' : ($data['subject'] ?? null),
            'message' => $data['message'] ?? null, 'preferred_time' => $data['preferred_time'] ?? null, 'source' => $data['source'] ?? 'callback', 'ip' => $request->ip(),
        ]);

        StaffAlerts::send('ViewAny:Inquiry', 'استفسار جديد 📞', $inquiry->name . ($inquiry->subject ? ' — ' . $inquiry->subject : '')
            . ($inquiry->preferred_time ? ' · ' . (Inquiry::TIMES[$inquiry->preferred_time] ?? '') : ''),
            InquiryResource::getUrl('index'), 'danger');

        return response()->json(['message' => t('store.form.thanks', 'وصلنا طلبك، وهنكلمك في أقرب وقت.')]);
    }

    public function notify(Request $request): JsonResponse
    {
        $data = $this->validated($request, [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_visible', true)],
            'condition_id' => ['nullable', 'integer', Rule::exists('conditions', 'id')],
            'filters' => ['nullable', 'string', 'max:1000'],
        ]);
        $filters = collect((array) json_decode($data['filters'] ?? '[]', true))
            ->filter(fn ($v, $k) => is_string($k) && preg_match('/^[a-z0-9_]{1,50}$/', $k) && is_scalar($v) && mb_strlen((string) $v) <= 60)
            ->map(fn ($v) => (string) $v)->take(10)->all();
        $customer = Customer::touchFromContact($data['name'], $data['phone'], $data['governorate'] ?? null);

        $dup = NotifyRequest::active()->where('phone', $customer->phone)->where('category_id', $data['category_id'])
            ->where('condition_id', $data['condition_id'] ?? null)->get()->first(fn ($r) => (array) $r->filters == $filters);
        if (! $dup) {
            $r = NotifyRequest::create([
                'customer_id' => $customer->id, 'category_id' => $data['category_id'], 'condition_id' => $data['condition_id'] ?? null,
                'filters' => $filters ?: null, 'name' => $data['name'], 'phone' => $customer->phone,
                'governorate' => $data['governorate'] ?? null, 'expires_at' => now()->addDays(NotifyRequest::DAYS), 'ip' => $request->ip(),
            ]);
            StaffAlerts::send('ViewAny:NotifyRequest', 'طلب "بلّغني" جديد 🔔', $r->name . ' — ' . $r->wanted(), NotifyRequestResource::getUrl('index'));
        }

        return response()->json(['message' => t('store.notify.thanks', 'تمام، هنبلّغك على واتساب أول ما ييجي (الطلب ساري :d يوم).', ['d' => NotifyRequest::DAYS])]);
    }

    /** الاسم + الموبايل + المحافظة + فخ للبوتات */
    private function validated(Request $request, array $rules): array
    {
        if (filled($request->input('website'))) {
            throw ValidationException::withMessages(['name' => t('store.form.error', 'حصلت مشكلة، جرّب تاني.')]);
        }
        $data = $request->validate($rules + [
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:25', function ($attr, $value, $fail) {
                if (! Phone::valid((string) $value)) {
                    $fail(t('store.form.bad_phone', 'رقم الموبايل مش مظبوط.'));
                }
            }],
            'governorate' => ['nullable', Rule::in(Egypt::GOVERNORATES)],
        ], [], ['name' => t('store.form.name', 'الاسم'), 'phone' => t('store.form.phone', 'الموبايل')]);
        $data['name'] = trim(strip_tags($data['name']));

        return $data;
    }
}
