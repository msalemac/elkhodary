{{-- 🔧 /services (S-2) — الأقسام وخدماتها --}}
@extends('layouts.site')

{{-- F-82: نفس الصفحة بتعرض قسم واحد على /services/c/{slug} ($single) --}}
@php($single = $single ?? null)
@section('title', $single ? $single->name . ' — ' . t('services.title', 'خدماتنا') : t('services.title', 'خدماتنا'))
@section('description', $single?->summary ?: t('services.description', 'ضبط زوايا Hunter وعفشة وترصيص وتجديد جنوط وحساسات — مركز الخضري، الإسماعيلية.'))

@section('content')
    <section class="band svcpage">{{-- FIX-102 --}}
        <div class="wrap">
            @if ($single)
                <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><a href="{{ url('services') }}">{{ t('services.title', 'خدماتنا') }}</a><span>›</span><span>{{ $single->name }}</span></nav>
                <h1 class="pt">@if ($single->icon)<x-site-icon :name="$single->icon" weight="duotone" class="pt-ic" /> @endif{{ $single->name }}</h1>
                @if ($single->summary)<p class="lead">{{ $single->summary }}</p>@endif
            @else
                <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('services.title', 'خدماتنا') }}</span></nav>
                <h1 class="pt">{{ t('services.title', 'خدماتنا') }}</h1>
                <p class="lead">{{ t('services.lead', 'كل اللي عربيتك محتاجاه في مكان واحد — اختار الخدمة وكلّمنا.') }}</p>
            @endif

            @if (! $single && $cats->count() > 1)
                {{-- FIX-102: أقسام الخدمات كأزرار تنط لمكانها --}}
                <nav class="svc-jump" aria-label="{{ t('services.jump', 'أقسام الخدمات') }}">
                    @foreach ($cats as $c)
                        <a href="#{{ $c->slug }}">@if ($c->icon)<x-site-icon :name="$c->icon" weight="duotone" />@endif{{ $c->name }} <small>{{ $c->services->count() }}</small></a>
                    @endforeach
                </nav>
            @endif

            @foreach ($cats as $c)
                <div class="svc-cat" id="{{ $c->slug }}">
                    @unless ($single)
                        <h2 class="svc-h"><a href="{{ $c->url() }}" style="color:inherit;text-decoration:none">@if ($c->icon)<x-site-icon :name="$c->icon" weight="duotone" />@endif{{ $c->name }}</a></h2>
                        @if ($c->summary)<p class="note">{{ $c->summary }}</p>@endif
                    @endunless
                    <div class="svc-grid">
                        @foreach ($c->services as $s)
                            <a class="svc-card" href="{{ $s->url() }}">
                                @if ($s->image)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($s->image) }}" @imgsize(\Modules\Content\Support\Blocks::storageUrl($s->image)) alt="{{ $s->name }}" loading="lazy">
                                @elseif ($s->icon)<span class="svc-ic"><x-site-icon :name="$s->icon" weight="duotone" /></span>@endif
                                <b>{{ $s->name }}</b>
                                @if ($s->summary)<span class="note">{{ \Illuminate\Support\Str::limit($s->summary, 90) }}</span>@endif
                                @if ($s->duration)<span class="pill">⏱ {{ $s->duration }}</span>@endif
                                <span class="svc-go" aria-hidden="true">←</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
            @if ($single)
                <p style="margin-top:18px"><a href="{{ url('services') }}" style="font-weight:800;color:var(--red-t)">{{ t('services.all', 'كل خدماتنا ←') }}</a></p>
            @endif
        </div>
    </section>
@endsection
