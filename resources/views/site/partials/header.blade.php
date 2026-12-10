<header class="sticky top-0 z-40 border-b border-gray-200/70 bg-white/85 backdrop-blur-xl dark:border-white/10 dark:bg-gray-950/80">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 md:h-20">
        @include('site.partials.logo')

        <nav class="hidden md:flex items-center gap-1 text-sm font-bold" aria-label="{{ t('nav.main', 'القائمة الرئيسية') }}">
            @include('site.partials.nav-links', [
                'class' => 'group inline-flex items-center gap-2 rounded-full px-4 py-2 text-gray-700 transition hover:bg-brand/10 hover:text-brand dark:text-gray-200 dark:hover:bg-white/10',
                'iconClass' => 'h-5 w-5 text-brand',
            ])
        </nav>

        <div class="flex items-center gap-1.5">
            {{-- البحث: هيشتغل مع الكتالوج (المرحلة 2) --}}
            <span class="inline-flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5"
                  title="{{ t('header.search_soon', 'البحث قريبًا') }}">
                <x-site-icon name="magnifying-glass" class="h-5 w-5" />
            </span>

            @if ($site['look']['theme_toggle'])
                <button type="button" data-theme-toggle
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-700 transition hover:bg-brand hover:text-white dark:bg-white/10 dark:text-gray-200"
                        aria-label="{{ t('header.theme_toggle', 'تبديل الوضع الليلي') }}">
                    <x-site-icon name="moon" class="h-5 w-5 dark:hidden" />
                    <x-site-icon name="sun" class="hidden h-5 w-5 dark:block" />
                </button>
            @endif

            <button type="button" data-menu-toggle="mobile-menu" aria-expanded="false" aria-controls="mobile-menu"
                    class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-full bg-brand text-white shadow-lg shadow-brand/30"
                    aria-label="{{ t('header.menu', 'القائمة') }}">
                <x-site-icon name="list" weight="bold" class="h-5 w-5" />
            </button>
        </div>
    </div>

    <nav id="mobile-menu" class="hidden md:hidden border-t border-gray-200/70 dark:border-white/10">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-2 px-4 py-4">
            @include('site.partials.nav-links', [
                'class' => 'flex items-center gap-3 rounded-2xl bg-gray-50 p-3 text-sm font-bold text-gray-800 ring-1 ring-gray-200/70 transition active:scale-95 dark:bg-white/5 dark:text-gray-100 dark:ring-white/10',
                'chip' => 'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand',
                'iconClass' => 'h-6 w-6',
            ])
        </div>
    </nav>
</header>
