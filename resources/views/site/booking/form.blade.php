{{-- 📅 /booking (B-1) — طلب حجز: الخدمة ← اليوم والفترة ← العربية ← البيانات · المركز بيكلّم العميل يأكد --}}
@extends('layouts.site')

@section('title', t('booking.title', 'احجز ميعاد'))
@section('description', t('booking.description', 'احجز ميعاد ضبط زوايا أو ترصيص أو أي خدمة في مركز الخضري — اختار اليوم وهنكلّمك نأكد.'))

@push('head')
    <style>
        .bk{display:grid;gap:16px}.bk label{display:grid;gap:6px;font-weight:700}
        .bk input,.bk select,.bk textarea{font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--ink)}
        .bk fieldset{border:1px solid var(--line);border-radius:12px;padding:10px 12px;display:grid;gap:10px;margin:0}.bk legend{font-weight:800;padding:0 6px}
        .bk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
        .bk-svc{display:flex;flex-wrap:wrap;gap:8px}.bk-svc small{display:block;width:100%;opacity:.7;font-weight:700;margin-top:4px}
        .bk-days{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:8px}
        .bk-day{position:relative}.bk-day input{position:absolute;opacity:0;inset:0}
        .bk-day span{display:grid;gap:2px;border:1.5px solid var(--line);border-radius:12px;padding:10px;text-align:center;font-weight:800;cursor:pointer}
        .bk-day small{font-weight:600;opacity:.7;font-size:12px}
        .bk-day input:checked+span{border-color:var(--red);background:color-mix(in srgb,var(--red) 10%,transparent)}
        .bk-day input:focus-visible+span{outline:2px solid var(--red);outline-offset:2px}
        .bk-ok{border-color:#16a34a;display:grid;gap:8px}.bk-ok b{color:#16a34a;font-size:20px}
        .bk-err{border-color:#dc2626;color:#b91c1c}
    </style>
@endpush

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:820px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('booking.title', 'احجز ميعاد') }}</span></nav>
            <h1 class="pt">{{ t('booking.title', 'احجز ميعاد') }}</h1>

            @if ($done)
                <div class="box bk-ok">
                    <b>✓ {{ t('booking.done', 'وصلنا طلب الحجز') }} — <span class="ltr">{{ $done['number'] }}</span></b>
                    @if ($done['when'])<p style="margin:0">{{ t('booking.done_when', 'اليوم اللي اخترته:') }} <b style="color:inherit;font-size:inherit">{{ $done['when'] }}</b></p>@endif
                    <p style="margin:0">{{ t('booking.done_sub', 'هنكلّمك على الموبايل نأكد معاك الساعة بالظبط. الحجز مش متأكد غير لما نكلّمك.') }}</p>
                    <div class="cta-row">
                        <a class="btn b-wa" href="{{ \Modules\System\Support\Site::whatsapp('السلام عليكم، بخصوص طلب الحجز ' . $done['number']) }}" target="_blank" rel="noopener">{{ t('booking.done_wa', 'تابع على واتساب') }}</a>
                        <a class="btn b-soft" href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a>
                    </div>
                </div>
            @elseif (empty($dates))
                <div class="box">
                    <b>{{ t('booking.full', 'الأيام الجاية كلها اتملت') }}</b>
                    <p>{{ t('booking.full_sub', 'كلّمنا على واتساب ونشوفلك أقرب ميعاد.') }}</p>
                    <a class="btn b-wa" href="{{ \Modules\System\Support\Site::whatsapp('السلام عليكم، عايز أحجز ميعاد') }}" target="_blank" rel="noopener">{{ t('booking.wa', 'احجز على واتساب') }}</a>
                </div>
            @else
                @if ($s?->intro)<p class="lead">{{ $s->intro }}</p>@endif
                @if ($errors->any())
                    <div class="box bk-err" role="alert">@foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>
                @endif
                <form class="box bk" method="post" action="{{ route('booking.store') }}">
                    @csrf
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;width:1px;height:1px;overflow:hidden;opacity:0;clip-path:inset(50%)" aria-hidden="true">

                    <fieldset>
                        <legend>① {{ t('booking.services', 'عايز تعمل إيه؟') }} <x-store.help key="site.booking.services" /></legend>
                        <div class="bk-svc">
                            @foreach ($services as $cat => $list)
                                @if ($cat)<small>{{ $cat }}</small>@endif
                                @foreach ($list as $svc)
                                    <label class="svc-opt"><input type="checkbox" name="services[]" value="{{ $svc->id }}"
                                            @checked(in_array($svc->id, (array) old('services', [])) || ($pre && $pre === $svc->slug))><span>{{ $svc->name }}</span></label>
                                @endforeach
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>② {{ t('booking.day', 'اليوم') }} <x-store.help key="site.booking.day" /></legend>
                        <div class="bk-days">
                            @foreach ($dates as $i => $d)
                                <label class="bk-day"><input type="radio" name="preferred_date" value="{{ $d['date'] }}" required @checked(old('preferred_date', $i === 0 ? $d['date'] : null) === $d['date'])>
                                    <span>{{ $d['label'] }}<small>{{ $d['left'] <= 2 ? t('booking.last', 'آخر أماكن') : t('booking.open', 'متاح') }}@if ($d['note']) · {{ $d['note'] }}@endif</small></span></label>
                            @endforeach
                        </div>
                        <label>{{ t('booking.period', 'الوقت اللي يناسبك') }}
                            <select name="period"><option value="">{{ t('booking.any', 'أي وقت') }}</option>
                                @foreach (\Modules\Booking\Models\BookingDay::PERIODS as $k => $l)<option value="{{ $k }}" @selected(old('period') === $k)>{{ $l }}</option>@endforeach
                            </select></label>
                    </fieldset>

                    <fieldset>
                        <legend>③ {{ t('booking.car', 'عربيتك') }} <small class="note">({{ t('booking.optional', 'اختياري') }})</small></legend>
                        <div class="bk-grid">
                            <label>{{ t('booking.make', 'الماركة') }}
                                <select name="car_make_id"><option value="">—</option>@foreach ($makes as $m)<option value="{{ $m->id }}" @selected((int) old('car_make_id') === $m->id)>{{ $m->label() }}</option>@endforeach</select></label>
                            <label>{{ t('booking.model', 'الموديل') }}<input name="model" value="{{ old('model') }}" maxlength="120"></label>
                            <label>{{ t('booking.year', 'السنة') }}<input name="year" type="number" min="1960" max="{{ date('Y') + 1 }}" value="{{ old('year') }}" inputmode="numeric"></label>
                        </div>
                    </fieldset>

                    <div class="bk-grid">
                        <label>{{ t('booking.name', 'الاسم') }} *<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
                        <label>{{ t('booking.phone', 'الموبايل (واتساب)') }} *<input name="phone" value="{{ old('phone') }}" required maxlength="20" inputmode="tel" dir="ltr" autocomplete="tel"></label>
                    </div>
                    <label>{{ t('booking.notes', 'ملاحظة') }}<textarea name="notes" rows="2" maxlength="1000" placeholder="{{ t('booking.notes_ph', 'العربية بتشد يمين، صوت في العفشة…') }}">{{ old('notes') }}</textarea></label>
                    <button class="btn b-red" type="submit">{{ t('booking.send', 'ابعت طلب الحجز') }}</button>
                    <p class="note">{{ t('booking.privacy', 'الحجز بيتأكد لما نكلّمك. رقمك للمركز بس.') }}</p>
                </form>
            @endif
        </div>
    </section>
@endsection
