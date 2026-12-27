{{-- 📋 تقرير الفحص (STEP 13 بيتسجّل · STEP 17 بيظهر): DOT وصورته · المداس لكل عجلة · البنود · التقييم · الإصلاحات · ملاحظات --}}
<div class="box">
    <h3><x-site-icon name="clipboard-text" weight="fill" />{{ t('store.insp.title', 'تقرير الفحص') }} <x-store.help key="site.inspection" /></h3>

    @if ($insp['dot'] || $insp['dot_photo'])
        <div class="dot-photo">
            @if ($insp['dot_photo'])<img src="{{ $insp['dot_photo'] }}" @imgsize($insp['dot_photo']) alt="DOT" data-zoom="{{ json_encode([$insp['dot_photo']]) }}" style="cursor:zoom-in">@else<span></span>@endif
            <div>
                @if ($insp['dot'])<b class="ltr">DOT {{ $insp['dot'] }}</b> <x-store.help key="site.inspection.dot" />@endif
                @if ($insp['year'])<p class="note" style="margin:4px 0 0">{{ t('store.insp.year', 'سنة الإنتاج: :y', ['y' => $insp['year']]) }}</p>@endif
            </div>
        </div>
    @endif

    @if ($insp['wheels'])
        <div class="flabel">{{ t('store.insp.tread', 'عمق المداس لكل فردة') }} <x-store.help key="site.inspection.tread" /></div>
        <div class="tread">
            @foreach ($insp['wheels'] as $w)
                <div class="tr">
                    <span>{{ $w['label'] }}</span>
                    <span class="bar2"><i class="{{ $w['low'] ? 'low' : '' }}" style="width:{{ max(0, min(100, (int) $w['pct'])) }}%"></i></span>
                    <span class="v">@if ($w['mm']){{ $w['mm'] }} mm · @endif{{ $w['pct'] !== null ? $w['pct'] . '%' : '—' }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if ($insp['checks'])
        <table class="spec">@foreach ($insp['checks'] as $c)<tr><td>{{ $c['label'] }}</td><td dir="auto">{{ $c['value'] }}</td></tr>@endforeach</table>
    @endif

    @if ($insp['grade'])<p style="margin:0"><b>{{ t('store.insp.grade', 'التقييم العام') }}:</b> {{ $insp['grade'] }}</p>@endif
    @if ($insp['repairs'])
        <div><b>{{ t('store.insp.repairs', 'اتعمل فيه') }}</b><div class="chips" style="margin-top:6px">@foreach ($insp['repairs'] as $r)<span>{{ $r }}</span>@endforeach</div></div>
    @endif
    @if ($insp['notes'])<p class="note" style="margin:0">{{ $insp['notes'] }}</p>@endif
</div>
