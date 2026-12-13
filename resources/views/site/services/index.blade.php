{{-- 🔧 /services (S-2) — الأقسام وخدماتها --}}
@extends('layouts.site')

@section('title', t('services.title', 'خدماتنا'))
@section('description', t('services.description', 'ضبط زوايا Hunter وعفشة وترصيص وتجديد جنوط وحساسات — مركز الخضري، الإسماعيلية.'))

@section('content')
    <section class="band">
        <div class="wrap">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('services.title', 'خدماتنا') }}</span></nav>
            <h1 class="pt">{{ t('services.title', 'خدماتنا') }}</h1>
            <p class="lead">{{ t('services.lead', 'كل اللي عربيتك محتاجاه في مكان واحد — اختار الخدمة وكلّمنا.') }}</p>

            @foreach ($cats as $c)
                <div class="svc-cat" id="{{ $c->slug }}">
                    <h2 class="svc-h">@if ($c->icon)<x-site-icon :name="$c->icon" weight="duotone" />@endif{{ $c->name }}</h2>
                    @if ($c->summary)<p class="note">{{ $c->summary }}</p>@endif
                    <div class="svc-grid">
                        @foreach ($c->services as $s)
                            <a class="svc-card" href="{{ $s->url() }}">
                                @if ($s->image)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($s->image) }}" alt="{{ $s->name }}" loading="lazy">
                                @elseif ($s->icon)<span class="svc-ic"><x-site-icon :name="$s->icon" weight="duotone" /></span>@endif
                                <b>{{ $s->name }}</b>
                                @if ($s->summary)<span class="note">{{ \Illuminate\Support\Str::limit($s->summary, 90) }}</span>@endif
                                @if ($s->duration)<span class="pill">⏱ {{ $s->duration }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
