{{-- ① الواجهة + البحث بالمقاس (لحد ما صفحات الكتالوج تخلص، البحث بيبعت المقاس على واتساب) --}}
@php
    $contact = $site['contact'];
    $search = $d['tabs'] && $d['wa'];
    $labels = \Modules\Content\Support\HomeBlocks::SEARCH_TABS;
    $field = 'flex flex-col gap-1 rounded-(--site-r) border border-gray-200 bg-gray-50 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/5';
    $select = 'w-full border-0 bg-transparent p-0 text-lg font-extrabold outline-none focus:ring-0';
@endphp
<section class="relative overflow-hidden {{ $bg ?: 'bg-navy text-white' }}">
    <div aria-hidden="true" class="pointer-events-none absolute -left-40 -top-32 h-[38rem] w-[38rem] rounded-full border-[70px] border-white/[0.04]"></div>
    <div aria-hidden="true" class="pointer-events-none absolute left-6 top-16 h-72 w-72 rounded-full border-[34px] border-brand/20"></div>

    <div class="relative mx-auto flex max-w-7xl flex-col gap-5 px-4 pb-20 pt-12 md:pb-28 md:pt-20">
        @if ($d['badge'])
            <span class="inline-flex items-center gap-2 self-start rounded-full bg-white/10 px-4 py-1.5 text-sm font-bold">
                <x-site-icon name="map-pin" weight="fill" class="h-4 w-4 text-brand" /> {{ $d['badge'] }}
            </span>
        @endif

        @if ($block->title)
            <h1 class="max-w-3xl text-4xl font-black leading-tight md:text-6xl">
                {{ $block->title }}
                @if ($block->opt('highlight'))
                    <span class="block text-brand">{{ $block->opt('highlight') }}</span>
                @endif
            </h1>
        @endif
        @if ($block->subtitle)
            <p class="max-w-2xl text-lg opacity-80 md:text-xl">{{ $block->subtitle }}</p>
        @endif

        @if ($search)
            <form data-size-search data-wa="{{ $d['wa'] }}"
                  class="mt-3 max-w-4xl rounded-(--site-rl) bg-white p-2.5 text-gray-900 shadow-2xl shadow-black/30 dark:bg-gray-900 dark:text-gray-100">
                <div role="tablist" class="flex flex-wrap gap-1.5 p-1 pb-2.5">
                    @foreach ($d['tabs'] as $i => $tab)
                        <button type="button" role="tab" data-search-tab="{{ $tab }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-(--site-r) bg-gray-100 px-4 text-sm font-extrabold text-gray-600 transition aria-selected:bg-navy aria-selected:text-white dark:bg-white/10 dark:text-gray-300">
                            <x-site-icon :name="['tires' => 'tire', 'rims' => 'circle-dashed', 'car' => 'car-profile'][$tab]" class="h-5 w-5" />
                            {{ $labels[$tab] }}
                        </button>
                    @endforeach
                </div>

                @foreach ($d['tabs'] as $i => $tab)
                    <div data-search-panel="{{ $tab }}" @if ($i) hidden @endif class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                        @if ($tab === 'tires')
                            <label class="{{ $field }}"><span class="text-xs font-bold text-gray-500">{{ t('home.search.width', 'العرض') }}</span>
                                <select name="w" class="{{ $select }}">@foreach ($d['sizes']['width'] as $v)<option @selected($v === 205)>{{ $v }}</option>@endforeach</select></label>
                            <label class="{{ $field }}"><span class="text-xs font-bold text-gray-500">{{ t('home.search.ratio', 'النسبة') }}</span>
                                <select name="r" class="{{ $select }}">@foreach ($d['sizes']['ratio'] as $v)<option @selected($v === 55)>{{ $v }}</option>@endforeach</select></label>
                            <label class="{{ $field }}"><span class="text-xs font-bold text-gray-500">{{ t('home.search.diameter', 'القطر') }}</span>
                                <select name="d" class="{{ $select }}">@foreach ($d['sizes']['diameter'] as $v)<option value="{{ $v }}" @selected($v === 16)>R{{ $v }}</option>@endforeach</select></label>
                            <input type="hidden" name="msg" value="{{ t('home.search.msg_tires', 'عايز كاوتش مقاس {w}/{r}R{d} — متاح؟') }}">
                        @elseif ($tab === 'rims')
                            <label class="{{ $field }}"><span class="text-xs font-bold text-gray-500">{{ t('home.search.rim_diameter', 'مقاس الجنط') }}</span>
                                <select name="d" class="{{ $select }}">@foreach ($d['sizes']['diameter'] as $v)<option value="{{ $v }}" @selected($v === 17)>{{ $v }} {{ t('home.search.inch', 'بوصة') }}</option>@endforeach</select></label>
                            <label class="{{ $field }} lg:col-span-2"><span class="text-xs font-bold text-gray-500">{{ t('home.search.pcd', 'الأبعاد (PCD)') }}</span>
                                <select name="p" class="{{ $select }}"><option value="">{{ t('home.search.pcd_any', 'مش عارف') }}</option>@foreach ($d['pcd'] as $v)<option>{{ $v }}</option>@endforeach</select></label>
                            <input type="hidden" name="msg" value="{{ t('home.search.msg_rims', 'عايز جنوط مقاس {d} بوصة {p} — إيه المتاح؟') }}">
                        @else
                            <label class="{{ $field }} lg:col-span-2"><span class="text-xs font-bold text-gray-500">{{ t('home.search.car', 'العربية والموديل') }}</span>
                                <input name="c" required placeholder="{{ t('home.search.car_ph', 'مثال: هيونداي إلنترا') }}" class="{{ $select }}"></label>
                            <label class="{{ $field }}"><span class="text-xs font-bold text-gray-500">{{ t('home.search.year', 'السنة') }}</span>
                                <input name="y" inputmode="numeric" maxlength="4" placeholder="2020" class="{{ $select }}"></label>
                            <input type="hidden" name="msg" value="{{ t('home.search.msg_car', 'عربيتي {c} موديل {y} — إيه الكاوتش والجنوط المناسبين؟') }}">
                        @endif
                        <button type="submit" class="inline-flex min-h-14 items-center justify-center gap-2 rounded-(--site-r) bg-brand px-6 text-lg font-black text-white shadow-lg shadow-brand/40 transition hover:-translate-y-0.5">
                            <x-site-icon name="whatsapp-logo" weight="fill" class="h-6 w-6" /> {{ t('home.search.submit', 'اسأل على المتاح') }}
                        </button>
                    </div>
                @endforeach
            </form>
        @endif

        @if (! $search || $block->opt('buttons'))
            <div class="mt-3 flex flex-wrap gap-3">
                @if ($contact['whatsapp'])
                    <a href="{{ $contact['whatsapp'][0]['link'] }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 rounded-(--site-r) bg-brand px-6 py-3.5 font-bold text-white shadow-xl shadow-brand/30 transition hover:-translate-y-0.5">
                        <x-site-icon name="whatsapp-logo" weight="fill" class="h-6 w-6" /> {{ t('home.cta_whatsapp', 'اسأل على القطعة واتساب') }}
                    </a>
                @endif
                @if ($contact['phones'])
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phones'][0]['number']) }}"
                       class="inline-flex items-center gap-2 rounded-(--site-r) bg-white px-6 py-3.5 font-bold text-navy shadow-xl transition hover:-translate-y-0.5">
                        <x-site-icon name="phone" class="h-6 w-6" /> {{ t('home.cta_call', 'اتصل بينا') }}
                    </a>
                @endif
            </div>
        @endif
    </div>
</section>
