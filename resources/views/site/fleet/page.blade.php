{{-- 🚚 /fleet (L-2) — الشركات والأساطيل --}}
@extends('layouts.site')

@section('title', $s->title ?: t('fleet.title', 'خدمة الشركات والأساطيل'))
@section('description', $s->intro ?: '')

@push('head')
    <style>
        .fl-points{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:14px 0 22px}
        .fl-points div{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px 14px;font-weight:800;display:flex;gap:8px;align-items:center}
        .fl-points div::before{content:"✓";color:var(--red-t);font-weight:900}
        .fl-form{display:grid;gap:14px}.fl-form label{display:grid;gap:6px;font-weight:700}
        .fl-form input,.fl-form select,.fl-form textarea{font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--ink)}
        .fl-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
        .fl-needs{border:1px solid var(--line);border-radius:12px;padding:10px 12px;display:flex;flex-wrap:wrap;gap:8px}.fl-needs legend{font-weight:800;padding:0 6px}
        .fl-ok{border-color:#16a34a}.fl-ok b{color:#16a34a;font-size:18px}.fl-err{border-color:#dc2626;color:#b91c1c;margin-bottom:12px}
    </style>
@endpush

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:860px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ $s->title }}</span></nav>
            <h1 class="pt">{{ $s->title }}</h1>
            @if ($s->intro)<p class="lead">{{ $s->intro }}</p>@endif
            @if ($s->points)
                <div class="fl-points">@foreach ($s->points as $p)<div>{{ $p }}</div>@endforeach</div>
            @endif

            @if ($done)
                <div class="box fl-ok"><b>✓ {{ t('fleet.done', 'وصلنا طلبك') }}</b><p>{{ t('fleet.done_sub', 'هنكلّمك في أقرب وقت بعرض الأسعار.') }}</p></div>
            @else
                @if ($errors->any())
                    <div class="box fl-err" role="alert">@foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>
                @endif
                <form class="box fl-form" method="post" action="{{ route('fleet.store') }}">
                    @csrf
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;width:1px;height:1px;overflow:hidden;opacity:0;clip-path:inset(50%)" aria-hidden="true">
                    <h2 class="svc-h" style="margin:0">{{ t('fleet.form', 'اطلب عرض أسعار') }}</h2>
                    <div class="fl-grid">
                        <label>{{ t('fleet.company', 'اسم الشركة') }} *<input name="company" value="{{ old('company') }}" required maxlength="150"></label>
                        <label>{{ t('fleet.contact', 'اسم المسؤول') }} *<input name="contact_name" value="{{ old('contact_name') }}" required maxlength="100"></label>
                        <label>{{ t('fleet.phone', 'الموبايل') }} *<input name="phone" value="{{ old('phone') }}" required maxlength="20" inputmode="tel" dir="ltr"></label>
                        <label>{{ t('fleet.email', 'الإيميل') }}<input name="email" type="email" value="{{ old('email') }}" maxlength="150" dir="ltr"></label>
                        <label>{{ t('fleet.size', 'عدد العربيات') }}<input name="fleet_size" type="number" min="1" value="{{ old('fleet_size') }}"></label>
                        <label>{{ t('fleet.gov', 'المحافظة') }}
                            <select name="governorate"><option value="">—</option>@foreach (\Modules\Catalog\Support\Egypt::GOVERNORATES as $g)<option @selected(old('governorate') === $g)>{{ $g }}</option>@endforeach</select></label>
                    </div>
                    <label>{{ t('fleet.types', 'أنواع العربيات') }}<input name="vehicle_types" value="{{ old('vehicle_types') }}" maxlength="200" placeholder="{{ t('fleet.types_ph', 'ملاكي · ميكروباص · نقل خفيف …') }}"></label>
                    <fieldset class="fl-needs"><legend>{{ t('fleet.needs', 'محتاجين إيه؟') }}</legend>
                        @foreach (\Modules\Fleet\Models\FleetRequest::NEEDS as $k => $label)
                            <label class="svc-opt"><input type="checkbox" name="needs[]" value="{{ $k }}" @checked(in_array($k, (array) old('needs', []), true))> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <label>{{ t('fleet.message', 'تفاصيل (اختياري)') }}<textarea name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea></label>
                    <button class="btn b-red" type="submit">{{ t('fleet.send', 'ابعت الطلب') }}</button>
                </form>
            @endif
        </div>
    </section>
@endsection
