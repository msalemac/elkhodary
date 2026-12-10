@php
    // قائمة الهيدر من اللوحة (المحتوى ← القوائم) — ولو فاضية أو الموديول مقفول: روابط افتراضية
    $links = $menus['header'] ?? [];
    if ($links === []) {
        $links[] = ['label' => t('nav.home', 'الرئيسية'), 'url' => route('home'), 'new_tab' => false, 'icon' => 'house'];
        if ($site['videos']['items']) {
            $links[] = ['label' => t('nav.videos', 'فيديوهات'), 'url' => route('home') . '#videos', 'new_tab' => false, 'icon' => 'play-circle'];
        }
        $links[] = ['label' => t('nav.contact', 'تواصل معانا'), 'url' => route('home') . '#contact', 'new_tab' => false, 'icon' => 'chat-circle-dots'];
    }
@endphp
{{-- $chip: كلاس المربع اللي حوالين الأيقونة (لو فاضي، الأيقونة لوحدها) · الأيقونة اختيارية لكل عنصر --}}
@foreach ($links as $link)
    <a href="{{ $link['url'] }}" class="{{ $class ?? '' }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>
        @if (! empty($link['icon']))
            @if (! empty($chip))
                <span class="{{ $chip }}"><x-site-icon :name="$link['icon']" :class="$iconClass ?? 'h-5 w-5'" /></span>
            @else
                <x-site-icon :name="$link['icon']" :class="$iconClass ?? 'h-5 w-5'" />
            @endif
        @endif
        <span>{{ $link['label'] }}</span>
    </a>
@endforeach
