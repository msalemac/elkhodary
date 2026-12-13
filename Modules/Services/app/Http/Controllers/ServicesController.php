<?php

namespace Modules\Services\Http\Controllers;

use Modules\Services\Models\Service;
use Modules\Services\Models\ServiceCategory;

/** 🔧 صفحات الخدمات في الموقع (S-2): /services · /services/{slug} — الفاضي بيستخبى */
class ServicesController
{
    public function index()
    {
        $cats = ServiceCategory::query()->where('is_visible', true)->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->where('is_visible', true)])->get()->filter(fn ($c) => $c->services->isNotEmpty())->values();
        abort_if($cats->isEmpty(), 404);

        return view('site.services.index', ['cats' => $cats]);
    }

    public function show(string $slug)
    {
        $service = Service::query()->visible()->where('slug', $slug)->with(['category', 'optionGroups.options'])->firstOrFail();
        $related = Service::query()->visible()->where('service_category_id', $service->service_category_id)->whereKeyNot($service->id)
            ->orderBy('sort_order')->limit(4)->get();

        return view('site.services.show', ['s' => $service, 'related' => $related]);
    }
}
