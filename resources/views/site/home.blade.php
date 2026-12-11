{{--
    الرئيسية = بلوكات من اللوحة (المحتوى ← الرئيسية): الترتيب والظهور والعناوين والإعدادات.
    كل نوع ليه view في site/blocks/{type}. بلوك من غير بيانات (مثلًا مفيش أصناف) بيستخبى لوحده.
    لو مفيش ولا بلوك ← الرئيسية القديمة (site/home-classic).
--}}
@extends('layouts.site')

@section('content')
    @php
        $registry = \Modules\Content\Support\HomeBlocks::class;
        $blocks = class_exists($registry) ? $registry::visible() : collect();
        $shown = 0;
        $backgrounds = [
            'default' => '',
            'white' => 'bg-white dark:bg-gray-900',
            'tint' => 'bg-brand/5 dark:bg-white/5',
            'dark' => 'bg-navy text-white',
            'brand' => 'bg-brand text-white',
        ];
    @endphp

    @foreach ($blocks as $block)
        @php
            $d = $registry::data($block);
            $view = 'site.blocks.' . $block->type;
            $ok = $d !== null && view()->exists($view);
            if ($ok) {
                $shown++;
            }
        @endphp
        @if ($ok)
            @include($view, [
                'block' => $block,
                'd' => $d,
                'bg' => $backgrounds[$block->background] ?? '',
                'onDark' => in_array($block->background, ['dark', 'brand'], true),
                'first' => $shown === 1,
            ])
        @endif
    @endforeach

    @if ($shown === 0)
        @include('site.home-classic')
    @endif
@endsection
