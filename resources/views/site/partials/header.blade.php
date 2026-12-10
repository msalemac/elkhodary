<header class="sticky top-0 z-40 border-b border-gray-200 bg-white/90 backdrop-blur dark:border-gray-800 dark:bg-gray-900/90">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 md:h-20">
        @include('site.partials.logo')

        <nav class="hidden md:flex items-center gap-6 text-sm font-semibold" aria-label="{{ t('nav.main', 'القائمة الرئيسية') }}">
            @include('site.partials.nav-links', ['class' => 'text-gray-700 hover:text-brand dark:text-gray-200 dark:hover:text-brand transition'])
        </nav>

        <div class="flex items-center gap-1">
            {{-- البحث: هيشتغل مع الكتالوج (المرحلة 2) --}}
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-400 cursor-not-allowed"
                  title="{{ t('header.search_soon', 'البحث قريبًا') }}" aria-hidden="true">
                <x-heroicon-o-magnifying-glass class="h-5 w-5" />
            </span>

            @if ($site['look']['theme_toggle'])
                <button type="button" data-theme-toggle
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                        aria-label="{{ t('header.theme_toggle', 'تبديل الوضع الليلي') }}">
                    <x-heroicon-o-moon class="h-5 w-5 dark:hidden" />
                    <x-heroicon-o-sun class="h-5 w-5 hidden dark:block" />
                </button>
            @endif

            <button type="button" data-menu-toggle="mobile-menu" aria-expanded="false" aria-controls="mobile-menu"
                    class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                    aria-label="{{ t('header.menu', 'القائمة') }}">
                <x-heroicon-o-bars-3 class="h-6 w-6" />
            </button>
        </div>
    </div>

    <nav id="mobile-menu" class="hidden md:hidden border-t border-gray-200 dark:border-gray-800">
        <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-3 text-base font-semibold">
            @include('site.partials.nav-links', [
                'icons' => true,
                'class' => 'flex items-center gap-3 rounded-xl px-2 py-2.5 hover:bg-gray-100 dark:hover:bg-gray-800',
            ])
        </div>
    </nav>
</header>
