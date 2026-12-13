{{-- ⭐ ليه الخضري (H-1) — مميزات بأيقونات --}}
@include('site.home.boxes._head')
<div class="why">
    @foreach ($d['items'] as $w)
        <div class="why-i">
            <span class="why-ic"><x-site-icon :name="$w['icon'] ?: 'check-circle'" weight="duotone" /></span>
            <b>{{ $w['title'] }}</b>
            @if (filled($w['text'] ?? null))<p>{{ $w['text'] }}</p>@endif
        </div>
    @endforeach
</div>
