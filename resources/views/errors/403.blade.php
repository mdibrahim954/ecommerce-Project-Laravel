@extends('layouts.shop')
@section('robots', 'noindex, nofollow')
@section('title', 'No access')

@section('content')
    <div class="shell grid place-items-center gap-4 py-24 text-center">
        <h1 class="text-4xl">You cannot open this page</h1>
        <p class="text-muted">It is only for store staff. Sign in with a staff account to continue.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Go to the home page</a>
    </div>
@endsection
