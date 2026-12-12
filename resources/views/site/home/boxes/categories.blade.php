{{-- الأقسام (النموذج): كروت بأيقونة القسم ووصفه — من الكتالوج --}}
@include('site.home.boxes._head')
<div class="cats">
    @foreach ($d['items'] as $c)
        <a class="cat" href="{{ $c['url'] }}">
            <span class="ic"><x-site-icon :name="$c['icon'] ?: 'squares-four'" /></span>
            <h3>{{ $c['name'] }}</h3>
            @if ($c['text'])<small>{{ \Illuminate\Support\Str::limit($c['text'], 80) }}</small>@endif
        </a>
    @endforeach
</div>
