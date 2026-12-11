{{-- ⑦ الموقع والمواعيد — من إعدادات التواصل --}}
@php
    $contact = $d['contact'];
    $map = $block->opt('map', true) && $contact['map_embed'];
@endphp
<section id="contact" class="py-14 {{ $bg }}">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 {{ $map ? 'lg:grid-cols-2' : '' }}">
        <div>
            @include('site.blocks._heading')
            <ul class="space-y-4">
                @if ($contact['address'])
                    <li class="flex items-center gap-3"><span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand/10 text-brand"><x-site-icon name="map-pin" class="h-6 w-6" /></span>
                        <span class="font-bold">{{ $contact['address'] }}</span></li>
                @endif
                @foreach (array_slice($contact['phones'], 0, 2) as $phone)
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone['number']) }}" class="flex items-center gap-3 hover:text-brand">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand/10 text-brand"><x-site-icon name="phone" class="h-6 w-6" /></span>
                        <span dir="ltr" class="font-bold">{{ $phone['number'] }}</span></a></li>
                @endforeach
            </ul>

            @if ($block->opt('hours', true) && $contact['hours']['list'])
                <div class="mt-6 rounded-(--site-rl) bg-white p-5 text-gray-900 shadow-(--site-shadow) ring-1 ring-gray-200/70 dark:bg-gray-900 dark:text-gray-100 dark:ring-white/10">
                    <p class="mb-3 font-bold">{{ t('home.hours_title', 'مواعيد العمل') }}</p>
                    @include('site.partials.hours')
                </div>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                @if ($contact['map_url'])
                    <a href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center gap-2 rounded-(--site-r) bg-brand px-5 font-extrabold text-white shadow-lg shadow-brand/30">
                        <x-site-icon name="map-trifold" class="h-5 w-5" /> {{ t('home.directions', 'الاتجاهات على الخريطة') }}</a>
                @endif
                @if ($contact['whatsapp'])
                    <a href="{{ $contact['whatsapp'][0]['link'] }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center gap-2 rounded-(--site-r) px-5 font-extrabold ring-2 {{ $onDark ? 'ring-white/40' : 'ring-navy/20 dark:ring-white/20' }}">
                        <x-site-icon name="whatsapp-logo" class="h-5 w-5" /> {{ t('mobile.whatsapp', 'واتساب') }}</a>
                @endif
            </div>
        </div>

        @if ($map)
            <div class="overflow-hidden rounded-(--site-rl) bg-white shadow-(--site-shadow) dark:bg-gray-900">
                <iframe src="{{ $contact['map_embed'] }}" class="h-80 w-full border-0 lg:h-full lg:min-h-96" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="{{ t('home.map', 'موقعنا على الخريطة') }}" allowfullscreen></iframe>
            </div>
        @endif
    </div>
</section>
