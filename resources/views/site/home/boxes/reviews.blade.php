{{-- 💬 آراء العملاء (FIX-125) — من بوكس الرئيسية · المخفي مش بيظهر --}}
@include('site.home.boxes._head')
<div class="rvws">
    @foreach ($d['items'] as $r)
        @php($stars = max(1, min(5, (int) ($r['rating'] ?? 5))))
        <figure class="rvw">
            <div class="rvw-stars" aria-label="{{ $stars }} من 5">{{ str_repeat('★', $stars) }}<span>{{ str_repeat('★', 5 - $stars) }}</span></div>
            <blockquote>{{ $r['text'] }}</blockquote>
            <figcaption><span class="rvw-av" aria-hidden="true">{{ mb_substr($r['name'], 0, 1) }}</span><span><b>{{ $r['name'] }}</b>@if (filled($r['car'] ?? null))<small>{{ $r['car'] }}</small>@endif</span></figcaption>
        </figure>
    @endforeach
</div>
@if ($d['google'])
    <div class="rvw-g"><a class="btn b-line" href="{{ $d['google'] }}" target="_blank" rel="noopener"><x-site-icon name="google-logo" weight="bold" /> {{ t('home.reviews.google', 'قيّمنا على جوجل') }}</a></div>
@endif
