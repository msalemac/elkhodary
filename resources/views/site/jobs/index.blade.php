{{-- 📸 /our-work (S-5) — شغل ركّبناه --}}
@extends('layouts.site')

@section('title', $current ? t('jobs.title', 'شغل ركّبناه') . ' — ' . $current->name : t('jobs.title', 'شغل ركّبناه'))
@section('description', t('jobs.description', 'صور حقيقية لجنوط وكاوتش ركّبناها وشغل زوايا وتجديد جنوط على عربيات عملائنا في الإسماعيلية.'))
@if ($jobs->currentPage() > 1)
    @section('noindex', '1')
@endif

@section('content')
    <section class="band workpage">{{-- FIX-103 --}}
        <div class="wrap">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('jobs.title', 'شغل ركّبناه') }}</span></nav>
            <h1 class="pt">{{ t('jobs.title', 'شغل ركّبناه') }}</h1>
            <p class="lead">{{ t('jobs.lead', 'صور حقيقية من المركز — على عربيات عملائنا.') }}</p>
            @if ($services->count() > 1)
                <div class="chips faq-jump">
                    <a href="{{ route('jobs.index') }}" @class(['on' => ! $current])>{{ t('jobs.all', 'الكل') }}</a>
                    @foreach ($services as $s)<a href="{{ route('jobs.index', ['s' => $s->slug]) }}" @class(['on' => $current?->id === $s->id])>{{ $s->name }}</a>@endforeach
                </div>
            @endif
            <div class="job-grid">@foreach ($jobs as $job)@include('site.jobs.card', ['job' => $job])@endforeach</div>
            @if ($jobs->hasPages())
                <nav class="pager" style="margin-top:18px;display:flex;gap:8px;justify-content:center">
                    @if ($jobs->previousPageUrl())<a class="btn b-soft" href="{{ $jobs->previousPageUrl() }}" rel="prev">›</a>@endif
                    <span class="pill">{{ $jobs->currentPage() }} / {{ $jobs->lastPage() }}</span>
                    @if ($jobs->nextPageUrl())<a class="btn b-soft" href="{{ $jobs->nextPageUrl() }}" rel="next">‹</a>@endif
                </nav>
            @endif
        </div>
    </section>
@endsection
