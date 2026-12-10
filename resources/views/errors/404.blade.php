@extends('layouts.site')

@section('title', t('errors.404_title', 'الصفحة مش موجودة'))

@section('content')
    <section class="mx-auto max-w-xl px-4 py-24 text-center">
        <p class="text-7xl font-bold text-brand">404</p>
        <h1 class="mt-4 text-2xl font-bold">{{ t('errors.404_title', 'الصفحة مش موجودة') }}</h1>
        <p class="mt-3 text-gray-600 dark:text-gray-400">{{ t('errors.404_body', 'يمكن الرابط اتغيّر أو اتكتب غلط. ارجع للرئيسية أو كلّمنا ونساعدك.') }}</p>
        <a href="{{ route('home') }}" class="mt-8 inline-flex rounded-xl bg-brand px-6 py-3 font-bold text-white hover:opacity-90">
            {{ t('errors.back_home', 'الرجوع للرئيسية') }}
        </a>
    </section>
@endsection
