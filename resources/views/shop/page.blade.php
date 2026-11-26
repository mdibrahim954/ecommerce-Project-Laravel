@extends('layouts.shop')
@section('title', $page->title)
@section('meta_title', $page->meta_title ?: '')
@section('description', $page->meta_description ?: Str::limit(strip_tags(Str::markdown($page->body, ['html_input' => 'strip'])), 160))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <h1 class="text-3xl sm:text-4xl">{{ $page->title }}</h1>
        <div class="prose-shop mt-6">{!! Str::markdown($page->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}</div>
    </div>
@endsection
