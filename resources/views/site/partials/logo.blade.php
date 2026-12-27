{{-- اللوجو (فاتح/غامق) أو الاسم لو مفيش لوجو --}}
<a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0" aria-label="{{ $site['name'] }}">
    @if ($site['logo'])
        <img src="{{ $site['logo'] }}" @imgsize($site['logo']) alt="{{ $site['name'] }}" class="h-10 w-auto md:h-12 dark:hidden">
        <img src="{{ $site['logo_dark'] }}" @imgsize($site['logo_dark']) alt="{{ $site['name'] }}" class="h-10 w-auto md:h-12 hidden dark:block">
    @else
        <span class="text-xl font-bold text-navy dark:text-white">{{ $site['name'] }}</span>
    @endif
</a>
