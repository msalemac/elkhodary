{{-- 🧱 بلوك طرق الدفع (S-3) — نفس مجموعات بوكس "طرق الدفع" في الرئيسية --}}
@php($groups = rescue(fn () => \Modules\Content\Support\HomeGrid::paymentGroups(), [], false))
@if ($groups)
    <div class="bk-pay">
        <h3 class="bk-h3">{{ $d['title'] ?: t('blocks.payments', 'ادفع وقسّط بسهولة') }}</h3>
        <div class="pay">
            @foreach ($groups as $g)
                <div class="pbox"><b>{{ $g['title'] }}</b><div class="chips">@foreach ((array) ($g['items'] ?? []) as $x)<span>{{ $x }}</span>@endforeach</div></div>
            @endforeach
        </div>
    </div>
@endif
