{{-- 📸 (S-5 · H-2) شغل مرتبط — ['item' => id] · ['service' => id] · ['cars' => [ids]] (نتيجة اختار لعربيتك) — فاضي = مش بيظهر --}}
@php
    $jobs = class_exists(\Modules\Services\Models\InstalledJob::class) ? rescue(fn () => \Modules\Services\Models\InstalledJob::query()->visible()
        ->when($item ?? null, fn ($q, $id) => $q->where('item_id', $id))
        ->when($service ?? null, fn ($q, $id) => $q->where('service_id', $id))
        ->when($cars ?? null, fn ($q, $ids) => $q->whereIn('car_id', (array) $ids))
        ->with(['service', 'item.category', 'car.make'])->limit(4)->get(), collect(), false) : collect();
    $heading = ($item ?? null) ? t('jobs.on_car', 'شوفه على عربية') : (($cars ?? null) ? t('jobs.same_car', 'ركّبنا لنفس العربية') : t('jobs.done', 'شغل اتعمل'));
@endphp
@if (($item ?? null) || ($service ?? null) || ($cars ?? null))
    @if ($jobs->isNotEmpty())
        <div style="margin-top:28px">
            <div class="head"><h2>{{ $heading }}</h2>
                @if (Route::has('jobs.index'))<a class="btn b-soft" href="{{ route('jobs.index') }}">{{ t('jobs.more', 'كل الشغل') }}</a>@endif</div>
            <div class="job-grid">@foreach ($jobs as $job)@include('site.jobs.card', ['job' => $job, 'withItem' => ! ($item ?? null)])@endforeach</div>
        </div>
    @endif
@endif
