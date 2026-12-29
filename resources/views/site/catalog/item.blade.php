{{--
    🛞 صفحة الصنف (STEP 17) — نفس النموذج. البيانات من Modules\Catalog\Support\ItemPage::build
    🔒 مفيش تكلفة / تاجر / كود تاجر هنا — أبدًا.
--}}
@extends('layouts.site')

@php
    $seoVars = ['title' => $item->title, 'code' => $code, 'brand' => $item->brand?->name, 'category' => $item->category?->name, 'summary' => $item->summary ?: $card['summary']];
@endphp
@section('title', \Modules\System\Support\SeoTpl::get('item', 'title', $seoVars) ?: $item->title . ' — ' . $code)   {{-- SEO-1: قالب السيو --}}
@section('description', \Modules\System\Support\SeoTpl::get('item', 'description', $seoVars) ?: ($item->summary ?: ($card['summary'] ?: t('store.item.meta', ':title — كود :code. اسأل على السعر والمتاح على واتساب.', ['title' => $item->title, 'code' => $code]))))
@include('site.partials.product-schema')
@if ($image)
    {{-- CLOSE-3: صورة مشاركة 1200×630 (الصورة + الكود + اللوجو) للطقم الظاهر — والمعاينة/المسودة بالصورة العادية --}}
    @section('og_image', ($public ?? false) && Route::has('store.og') ? route('store.og', $code) : $image)
@endif
@php($sold = $sold ?? false)
@unless ($public)
    @section('noindex', '1')
@endunless
@include('site.partials.breadcrumb-schema', ['crumbs' => $crumbs, 'current' => $url])

@section('fw_place', 'item')   {{-- FIX-69: صندوق اختار لعربيتك (لو مفعّل للمكان ده) --}}
@section('content')
    <section class="band itempage">
        <div class="wrap">
            @unless ($public || $sold)
                <div class="res-warn" style="margin-bottom:12px">{{ t('store.item.staff_preview', 'معاينة للموظفين — الصنف ده مش ظاهر للعملاء (الحالة: :status)', ['status' => $item->status]) }}</div>
            @endunless

            <nav class="crumbs" aria-label="{{ t('store.crumbs', 'مسار') }}">
                @foreach ($crumbs as [$label, $href])
                    @if ($href)<a href="{{ $href }}">{{ $label }}</a><span>›</span>@else<span class="ltr">{{ $label }}</span>@endif
                @endforeach
            </nav>

            <div class="item">
                {{-- المعرض --}}
                <div class="gal {{ $sold ? 'sold' : '' }}" data-gallery="{{ json_encode($gallery) }}">
                    <div class="main" data-main role="button" tabindex="0" aria-label="{{ t('store.item.zoom', 'كبّر الصورة') }}">
                        @if ($gallery)
                            <img src="{{ $gallery[0]['web'] }}" @imgsize($gallery[0]['web']) alt="{{ $item->title }}" fetchpriority="high">
                        @else
                            <div class="ph" style="display:grid;place-items:center;height:100%;color:var(--mute)"><x-site-icon name="image" /></div>
                        @endif
                    </div>
                    @if (count($gallery) > 1)
                        <div class="thumbs">
                            @foreach ($gallery as $i => $g)
                                <button type="button" data-thumb="{{ $i }}" class="{{ $i === 0 ? 'on' : '' }}" aria-label="{{ t('store.item.photo', 'صورة :n', ['n' => $i + 1]) }}"><img src="{{ $g['thumb'] }}" alt="" loading="lazy"></button>
                            @endforeach
                        </div>
                    @endif
                    @if ($video)
                        <div class="box" style="margin-top:12px">
                            <h3><x-site-icon name="play-circle" weight="fill" />{{ t('store.item.video', 'فيديو') }}</h3>
                            @if (isset($video['embed']))
                                <div style="aspect-ratio:16/9"><iframe src="{{ $video['embed'] }}" style="width:100%;height:100%;border:0;border-radius:12px" loading="lazy" allowfullscreen title="{{ $item->title }}"></iframe></div>
                            @elseif (isset($video['mp4']))
                                <video src="{{ $video['mp4'] }}" controls preload="none" style="width:100%;border-radius:12px"></video>
                            @else
                                <a class="btn b-line" href="{{ $video['link'] }}" target="_blank" rel="noopener">{{ t('store.item.watch', 'شوف الفيديو') }}</a>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- البيانات --}}
                <div class="info">
                    <div class="chips">
                        @foreach ($card['badges'] as $b)
                            <span class="badge {{ $b['class'] ?? '' }}" style="font-size:13px;@isset($b['color']) background:{{ $b['color'] }};color:#fff @endisset">{{ $b['label'] }}</span>
                        @endforeach
                    </div>
                    <h1>{{ $item->title }} @include('site.partials.pm-lock-button')</h1>
                    <span class="code" style="font-size:15px">{{ t('store.code', 'كود') }}: <bdi dir="ltr">{{ $code }}</bdi>@if ($supplierCode) · {{ t('store.supplier_code', 'كود المصنع') }}: <bdi dir="ltr">{{ $supplierCode }}</bdi>@endif</span>
                    @if ($price && ! $sold)
                        <div class="pprice big">{{ $price['text'] }}@if ($price['old'] ?? null) <s>{{ $price['old'] }}</s>@endif @if ($price['date'])<small>{{ t('store.price.updated', 'محدّث بتاريخ :date', ['date' => $price['date']]) }}</small>@endif</div>
                    @endif
                    @if ($item->summary)<p class="lead" style="margin:0">{{ $item->summary }}</p>@endif

                    @if ($variants)
                        <div><b>{{ t('store.item.variant', 'اختار') }}</b><div class="vpick" style="margin-top:6px">
                            @foreach ($variants as $v)<a href="{{ $v['url'] }}" class="{{ $v['on'] ? 'on' : '' }}" rel="nofollow">{{ $v['label'] }}</a>@endforeach
                        </div></div>
                    @endif
                    @if ($units)
                        <div><b>{{ t('store.item.unit', 'الوحدة') }}</b><div class="vpick" style="margin-top:6px">
                            @foreach ($units as $u)<a href="{{ $u['url'] }}" class="{{ $u['on'] ? 'on' : '' }}" rel="nofollow">{{ $u['label'] }}</a>@endforeach
                        </div></div>
                    @endif

                    @if ($sold)
                        {{-- STEP 21b: الطقم المباع — "عايز زيه؟" + بلّغني بطقم زيه --}}
                        <div class="sold-box">
                            <span class="badge sold" style="justify-self:start">{{ t('store.sold.badge', '✔️ اتباع') }}</span>
                            <b>{{ t('store.sold.title', 'الطقم ده اتباع') }}</b>
                            <p class="note" style="margin:0">{{ t('store.sold.sub', 'عايز زيه؟ كلّمنا ونشوفلك المتاح، أو سيب رقمك ونبلّغك أول ما ييجي طقم زيه.') }}</p>
                            @if ($similarWa)<a class="btn b-wa" href="{{ $similarWa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.sold.want', 'عايز زيه') }}</a>@endif
                            @if ($notifyCategory)
                                @include('site.catalog.notify', ['category' => $notifyCategory, 'title' => t('store.sold.notify', 'بلّغني بطقم زيه'), 'summary' => '', 'notifyConditions' => [], 'notifyFilters' => $notifyFilters])
                            @endif
                        </div>
                    @else
                    <div class="cta-row">
                        <button class="btn b-red" type="button" data-ask="{{ json_encode($ask) }}">{{ t('store.item.ask', 'استفسر عن السعر') }}</button>
                        @if ($wa)<a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>@endif
                    </div>
                    @endif

                    @if ($item->status === 'reserved')
                        <div class="res-warn">{{ t('store.item.reserved', 'الطقم ده محجوز دلوقتي. سيب طلبك ولو الحجز اتلغى هنبلّغك.') }}</div>
                    @endif

                    @if ($specs)
                        <table class="spec">
                            @foreach ($specs as $row)<tr><td>{{ $row[0] }} @if (! empty($row[2]))<x-store.help :key="'attr.' . $row[2]" />@endif</td><td dir="auto">{{ $row[1] }}</td></tr>@endforeach
                        </table>
                    @endif

                    @if ($inspection)
                        @include('site.catalog.inspection', ['insp' => $inspection])
                    @endif

                    @if (($fitment ?? null) && ! ($sold ?? false))
                        @include('site.fitment.check', ['item' => $item, 'fit' => $fitment])
                    @endif

                    @if ($item->warranty)
                        <div class="box"><h3><x-site-icon name="shield-check" weight="fill" />{{ t('store.item.warranty', 'الضمان') }} <x-store.help key="site.item.warranty" /></h3><p style="margin:0">{{ $item->warranty }}</p></div>
                    @endif

                    @if (\Modules\Catalog\Support\Storefront::hasHtml($item->description))
                        <div class="box"><h3>{{ t('store.item.details', 'التفاصيل') }}</h3><div class="page-content">{!! \Modules\Catalog\Support\Storefront::safeHtml($item->description) !!}</div></div>
                    @endif

                    @if ($services)
                        <div class="box">
                            <h3>{{ t('store.item.services', 'خدمات مع الطقم') }}</h3>
                            <div class="chips">@foreach ($services as $s)<span>{{ $s }}</span>@endforeach</div>
                            <p class="note" style="margin:0">{{ t('store.item.services_note', 'التركيب والترصيص مع الشراء حسب الاتفاق ونوع العربية.') }}</p>
                        </div>
                    @endif

                    <p class="note">{{ t('store.item.shipping', '🚚 شحن لكل المحافظات، والتكلفة بالتواصل · 💳 التقسيط في المركز') }}</p>

                    <div class="chips" style="align-items:center">
                        <button class="btn b-soft" type="button" data-share="{{ json_encode($share) }}" style="min-height:40px;font-size:14px"><x-site-icon name="share-network" />{{ t('store.share', 'شارك') }}</button>
                        <a class="btn b-soft" href="{{ $share['wa'] }}" target="_blank" rel="noopener" style="min-height:40px;font-size:14px"><x-site-icon name="whatsapp-logo" />{{ t('store.share_wa', 'ابعته لحد') }}</a>
                    </div>
                </div>
            </div>

            {{-- S-4: أسئلة مرتبطة بالصنف أو قسمه --}}
            @include('site.faq.related', ['item' => $item->id, 'category' => $item->primary_category_id])
            {{-- S-5: شوفه على عربية --}}
            @include('site.jobs.on-page', ['item' => $item->id])
            @include('site.partials.ad', ['slot' => 'item'])   {{-- H-2 --}}

            @if ($related)
                <div style="margin-top:36px">
                    <div class="head"><h2>{{ t('store.item.related', 'ممكن يعجبك كمان') }}</h2></div>
                    <div class="grid">@foreach ($related as $c)<x-store.card :card="$c" />@endforeach</div>
                </div>
            @endif
        </div>
    </section>

    {{-- زرار ثابت تحت على الموبايل (مش للمباع) --}}
    @unless ($sold)
    <div class="sticky-cta">
        <button class="btn b-red" type="button" data-ask="{{ json_encode($ask) }}">{{ t('store.item.ask_short', 'استفسر') }}</button>
        @if ($wa)
            <a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>
        @elseif ($phone)
            <a class="btn b-line" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}"><x-site-icon name="phone" weight="fill" />{{ t('store.call', 'اتصل') }}</a>
        @endif
    </div>
    @endunless
@endsection
