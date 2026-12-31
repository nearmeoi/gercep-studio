@extends('layouts.app')

@section('title', 'Keuangan — '.$project->name)
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-xs font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            @can('view', $project)
                <a href="{{ route('projects.show', $project) }}" class="max-w-[220px] truncate hover:text-subtle">{{ $project->name }}</a>
            @else
                <span class="max-w-[220px] truncate">{{ $project->name }}</span>
            @endcan
            <span>/</span>
            <span>Keuangan</span>
        </div>
        <div class="mt-2 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Keuangan proyek</h1>
                    @if ($canManage)
                        <span class="badge badge-teal"><x-icon name="wallet" class="h-2.5 w-2.5" />Tim keuangan</span>
                    @else
                        <span class="badge"><x-icon name="eye" class="h-2.5 w-2.5" />Baca saja</span>
                    @endif
                </div>
                <p class="mt-1 text-[13px] text-muted">
                    Nilai kontrak, arus kas, laba, dan sisa tagihan proyek.
                    @unless ($canManage)
                        Anda dapat melihat ringkasan dan transaksi, tetapi tidak dapat mengubahnya.
                    @endunless
                </p>
            </div>
            @php $canOpen = auth()->user()->can('view', $project); @endphp
            <a href="{{ $canOpen ? route('projects.show', $project) : route('finance.projects') }}" class="btn-secondary self-start lg:self-auto">
                <x-icon name="arrow-left" class="h-4 w-4" />
                {{ $canOpen ? 'Kembali ke proyek' : 'Keuangan per proyek' }}
            </a>
        </div>
    </div>

    <x-project-tabs :project="$project" />

    <x-finance.project-panel
        :project="$project"
        :summary="$summary"
        :entries="$project->financeEntries"
        :categories="$categories"
        :users="$users"
        :can-manage="$canManage"
        :is-finance-team="$isFinanceTeam"
    />
</div>
@endsection
