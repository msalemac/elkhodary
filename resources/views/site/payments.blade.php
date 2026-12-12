{{-- 💳 طرق الدفع والتقسيط (STEP 19) — /payments: نفس مجموعات بوكس "طرق الدفع" في الرئيسية (بتتكتب في مكان واحد) --}}
@extends('layouts.site')

@section('title', t('payments.title', 'طرق الدفع والتقسيط'))
@section('description', t('payments.meta', 'ادفع كاش أو بالكارت أو قسّط في مركز الخضري بالإسماعيلية — valU وContact وsympl وغيرهم.'))

@section('content')
    <section class="band">
        <div class="wrap">
            <div class="head"><div>
                <h1 class="pt">{{ t('payments.title', 'طرق الدفع والتقسيط') }}</h1>
                <p class="lead">{{ t('payments.lead', 'التقسيط متاح في المركز. اسألنا عن الشروط والمقدّم لكل شركة.') }}</p>
            </div></div>
            <div class="pay">
                @foreach ($groups as $g)
                    <div class="pbox"><b>{{ $g['title'] }}</b><div class="chips">@foreach ((array) ($g['items'] ?? []) as $x)<span>{{ $x }}</span>@endforeach</div>
                        @if (! empty($g['note']))<p class="note" style="margin:6px 0 0">{{ $g['note'] }}</p>@endif</div>
                @endforeach
            </div>
            <div class="box" style="margin-top:20px">
                <h3><x-site-icon name="info" weight="fill" />{{ t('payments.how_title', 'إزاي تقسّط؟') }}</h3>
                <p style="margin:0">{{ t('payments.how', 'تعالى المركز ببطاقتك وحساب شركة التقسيط، أو كلّمنا واتساب قبلها نتأكد من الشركات المتاحة للصنف اللي عايزه.') }}</p>
                @if ($wa)
                    <div><a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('payments.ask', 'اسأل عن التقسيط') }}</a></div>
                @endif
            </div>
        </div>
    </section>
@endsection
