{{-- الرئيسية القديمة (STEP 06) — بتظهر لو مفيش بلوكات (الجدول لسه مش موجود، أو كل البلوكات مقفولة، أو موديول المحتوى مقفول) --}}
    @php($contact = $site['contact'])

    {{-- البداية --}}
    <section class="relative overflow-hidden bg-navy text-white">
        <div class="absolute inset-0 opacity-20" style="background: radial-gradient(circle at 15% 20%, var(--brand-primary), transparent 45%);"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-16 md:py-24">
            <h1 class="text-3xl font-bold leading-tight md:text-5xl">{{ $site['name'] }}</h1>
            @if ($site['tagline'])
                <p class="mt-3 text-lg text-gray-200 md:text-2xl">{{ $site['tagline'] }}</p>
            @endif
            @if ($site['description'])
                <p class="mt-5 max-w-2xl leading-8 text-gray-300">{{ $site['description'] }}</p>
            @endif

            <div class="mt-8 flex flex-wrap gap-3">
                @if ($contact['whatsapp'])
                    <a href="{{ $contact['whatsapp'][0]['link'] }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 rounded-2xl bg-brand px-6 py-3.5 font-bold text-white shadow-xl shadow-brand/30 transition hover:-translate-y-0.5">
                        <x-site-icon name="whatsapp-logo" weight="fill" class="h-6 w-6" /> {{ t('home.cta_whatsapp', 'اسأل على القطعة واتساب') }}
                    </a>
                @endif
                @if ($contact['phones'])
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phones'][0]['number']) }}"
                       class="inline-flex items-center gap-2 rounded-2xl bg-white px-6 py-3.5 font-bold text-navy shadow-xl transition hover:-translate-y-0.5">
                        <x-site-icon name="phone" class="h-6 w-6" /> {{ t('home.cta_call', 'اتصل بينا') }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- الكتالوج (المرحلة 2) --}}
    <section class="mx-auto max-w-7xl px-4 py-14">
        <div class="rounded-3xl bg-white p-10 text-center shadow-sm ring-1 ring-gray-200/70 dark:bg-gray-900 dark:ring-white/10">
            <span class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-brand/10 text-brand"><x-site-icon name="wrench" class="h-9 w-9" /></span>
            <h2 class="mt-4 text-2xl font-bold">{{ t('home.catalog_soon_title', 'الكتالوج قريبًا') }}</h2>
            <p class="mx-auto mt-2 max-w-xl text-gray-600 dark:text-gray-400">
                {{ t('home.catalog_soon_body', 'بنجهّز كل الكاوتش والجنوط والقطع بالمقاسات والموديلات. لحد ما يخلص، ابعتلنا على واتساب ونقولك المتاح.') }}
            </p>
        </div>
    </section>

    {{-- الفيديوهات --}}
    @if ($site['videos']['items'])
        <section id="videos" class="bg-white py-14 dark:bg-gray-900">
            <div class="mx-auto max-w-7xl px-4">
                <h2 class="mb-8 text-2xl font-bold">{{ $site['videos']['title'] ?: t('home.videos_title', 'فيديوهات من المركز') }}</h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($site['videos']['items'] as $video)
                        @include('site.partials.video-card', ['video' => $video])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- التواصل --}}
    <section id="contact" class="mx-auto max-w-7xl px-4 py-14">
        <h2 class="mb-8 text-2xl font-bold">{{ t('home.contact_title', 'تواصل معانا') }}</h2>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-gray-200/70 dark:bg-gray-900 dark:ring-white/10 lg:col-span-1">
                <ul class="space-y-4">
                    @foreach ($contact['phones'] as $phone)
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone['number']) }}" class="flex items-center gap-3 hover:text-brand">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand/10 text-brand"><x-site-icon name="phone" class="h-5 w-5" /></span><span class="text-gray-500">{{ $phone['label'] }}</span>
                            <span dir="ltr" class="font-semibold">{{ $phone['number'] }}</span></a></li>
                    @endforeach
                    @foreach ($contact['whatsapp'] as $wa)
                        <li><a href="{{ $wa['link'] }}" target="_blank" rel="noopener" class="flex items-center gap-3 hover:text-brand">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#25D366]/10 text-[#25D366]"><x-site-icon name="whatsapp-logo" class="h-5 w-5" /></span><span class="font-semibold">{{ $wa['label'] }}</span></a></li>
                    @endforeach
                    @foreach ($contact['emails'] as $email)
                        <li><a href="mailto:{{ $email['email'] }}" class="flex items-center gap-3 hover:text-brand">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand/10 text-brand"><x-site-icon name="envelope" class="h-5 w-5" /></span><span dir="ltr">{{ $email['email'] }}</span></a></li>
                    @endforeach
                    @if ($contact['address'])
                        <li class="flex items-start gap-3"><span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand"><x-site-icon name="map-pin" class="h-5 w-5" /></span>
                            <div>
                                <p>{{ $contact['address'] }}</p>
                                @if ($contact['map_url'])
                                    <a href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" class="mt-1 inline-block text-sm font-bold text-brand hover:underline">
                                        {{ t('home.directions', 'الاتجاهات على الخريطة') }}</a>
                                @endif
                            </div>
                        </li>
                    @endif
                </ul>

                @if ($contact['hours']['list'])
                    <hr class="my-6 border-gray-200 dark:border-gray-800">
                    <p class="mb-3 font-bold">{{ t('home.hours_title', 'مواعيد العمل') }}</p>
                    @include('site.partials.hours')
                @endif
            </div>

            @if ($contact['map_embed'])
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-gray-900 lg:col-span-2">
                    <iframe src="{{ $contact['map_embed'] }}" class="h-80 w-full border-0 lg:h-full lg:min-h-96" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" title="{{ t('home.map', 'موقعنا على الخريطة') }}" allowfullscreen></iframe>
                </div>
            @endif
        </div>
    </section>
