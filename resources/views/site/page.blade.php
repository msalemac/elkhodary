@extends('layouts.site')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: '')

@section('content')
    <article class="mx-auto max-w-3xl px-4 py-12">
        <h1 class="mb-8 text-3xl font-bold text-navy dark:text-white">{{ $page->title }}</h1>
        <div class="page-content">
            {!! $page->safeContent() !!}
        </div>
    </article>
@endsection
