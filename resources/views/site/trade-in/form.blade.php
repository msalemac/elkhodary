{{-- ♻️ /sell-your-set (L-1) — بيع طقمك القديم --}}
@extends('layouts.site')

@section('title', t('tradein.title', 'بيع طقمك القديم'))
@section('description', t('tradein.description', 'ابعت صور ومقاس جنوطك أو كاوتشك القديم وخد عرض سعر من مركز الخضري.'))

@push('head')
    <style>
        .tradein{display:grid;gap:14px}.tradein label{display:grid;gap:6px;font-weight:700}
        .tradein input,.tradein select,.tradein textarea{font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--ink)}
        .ti-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
        .ti-kinds{border:1px solid var(--line);border-radius:12px;padding:10px 12px;display:flex;flex-wrap:wrap;gap:8px}.ti-kinds legend{font-weight:800;padding:0 6px}
        .tradein-ok{border-color:#16a34a;display:grid;gap:8px}.tradein-ok b{color:#16a34a;font-size:18px}
        .tradein-err{border-color:#dc2626;color:#b91c1c;margin-bottom:12px}
    </style>
@endpush

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:760px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('tradein.title', 'بيع طقمك القديم') }}</span></nav>
            <h1 class="pt">{{ t('tradein.title', 'بيع طقمك القديم') }}</h1>

            @if ($done)
                <div class="box tradein-ok">
                    <b>✓ {{ t('tradein.done', 'وصلنا طلبك') }} — {{ $done }}</b>
                    <p>{{ t('tradein.done_sub', 'هنراجع الصور ونكلّمك بعرض سعر في أقرب وقت. احتفظ برقم الطلب.') }}</p>
                    <a class="btn b-soft" href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a>
                </div>
            @else
                @if ($s->intro)<p class="lead">{{ $s->intro }}</p>@endif
                @if ($errors->any())
                    <div class="box tradein-err" role="alert">@foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>
                @endif
                <form class="box tradein" method="post" action="{{ route('trade-in.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;width:1px;height:1px;overflow:hidden;opacity:0;clip-path:inset(50%)" aria-hidden="true">
                    <fieldset class="ti-kinds"><legend>{{ t('tradein.kind', 'عندك إيه؟') }}</legend>
                        @foreach (\Modules\TradeIn\Models\TradeIn::KINDS as $k => $label)
                            <label class="svc-opt"><input type="radio" name="kind" value="{{ $k }}" @checked(old('kind', 'set') === $k) required> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <div class="ti-grid">
                        <label>{{ t('tradein.size', 'المقاس') }} *<input name="size" value="{{ old('size') }}" required maxlength="120" placeholder="205/55R16 · جنط 17 5x114.3"></label>
                        <label>{{ t('tradein.brand', 'الماركة') }}<input name="brand" value="{{ old('brand') }}" maxlength="80"></label>
                        <label>{{ t('tradein.qty', 'العدد') }} *<input name="qty" type="number" min="1" max="8" value="{{ old('qty', 4) }}" required></label>
                        <label>{{ t('tradein.year', 'سنة الصنع (DOT)') }}<input name="year" value="{{ old('year') }}" maxlength="20" placeholder="2321"></label>
                    </div>
                    <label>{{ t('tradein.notes', 'حالته') }}<textarea name="notes" rows="3" maxlength="1500" placeholder="{{ t('tradein.notes_ph', 'خرابيش؟ لحام؟ نسبة الوش؟') }}">{{ old('notes') }}</textarea></label>
                    <label>{{ t('tradein.photos', 'الصور') }} * <small class="note">({{ t('tradein.photos_hint', 'لحد :n صور — من بعيد وقريب على المقاس والـ DOT', ['n' => $s->max_photos]) }})</small>
                        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
                    <label>{{ t('tradein.price', 'السعر اللي في دماغك (اختياري)') }}<input name="asking_price" type="number" min="0" value="{{ old('asking_price') }}"></label>
                    <div class="ti-grid">
                        <label>{{ t('tradein.name', 'الاسم') }} *<input name="name" value="{{ old('name') }}" required maxlength="100"></label>
                        <label>{{ t('tradein.phone', 'الموبايل (واتساب)') }} *<input name="phone" value="{{ old('phone') }}" required maxlength="20" inputmode="tel" dir="ltr"></label>
                        <label>{{ t('tradein.gov', 'المحافظة') }}
                            <select name="governorate"><option value="">—</option>@foreach (\Modules\Catalog\Support\Egypt::GOVERNORATES as $g)<option @selected(old('governorate') === $g)>{{ $g }}</option>@endforeach</select></label>
                    </div>
                    <button class="btn b-red" type="submit">{{ t('tradein.send', 'ابعت الطلب') }}</button>
                    <p class="note">{{ t('tradein.privacy', 'صورك ورقمك للمركز بس — مش بيتنشروا.') }}</p>
                </form>
            @endif
        </div>
    </section>
@endsection
