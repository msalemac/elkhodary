@php($look = $site['look'])
@php($contact = $site['contact'])
@php($chip = 'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition group-hover:bg-brand group-hover:shadow-lg group-hover:shadow-brand/30 group-hover:scale-105')
<footer class="relative overflow-hidden bg-navy text-gray-300">
    {{-- لمسة لونية خفيفة --}}
    <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full opacity-20 blur-3xl" style="background: var(--brand-primary)"></div>

    <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-14 md:grid-cols-2 lg:grid-cols-4">
        {{-- عن المركز --}}
        <div class="lg:col-span-1">
            <p class="text-xl font-bold text-white">{{ $site['name'] }}</p>
            @if ($site['tagline'])<p class="mt-1 text-sm font-semibold text-brand">{{ $site['tagline'] }}</p>@endif
            @if ($site['description'])<p class="mt-4 text-sm leading-7">{{ $site['description'] }}</p>@endif
            @if ($look['footer_social'] && $site['social'])
                <div class="mt-6">@include('site.partials.social-icons')</div>
            @endif
        </div>

        {{-- روابط مهمة (المحتوى ← القوائم ← الفوتر) --}}
        @if (! empty($menus['footer']))
            <div>
                <p class="mb-5 text-base font-bold text-white">{{ t('footer.links', 'روابط مهمة') }}</p>
                <ul class="space-y-2.5">
                    @foreach ($menus['footer'] as $link)
                        <li>
                            <a href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif
                               class="group flex items-center gap-3 text-sm font-semibold transition hover:text-white">
                                @if ($link['icon'])
                                    <span class="{{ $chip }}"><x-site-icon :name="$link['icon']" class="h-5 w-5" /></span>
                                @else
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-brand transition group-hover:scale-150"></span>
                                @endif
                                <span class="transition group-hover:-translate-x-1">{{ $link['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- التواصل --}}
        <div>
            <p class="mb-5 text-base font-bold text-white">{{ t('footer.contact', 'تواصل معانا') }}</p>
            <ul class="space-y-2.5 text-sm">
                @foreach ($contact['phones'] as $phone)
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone['number']) }}" class="group flex items-center gap-3 hover:text-white">
                        <span class="{{ $chip }}"><x-site-icon name="phone" class="h-5 w-5" /></span>
                        <span><span class="block text-xs opacity-70">{{ $phone['label'] }}</span><span dir="ltr" class="font-bold text-white">{{ $phone['number'] }}</span></span></a></li>
                @endforeach
                @foreach ($contact['whatsapp'] as $wa)
                    <li><a href="{{ $wa['link'] }}" target="_blank" rel="noopener" class="group flex items-center gap-3 hover:text-white">
                        <span class="{{ $chip }}"><x-site-icon name="whatsapp-logo" class="h-5 w-5" /></span>
                        <span class="font-semibold">{{ $wa['label'] }}</span></a></li>
                @endforeach
                @foreach ($contact['emails'] as $email)
                    <li><a href="mailto:{{ $email['email'] }}" class="group flex items-center gap-3 hover:text-white">
                        <span class="{{ $chip }}"><x-site-icon name="envelope" class="h-5 w-5" /></span>
                        <span dir="ltr" class="font-semibold">{{ $email['email'] }}</span></a></li>
                @endforeach
                @if ($contact['address'])
                    <li><a @if ($contact['map_url']) href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" @endif class="group flex items-center gap-3 hover:text-white">
                        <span class="{{ $chip }}"><x-site-icon name="map-pin" class="h-5 w-5" /></span>
                        <span class="font-semibold">{{ $contact['address'] }}</span></a></li>
                @endif
            </ul>
        </div>

        {{-- المواعيد / الخريطة --}}
        <div>
            @if ($look['footer_hours'] && $contact['hours']['list'])
                <p class="mb-5 flex items-center gap-2 text-base font-bold text-white">
                    <x-site-icon name="clock" class="h-5 w-5 text-brand" /> {{ t('footer.hours', 'مواعيد العمل') }}
                </p>
                <div class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10">
                    @include('site.partials.hours', ['dark' => true])
                </div>
            @endif
            @if ($look['footer_map'] && $contact['map_embed'])
                <iframe src="{{ $contact['map_embed'] }}" class="mt-5 h-40 w-full rounded-2xl border-0" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="{{ t('footer.map', 'الخريطة') }}"></iframe>
            @endif
        </div>
    </div>

    <div class="relative border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-5 text-center text-xs text-gray-400">
            {{ $look['copyright'] ?: '© ' . now()->year . ' ' . $site['name'] . ' — ' . t('footer.rights', 'جميع الحقوق محفوظة') }}
        </p>
    </div>
</footer>
