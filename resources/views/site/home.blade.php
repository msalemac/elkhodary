{{--
    🧱 الرئيسية = شبكة (STEP 15): النسخة المنشورة (أو ?preview=ID للي يقدر يعدّل) ← صفوف ← بوكسات.
    كل نوع بوكس ليه view في site/home/boxes/{type}. البوكس الفاضي بيستخبى · الجدولة والأجهزة من اللوحة.
    لو مفيش نسخة منشورة ← الرئيسية القديمة (site/home-classic).
--}}
@extends('layouts.site')

@section('content')
    @php
        $grid = \Modules\Content\Support\HomeGrid::class;
        $layout = class_exists($grid) ? $grid::layout() : null;
        $rows = [];
        foreach ($layout?->rows()->with('boxes')->get() ?? [] as $row) {
            $boxes = [];
            foreach ($row->boxes as $box) {
                if (! $box->isLive() || ! view()->exists('site.home.boxes.' . $box->type)) {
                    continue;
                }
                $d = $grid::data($box);
                if ($d !== null) {
                    $boxes[] = ['box' => $box, 'd' => $d, 'bleed' => $grid::TYPES[$box->type]['bleed'] ?? false];
                }
            }
            if ($boxes) {
                $rows[] = ['row' => $row, 'boxes' => $boxes];
            }
        }
        $bgClass = ['soft' => 'svc', 'dark' => 'visit', 'red' => 'tip'];
        $devClass = ['desktop' => 'only-desktop', 'mobile' => 'only-mobile'];
    @endphp

    @if (request()->integer('preview') && $layout)
        <div class="topbar" style="background:#1d4ed8">{{ t('home.preview', 'معاينة') }}: {{ $layout->name }}</div>
    @endif

    <div class="home2">{{-- FIX-96: شكل الرئيسية الجديد — الستايل كله تحت .home2 في store.css --}}
    @php
        $pmLock = trim(view('site.partials.pm-lock-button')->render());
    @endphp
    @if ($pmLock)<div class="wrap pm-home">{!! $pmLock !!}</div>@endif{{-- FIX-138: 🔒 وضع الأسعار فوق الرئيسية --}}
    @forelse ($rows as $r)
        @php
            $row = $r['row'];
            $solo = count($r['boxes']) === 1 && $row->preset === 'full';
        @endphp
        @if ($solo && $r['boxes'][0]['bleed'])
            @php($b = $r['boxes'][0])
            <div class="{{ $devClass[$b['box']->devices] ?? '' }}">
                @include('site.home.boxes.' . $b['box']->type, ['box' => $b['box'], 'd' => $b['d'], 'inline' => false])
            </div>
        @else
            <section class="band {{ $bgClass[$row->background] ?? '' }}">
                <div class="wrap">
                    <div class="hrow {{ $row->preset }}">
                        @foreach ($r['boxes'] as $b)
                            <div class="{{ $devClass[$b['box']->devices] ?? '' }}" style="--mo: {{ (int) $b['box']->mobile_sort }}">
                                @include('site.home.boxes.' . $b['box']->type, ['box' => $b['box'], 'd' => $b['d'], 'inline' => true])
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @empty
        @include('site.home-classic')
    @endforelse
    </div>
@endsection
