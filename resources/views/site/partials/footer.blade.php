@php($look = $site['look'])
@php($contact = $site['contact'])
<footer class="bg-navy text-gray-200">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 md:grid-cols-3">
        {{-- عن المركز --}}
        <div>
            <p class="text-lg font-bold text-white">{{ $site['name'] }}</p>
            @if ($site['tagline'])<p class="mt-1 text-sm text-gray-300">{{ $site['tagline'] }}</p>@endif
            @if ($site['description'])<p class="mt-4 text-sm leading-7 text-gray-300">{{ $site['description'] }}</p>@endif
            @if ($look['footer_social'] && $site['social'])
                <div class="mt-5">@include('site.partials.social-icons')</div>
            @endif
        </div>

        {{-- التواصل --}}
        <div>
            <p class="mb-4 font-bold text-white">{{ t('footer.contact', 'تواصل معانا') }}</p>
            <ul class="space-y-3 text-sm">
                @foreach ($contact['phones'] as $phone)
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone['number']) }}" class="flex items-center gap-2 hover:text-white">
                        <x-heroicon-o-phone class="h-4 w-4 shrink-0" /><span>{{ $phone['label'] }}:</span> <span dir="ltr">{{ $phone['number'] }}</span></a></li>
                @endforeach
                @foreach ($contact['whatsapp'] as $wa)
                    <li><a href="{{ $wa['link'] }}" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-white">
                        @svg('si-whatsapp', 'h-4 w-4 shrink-0 fill-current')<span>{{ $wa['label'] }}</span></a></li>
                @endforeach
                @foreach ($contact['emails'] as $email)
                    <li><a href="mailto:{{ $email['email'] }}" class="flex items-center gap-2 hover:text-white">
                        <x-heroicon-o-envelope class="h-4 w-4 shrink-0" /><span dir="ltr">{{ $email['email'] }}</span></a></li>
                @endforeach
                @if ($contact['address'])
                    <li class="flex items-start gap-2"><x-heroicon-o-map-pin class="mt-1 h-4 w-4 shrink-0" />
                        @if ($contact['map_url'])
                            <a href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" class="hover:text-white">{{ $contact['address'] }}</a>
                        @else
                            <span>{{ $contact['address'] }}</span>
                        @endif
                    </li>
                @endif
            </ul>
        </div>

        {{-- المواعيد / الخريطة + روابط الفوتر (المحتوى ← القوائم ← الفوتر) --}}
        <div>
            @if (! empty($menus['footer']))
                <p class="mb-4 font-bold text-white">{{ t('footer.links', 'روابط مهمة') }}</p>
                <ul class="mb-8 grid gap-2 sm:grid-cols-2 md:grid-cols-1">
                    @foreach ($menus['footer'] as $link)
                        <li>
                            <a href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif
                               class="group flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5 text-sm font-semibold text-gray-100 ring-1 ring-white/10 transition hover:-translate-y-0.5 hover:bg-brand hover:text-white hover:ring-brand hover:shadow-lg">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-brand transition group-hover:bg-white/20 group-hover:text-white">
                                    @svg($link['icon'] ?: 'heroicon-o-link', 'h-5 w-5')
                                </span>
                                <span class="flex-1">{{ $link['label'] }}</span>
                                <x-heroicon-m-chevron-left class="h-4 w-4 opacity-40 transition group-hover:-translate-x-1 group-hover:opacity-100" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($look['footer_hours'] && $contact['hours']['list'])
                <p class="mb-4 font-bold text-white">{{ t('footer.hours', 'مواعيد العمل') }}</p>
                @include('site.partials.hours', ['dark' => true])
            @endif
            @if ($look['footer_map'] && $contact['map_embed'])
                <iframe src="{{ $contact['map_embed'] }}" class="mt-5 h-40 w-full rounded-lg border-0" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="{{ t('footer.map', 'الخريطة') }}"></iframe>
            @endif
        </div>
    </div>

    <div class="border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-4 text-center text-xs text-gray-400">
            {{ $look['copyright'] ?: '© ' . now()->year . ' ' . $site['name'] . ' — ' . t('footer.rights', 'جميع الحقوق محفوظة') }}
        </p>
    </div>
</footer>
