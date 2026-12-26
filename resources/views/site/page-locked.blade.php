{{-- 🔒 F-83: صفحة خاصة — الباسورد قبل المحتوى (مفيش أي حاجة من المحتوى هنا) --}}
@extends('layouts.site')
@section('title', t('page.lock.title', 'صفحة خاصة'))
@section('noindex', '1')

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:460px">
            <div class="box" style="text-align:center;padding:28px 22px">
                <span class="cat" style="display:inline-grid;padding:0;border:0;background:none"><span class="ic"><x-site-icon name="lock-key" weight="fill" /></span></span>
                <h1 class="pt" style="font-size:26px;margin-top:10px">{{ t('page.lock.title', 'صفحة خاصة') }}</h1>
                <p class="note">{{ t('page.lock.lead', 'الصفحة دي محتاجة باسورد. اكتبه وهتفضل مفتوحة على جهازك لفترة.') }}</p>
                <form method="post" action="{{ route('page.unlock', $page) }}" style="display:grid;gap:10px;margin-top:14px">
                    @csrf
                    <label class="flabel" for="pagePass" style="text-align:start">{{ t('page.lock.password', 'الباسورد') }}</label>
                    <input id="pagePass" name="password" type="password" required autocomplete="current-password" autofocus maxlength="200" class="ltr" style="text-align:center">
                    @error('password')<p class="err" role="alert">{{ $message }}</p>@enderror
                    @if (session('errors')?->has('throttle'))<p class="err">{{ session('errors')->first('throttle') }}</p>@endif
                    <button class="btn b-red" type="submit">{{ t('page.lock.open', 'افتح الصفحة') }}</button>
                </form>
            </div>
        </div>
    </section>
@endsection
