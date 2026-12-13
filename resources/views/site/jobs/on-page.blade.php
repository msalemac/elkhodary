{{-- 📸 (S-5) شغل مرتبط — @include('site.jobs.on-page', ['item' => id]) أو ['service' => id] — فاضي = مش بيظهر --}}
@php
    $jobs = class_exists(\Modules\Services\Models\InstalledJob::class) ? rescue(fn () => \Modules\Services\Models\InstalledJob::query()->visible()
        ->when($item ?? null, fn ($q, $id) => $q->where('item_id', $id))
        ->when($service ?? null, fn ($q, $id) => $q->where('service_id', $id))
        ->with(['service', 'item.category'])->limit(4)->get(), collect(), false) : collect();
@endphp
@if (($item ?? null) || ($service ?? null))
    @if ($jobs->isNotEmpty())
        <div style="margin-top:28px">
            <div class="head"><h2>{{ ($item ?? null) ? t('jobs.on_car', 'شوفه على عربية') : t('jobs.done', 'شغل اتعمل') }}</h2>
                @if (Route::has('jobs.index'))<a class="btn b-soft" href="{{ route('jobs.index') }}">{{ t('jobs.more', 'كل الشغل') }}</a>@endif</div>
            <div class="job-grid">@foreach ($jobs as $job)@include('site.jobs.card', ['job' => $job, 'withItem' => ! ($item ?? null)])@endforeach</div>
        </div>
    @endif
@endif
