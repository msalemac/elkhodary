@php
    // قائمة الهيدر من اللوحة (المحتوى ← القوائم) — ولو فاضية أو الموديول مقفول: روابط افتراضية
    $links = $menus['header'] ?? [];
    if ($links === []) {
        $links[] = ['label' => t('nav.home', 'الرئيسية'), 'url' => route('home'), 'new_tab' => false];
        if ($site['videos']['items']) {
            $links[] = ['label' => t('nav.videos', 'فيديوهات'), 'url' => route('home') . '#videos', 'new_tab' => false];
        }
        $links[] = ['label' => t('nav.contact', 'تواصل معانا'), 'url' => route('home') . '#contact', 'new_tab' => false];
    }
@endphp
@foreach ($links as $link)
    <a href="{{ $link['url'] }}" class="{{ $class ?? '' }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a>
@endforeach
