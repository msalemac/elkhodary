{{-- 🔧 /services/{slug} (S-2) — الخدمة + الاختيارات + واتساب بالاختيار + البلوكات + Schema Service --}}
@extends('layouts.site')

@php
    $seoVars = ['name' => $s->name, 'category' => $s->category?->name, 'summary' => $s->summary];
@endphp
@section('title', $s->meta_title ?: (\Modules\System\Support\SeoTpl::get('service', 'title', $seoVars) ?: $s->name))   {{-- SEO-1 --}}
@section('description', $s->meta_description ?: (\Modules\System\Support\SeoTpl::get('service', 'description', $seoVars) ?: ($s->summary ?: '')))
@if ($s->image)
    @section('og_image', \Modules\Content\Support\Blocks::storageUrl($s->image))
@endif

@push('head')
    @php
        $ld = ['@' . 'context' => 'https://schema.org', '@type' => 'Service', 'name' => $s->name, 'serviceType' => $s->category?->name,
            'description' => $s->summary, 'url' => $s->url(), 'areaServed' => 'الإسماعيلية',
            'provider' => ['@type' => 'AutoRepair', 'name' => $site['identity']['name'] ?? 'مركز الخضري', 'url' => url('/')]];
        $faqs = \Modules\Content\Support\Blocks::faqs($s->blocks);
        // S-4: + الأسئلة المرتبطة بالخدمة (FAQPage واحدة للصفحة)
        if (class_exists(\Modules\Services\Models\Faq::class)) {
            foreach (\Modules\Services\Models\Faq::related(service: $s->id) as $f) {
                $faqs[] = ['q' => $f->question, 'a' => strip_tags($f->answer)];
            }
        }
    @endphp
    <script type="application/ld+json">{!! json_encode(array_filter($ld), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @if ($faqs)
        <script type="application/ld+json">{!! json_encode(['@' . 'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('content')
    @php($wa = $site['contact']['whatsapp'][0]['link'] ?? null)
    <section class="band svcpage">{{-- FIX-102 --}}
        <div class="wrap" style="max-width:920px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span>
                <a href="{{ route('services.index') }}">{{ t('services.title', 'خدماتنا') }}</a><span>›</span><span>{{ $s->name }}</span></nav>
            <div class="svc-hero">
                @if ($s->image)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($s->image) }}" @imgsize(\Modules\Content\Support\Blocks::storageUrl($s->image)) alt="{{ $s->name }}">@endif
                <div>
                    <span class="note">{{ $s->category?->name }}</span>
                    <h1 class="pt">{{ $s->name }}</h1>
                    @if ($s->summary)<p class="lead">{{ $s->summary }}</p>@endif
                    @if ($s->duration)<span class="pill">⏱ {{ $s->duration }}</span>@endif
                </div>
            </div>

            @if ($wa)
                <form class="box svc-book" data-wa="{{ $wa }}" data-template="{{ t('services.wa', 'السلام عليكم، عايز أحجز / أستفسر عن') }} {service} {opts}">
                    <input type="hidden" name="service" value="{{ $s->name }}">
                    <input type="hidden" name="opts" value="">
                    @foreach ($s->optionGroups as $g)
                        @if ($g->options->isNotEmpty())
                            <fieldset class="svc-opts"><legend>{{ $g->name }}</legend>
                                @foreach ($g->options as $o)
                                    <label class="svc-opt"><input type="{{ $g->multiple ? 'checkbox' : 'radio' }}" name="g{{ $g->id }}" value="{{ $o->name }}" data-opt data-group="{{ $g->name }}">
                                        <span>{{ $o->name }}@if ($s->show_prices && $o->price !== null) — {{ number_format((float) $o->price) }} {{ t('store.egp', 'ج') }}@endif</span></label>
                                @endforeach
                            </fieldset>
                        @endif
                    @endforeach
                    <button class="btn b-wa" type="submit"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('services.book', 'احجز / استفسر على واتساب') }}</button>
                    {{-- B-1: الحجز أونلاين (لو شغال) --}}
                    @if (class_exists(\Modules\Booking\Settings\BookingSettings::class) && \Modules\Booking\Settings\BookingSettings::on())
                        <a class="btn b-line" href="{{ route('booking.form', ['service' => $s->slug]) }}"><x-site-icon name="calendar-check" />{{ t('services.book_online', 'احجز ميعاد أونلاين') }}</a>
                    @endif
                </form>
            @endif

            @if ($s->blocks)
                <div style="margin-top:18px">{{ \Modules\Content\Support\Blocks::render($s->blocks, ['title' => $s->name]) }}</div>
            @endif
            @include('site.faq.related', ['service' => $s->id, 'schema' => false])
            @include('site.jobs.on-page', ['service' => $s->id])

            @if ($related->isNotEmpty())
                <h2 class="svc-h" style="margin-top:28px">{{ t('services.related', 'خدمات تانية في') }} {{ $s->category?->name }}</h2>
                <div class="svc-grid">
                    @foreach ($related as $r)
                        <a class="svc-card" href="{{ $r->url() }}">@if ($r->icon)<span class="svc-ic"><x-site-icon :name="$r->icon" weight="duotone" /></span>@endif<b>{{ $r->name }}</b>
                            @if ($r->duration)<span class="pill">⏱ {{ $r->duration }}</span>@endif</a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
