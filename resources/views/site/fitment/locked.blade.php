{{-- 🔒 FIX-137: أدوات المقاسات مقفولة بباسورد (للموظفين) — مفيش أي حاجة من الأداة هنا --}}
@extends('layouts.site')
@section('title', t('fit.lock.title', 'أدوات المقاسات'))
@section('noindex', '1')

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:460px">
            <div class="box" style="text-align:center;padding:28px 22px">
                <span class="cat" style="display:inline-grid;padding:0;border:0;background:none"><span class="ic"><x-site-icon name="lock-key" weight="fill" /></span></span>
                <h1 class="pt" style="font-size:26px;margin-top:10px">{{ t('fit.lock.title', 'أدوات المقاسات') }}</h1>
                <p class="note">{{ t('fit.lock.lead', 'الصفحة دي للموظفين بس. اكتب الباسورد وهتفضل مفتوحة على جهازك لفترة.') }}</p>
                <form method="post" action="{{ route('fitment.tools.unlock') }}" style="display:grid;gap:10px;margin-top:14px">
                    @csrf
                    <input type="hidden" name="to" value="{{ $to }}">
                    <label class="flabel" for="toolsPass" style="text-align:start">{{ t('page.lock.password', 'الباسورد') }}</label>
                    <input id="toolsPass" name="password" type="password" required autocomplete="current-password" autofocus maxlength="200" class="ltr" style="text-align:center" inputmode="text">
                    @error('password')<p class="err" role="alert">{{ $message }}</p>@enderror
                    <button class="btn b-red" type="submit">{{ t('fit.lock.open', 'افتح الأدوات') }}</button>
                </form>
            </div>
        </div>
    </section>
@endsection
