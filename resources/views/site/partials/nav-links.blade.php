@php
    // القوائم من اللوحة هتيجي في خطوة "القوائم" — دلوقتي روابط أساسية
    $links = [['label' => t('nav.home', 'الرئيسية'), 'url' => route('home')]];
    if ($site['videos']['items']) {
        $links[] = ['label' => t('nav.videos', 'فيديوهات'), 'url' => route('home') . '#videos'];
    }
    $links[] = ['label' => t('nav.contact', 'تواصل معانا'), 'url' => route('home') . '#contact'];
@endphp
@foreach ($links as $link)
    <a href="{{ $link['url'] }}" class="{{ $class ?? '' }}">{{ $link['label'] }}</a>
@endforeach
