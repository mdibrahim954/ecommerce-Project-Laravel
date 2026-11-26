@extends('layouts.shop')
@section('robots', 'noindex, nofollow')
@section('title', 'Page not found')

@section('content')
    <div class="shell grid place-items-center gap-4 py-24 text-center">
        <h1 class="text-4xl">This page does not exist</h1>
        <p class="text-muted">The link may be old, or the product may have been taken down.</p>
        <div class="flex flex-wrap justify-center gap-3"><a href="{{ route('shop') }}" class="btn btn-primary">Browse products</a><button type="button" class="btn btn-outline" @click="$store.ui.search = true">Search</button></div>
    </div>
@endsection
