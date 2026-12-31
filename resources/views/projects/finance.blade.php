@extends('layouts.app')

@section('title', 'Keuangan — '.$project->name)
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <x-project-header :project="$project">
        @unless ($canManage)
            <x-slot:badge><span class="badge"><x-icon name="eye" class="h-2.5 w-2.5" />Baca saja</span></x-slot:badge>
        @endunless
    </x-project-header>

    <x-project-tabs :project="$project" />

    <x-finance.project-panel
        :project="$project"
        :summary="$summary"
        :entries="$project->financeEntries"
        :categories="$categories"
        :users="$users"
        :can-manage="$canManage"
        :is-finance-team="$isFinanceTeam"
        :budget="$budget"
        :payee="$payee"
    />
</div>
@endsection
