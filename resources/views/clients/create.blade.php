@extends('layouts.app')

@section('title', 'Tambah klien')
@section('section', 'Klien')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <x-page-header title="Tambah klien" :crumbs="['Klien' => route('clients.index')]" description="Cukup nama. Sisanya bisa menyusul." />
    <form method="POST" action="{{ route('clients.store') }}">
        @csrf
        @include('clients._form', ['client' => $client])
    </form>
</div>
@endsection
