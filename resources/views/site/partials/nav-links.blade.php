@php
    // قائمة الهيدر من اللوحة (المحتوى ← القوائم) — ولو فاضية أو الموديول مقفول: روابط افتراضية
    $links = $menus['header'] ?? [];
    if ($links === []) {
        $links[] = ['label' => t('nav.home', 'الرئيسية'), 'url' => route('home'), 'new_tab' => false, 'icon' => 'heroicon-o-home'];
        if ($site['videos']['items']) {
            $links[] = ['label' => t('nav.videos', 'فيديوهات'), 'url' => route('home') . '#videos', 'new_tab' => false, 'icon' => 'heroicon-o-play-circle'];
        }
        $links[] = ['label' => t('nav.contact', 'تواصل معانا'), 'url' => route('home') . '#contact', 'new_tab' => false, 'icon' => 'heroicon-o-chat-bubble-left-right'];
    }
@endphp
{{-- $icons = true ← الأيقونة قبل الاسم (قائمة الموبايل) --}}
@foreach ($links as $link)
    <a href="{{ $link['url'] }}" class="{{ $class ?? '' }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>
        @if (($icons ?? false))
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-brand">
                @svg(($link['icon'] ?? null) ?: 'heroicon-o-link', 'h-5 w-5')
            </span>
        @endif
        <span>{{ $link['label'] }}</span>
    </a>
@endforeach
