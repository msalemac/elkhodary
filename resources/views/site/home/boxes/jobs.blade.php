{{-- 📸 بوكس "شغل ركّبناه" (S-5) — المميّز (أو الأحدث لو مفيش مميّز) --}}
@include('site.home.boxes._head')
<div class="job-grid">@foreach ($d['jobs'] as $job)@include('site.jobs.card', ['job' => $job])@endforeach</div>
