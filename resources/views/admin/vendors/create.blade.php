@extends('layouts.admin')
@section('title', 'Add seller')
@section('back', route('admin.vendors.index'))

@section('content')
    <form method="POST" action="{{ route('admin.vendors.store') }}" class="card grid max-w-4xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
        @csrf
        <x-field name="owner_email" label="Owner account email" type="email" required hint="The person must already have a customer account." class="sm:col-span-2" />
        @include('partials.vendor-fields')
        <div class="sm:col-span-2"><button class="btn btn-primary">Add seller</button></div>
    </form>
@endsection
