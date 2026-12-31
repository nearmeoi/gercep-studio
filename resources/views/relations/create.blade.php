@extends('layouts.app')

@section('title', 'Tambah relasi')
@section('section', 'Relasi')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <x-page-header title="Tambah relasi" :crumbs="['Relasi' => route('relations.index')]" description="Kenalan yang bisa menjadi klien atau mengenalkan kita ke klien." />
    <form method="POST" action="{{ route('relations.store') }}">
        @csrf
        @include('relations._form', ['relation' => $relation])
    </form>
</div>
@endsection
