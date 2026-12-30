<?php

namespace Modules\Services\Http\Controllers;

use Modules\Services\Models\InstalledJob;
use Modules\Services\Models\Service;

/** 📸 /our-work (S-5) — فلتر بالخدمة ?s=slug · 24 في الصفحة */
class JobsController
{
    public function index()
    {
        abort_unless(InstalledJob::query()->where('is_visible', true)->where('consent', true)->exists(), 404);
        $services = Service::query()->whereIn('id', InstalledJob::query()->where('is_visible', true)->where('consent', true)->whereNotNull('service_id')->select('service_id'))
            ->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $current = $services->firstWhere('slug', (string) request('s'));
        $jobs = InstalledJob::query()->visible()->with(['service:id,name,slug', 'item.category'])
            ->when($current, fn ($q) => $q->where('service_id', $current->id))->paginate(24)->withQueryString();

        return view('site.jobs.index', ['jobs' => $jobs, 'services' => $services, 'current' => $current]);
    }

    /** FIX-132: /our-work/{id} — الصور كلها + الفيديو + التفاصيل + شغل شبهه */
    public function show(int $job)
    {
        $job = InstalledJob::query()->visible()->with(['service:id,name,slug', 'item.category', 'car'])->findOrFail($job);
        $more = InstalledJob::query()->visible()->with(['service:id,name,slug', 'item.category'])->whereKeyNot($job->id)
            ->reorder()->orderByRaw('service_id <=> ? desc', [$job->service_id])->orderByDesc('done_at')->orderByDesc('id')->limit(3)->get();   // نفس الخدمة الأول

        return view('site.jobs.show', ['job' => $job, 'more' => $more]);
    }
}
