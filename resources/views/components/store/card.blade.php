{{-- 🛞 كارت الصنف — $card من Storefront::card() (مفيش تكلفة ولا تاجر هنا أبدًا) --}}
@props(['card'])
<article class="card">
    <div class="media">
        <a href="{{ $card['url'] }}" aria-label="{{ $card['title'] }}">
            @if ($card['image'])
                <img src="{{ $card['image'] }}" @imgsize($card['image']) alt="{{ $card['title'] }}" loading="lazy">
            @else
                <span class="ph"><x-site-icon name="tire" /></span>
            @endif
        </a>
        <div class="badges">
            @foreach ($card['badges'] as $b)
                <span class="badge {{ $b['class'] ?? '' }}" @isset($b['color']) style="background: {{ $b['color'] }}; border-color: {{ $b['color'] }}; color: #fff" @endisset>{{ $b['label'] }}</span>
            @endforeach
        </div>
        @if ($card['image_large'])
            <button class="mbtn zoom" type="button" data-zoom="{{ json_encode([$card['image_large']]) }}" aria-label="{{ t('store.zoom', 'تكبير') }}"><x-site-icon name="magnifying-glass-plus" /></button>
        @endif
    </div>
    <div class="body">
        <span class="code ltr">{{ $card['code'] }}</span>
        <h3><a href="{{ $card['url'] }}">{{ $card['title'] }}</a></h3>
        @if ($card['chips'])
            <div class="chips">@foreach ($card['chips'] as $c)<span dir="auto">{{ $c }}</span>@endforeach</div>
        @endif
        @if ($card['price'] ?? null)
            <div class="pprice">{{ $card['price']['text'] }}@if ($card['price']['old'] ?? null) <s>{{ $card['price']['old'] }}</s>@endif</div>
        @endif
        @if ($card['summary'])
            <div class="insp">{{ $card['summary'] }}</div>
        @endif
    </div>
    <button class="btn b-red" type="button"
            data-ask="{{ json_encode(['title' => $card['title'], 'code' => $card['code'], 'img' => $card['image'], 'wa' => $card['wa'], 'item' => $card['id']]) }}">
        {{ t('store.ask.button', 'استفسر / تواصل معنا') }}
    </button>
</article>
