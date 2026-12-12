{{-- الخدمات (النموذج): مجموعات بالبنود — المحتوى من البوكس (والخدمات الكاملة في المرحلة 6) --}}
@include('site.home.boxes._head')
<div class="sgrid">
    @foreach ($d['groups'] as $g)
        <{{ filled($g['url'] ?? null) ? 'a href=' . e($g['url']) : 'div' }} class="sbox">
            <h3><i></i>{{ $g['title'] }}</h3>
            @if (! empty($g['items']))<ul>@foreach ((array) $g['items'] as $li)<li>{{ $li }}</li>@endforeach</ul>@endif
            @if (! empty($g['note']))<span class="note">{{ $g['note'] }}</span>@endif
            @if (filled($g['url'] ?? null))<span class="more">{{ t('store.more', 'التفاصيل والاستفسار ←') }}</span>@endif
        </{{ filled($g['url'] ?? null) ? 'a' : 'div' }}>
    @endforeach
</div>
