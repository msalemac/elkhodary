{{-- الأقسام (النموذج): كروت بأيقونة القسم ووصفه — من الكتالوج + مربعات إضافية (FIX-68) --}}
@include('site.home.boxes._head')
<div class="cats" style="--cols:{{ min(5, count($d['items'])) }};--ci:{{ $d['icon'] ?? 30 }}px">
    @foreach ($d['items'] as $c)
        <a class="cat" href="{{ $c['url'] }}">
            @if (! empty($c['image']))
                <span class="ic ic-img"><img src="{{ $c['image'] }}" @imgsize($c['image']) alt="" loading="lazy" decoding="async"></span>
            @else
                <span class="ic"><x-site-icon :name="$c['icon'] ?: 'squares-four'" /></span>
            @endif
            <h3>{{ $c['name'] }}</h3>
            @if ($c['text'])<small>{{ \Illuminate\Support\Str::limit($c['text'], 80) }}</small>@endif
            <span class="go" aria-hidden="true">←</span>
        </a>
    @endforeach
</div>
