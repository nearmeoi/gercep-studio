@extends('layouts.app')

@section('title', 'Edit relasi')
@section('section', 'Relasi')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <x-page-header title="Edit relasi" :crumbs="[$relation->full_name => route('relations.show', $relation)]" />
    <form method="POST" action="{{ route('relations.update', $relation) }}">
        @csrf
        @method('PUT')
        {{-- Riwayat sapaan diubah lewat catatan interaksi, bukan dari formulir ini. --}}
        <input type="hidden" name="followup_status" value="{{ $relation->followup_status }}">
        @include('relations._form', ['relation' => $relation])
    </form>
</div>
@endsection
