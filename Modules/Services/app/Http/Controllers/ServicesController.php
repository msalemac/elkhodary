<?php

namespace Modules\Services\Http\Controllers;

use Modules\Services\Models\Service;
use Modules\Services\Models\ServiceCategory;

/** 🔧 صفحات الخدمات في الموقع (S-2): /services · /services/c/{قسم} (F-82) · /services/{slug} — الفاضي بيستخبى */
class ServicesController
{
    public function index()
    {
        $cats = ServiceCategory::query()->where('is_visible', true)->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->where('is_visible', true)])->get()->filter(fn ($c) => $c->services->isNotEmpty())->values();
        abort_if($cats->isEmpty(), 404);

        return view('site.services.index', ['cats' => $cats]);
    }

    /** F-82: قسم خدمات لوحده (نفس شكل /services بس قسم واحد) */
    public function category(string $slug)
    {
        $cat = ServiceCategory::query()->where('is_visible', true)->where('slug', $slug)
            ->with(['services' => fn ($q) => $q->where('is_visible', true)])->first();
        if (! $cat) {
            return \Modules\Services\Support\ServiceLinks::redirectFor('/services/c/' . $slug) ?? abort(404);
        }
        abort_if($cat->services->isEmpty(), 404);

        return view('site.services.index', ['cats' => collect([$cat]), 'single' => $cat]);
    }

    public function show(string $slug)
    {
        $service = Service::query()->visible()->where('slug', $slug)->with(['category', 'optionGroups.options'])->first();
        if (! $service) {
            // F-82: رابط قديم (عربي أو اتغيّر) ← تحويل 301 للجديد
            return \Modules\Services\Support\ServiceLinks::redirectFor('/services/' . $slug) ?? abort(404);
        }
        $related = Service::query()->visible()->where('service_category_id', $service->service_category_id)->whereKeyNot($service->id)
            ->orderBy('sort_order')->limit(4)->get();

        return view('site.services.show', ['s' => $service, 'related' => $related]);
    }
}
