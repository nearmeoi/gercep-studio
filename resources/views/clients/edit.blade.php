@extends('layouts.app')

@section('title', 'Ubah klien')
@section('section', 'Klien')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <x-page-header title="Ubah klien" :crumbs="[$client->name => route('clients.show', $client)]" />
    <form method="POST" action="{{ route('clients.update', $client) }}">
        @csrf
        @method('PUT')
        @include('clients._form', ['client' => $client])
    </form>
</div>
@endsection
