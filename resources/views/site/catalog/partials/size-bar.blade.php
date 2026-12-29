{{-- FIX-128: اختار مقاسك — الخطوة 1 (المقاس الأساسي) ثم 2 (اختياري من اللوحة) · الإعداد من شاشة القسم --}}
@if (! empty($sizeBar))
    <section class="szbar sz-{{ $sizeBar['style'] }}" aria-label="{{ t('store.size.pick', 'اختار مقاسك') }}">
        <div class="sz-head">
            <b><x-site-icon name="ruler" weight="duotone" /> {{ t('store.size.pick', 'اختار مقاسك') }} <small>· {{ $sizeBar['title'] }}</small></b>
            @if ($sizeBar['clear'])<a class="sz-clear" href="{{ $sizeBar['clear'] }}">× {{ t('store.size.all', 'كل المقاسات') }}</a>@endif
        </div>
        <div class="sz-chips" style="--n:{{ count($sizeBar['primary']) }}">
            @foreach ($sizeBar['primary'] as $i => $c)
                <a href="{{ $c['url'] }}" class="sz {{ $c['on'] ? 'on' : '' }}" style="--i:{{ $i }}" @if ($c['on']) aria-current="true" @endif rel="nofollow">
                    <span class="sz-v">{{ $c['label'] }}</span>@if ($c['count'] !== null)<small>{{ $c['count'] }}</small>@endif
                </a>
            @endforeach
        </div>
        @if ($sizeBar['secondary'])
            <div class="sz-step2">
                <span class="sz-sub">{{ $sizeBar['secondaryTitle'] }} <x-store.help key="site.size.second" /></span>
                <div class="sz-chips sz-chips2">
                    @foreach ($sizeBar['secondary'] as $c)
                        <a href="{{ $c['url'] }}" class="sz2 {{ $c['on'] ? 'on' : '' }}" @if ($c['on']) aria-current="true" @endif rel="nofollow">
                            <span dir="ltr">{{ $c['label'] }}</span>@if ($c['count'] !== null)<small>{{ $c['count'] }}</small>@endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endif
